<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\OneTimeCode;
use App\Concerns\PasswordValidationRules;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Restablecer contraseña con un código que llega por correo (sin enlaces con token).
 * Reemplaza la función resetPasswords de Fortify (desactivada en config/fortify.php),
 * con los mismos nombres de ruta: password.request, password.email, password.reset y
 * password.update. Toca seguridad (contraseñas).
 */
class PasswordResetCodeController extends Controller
{
    use PasswordValidationRules;

    private const SESSION_KEY = 'password_reset.email';

    /**
     * Pantalla para escribir el correo.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Qué hace (simple):
     * - Envía el código al correo (si existe la cuenta) y lleva a la pantalla del código.
     *
     * Paso a paso:
     * - Valida el correo (en minúsculas si así lo usa Fortify).
     * - Si hay una cuenta con ese correo, crea el código y lo envía.
     * - Siempre responde igual (exista o no) para no revelar qué correos tienen cuenta.
     * - Guarda el correo en la sesión y redirige a password.reset.
     *
     * Parámetros:
     * - $request: "email".
     * - $codes: acción de códigos de un solo uso.
     *
     * Retorna:
     * - RedirectResponse: a la pantalla para escribir el código.
     *
     * Quién llama a este método y para qué:
     * - Ruta POST /forgot-password (password.email).
     *
     * A quién llama este método y para qué:
     * - OneTimeCode::issue(): código con propósito RESET_PASSWORD.
     * - User::notify(): correo con el código.
     */
    public function send(Request $request, OneTimeCode $codes): RedirectResponse
    {
        $email = $this->normalizeEmail($request->input('email'));
        $request->merge(['email' => $email]);
        $request->validate(['email' => ['required', 'string', 'email', 'max:255']], [], ['email' => 'correo electrónico']);

        $user = User::query()->where('email', $email)->first();

        if ($user !== null) {
            $user->notify(new ResetPasswordNotification($codes->issue(OneTimeCode::RESET_PASSWORD, $user)));
        }

        $request->session()->put(self::SESSION_KEY, $email);

        return to_route('password.reset')->with('status', 'code-sent');
    }

    /**
     * Pantalla para escribir el código y la contraseña nueva. Sin correo en sesión
     * vuelve a pedir el correo.
     */
    public function edit(Request $request): Response|RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_KEY);

        if (! is_string($email)) {
            return to_route('password.request');
        }

        return Inertia::render('auth/ResetPassword', [
            'email' => $email,
            'status' => $request->session()->get('status'),
            'codeLength' => Config::integer('arena.one_time_codes.length'),
            'expireMinutes' => Config::integer('arena.one_time_codes.expire_minutes'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    /**
     * Qué hace (simple):
     * - Revisa el código y guarda la contraseña nueva. Toca seguridad (contraseñas).
     *
     * Paso a paso:
     * - Toma el correo de la sesión (no del formulario: no se puede cambiar).
     * - Valida el formato del código.
     * - Busca la cuenta y compara el código; si algo falla, el mismo error genérico.
     * - Valida código y contraseña (segura, confirmada, distinta al documento) ANTES de
     *   gastar el código.
     * - Guarda la contraseña nueva.
     * - Cambia el remember_token (cierra sesiones "recordarme"), dispara PasswordReset,
     *   limpia la sesión y manda al login.
     *
     * Parámetros:
     * - $request: code, password y password_confirmation.
     * - $codes: acción de códigos de un solo uso.
     *
     * Retorna:
     * - RedirectResponse: al login con aviso.
     *
     * Quién llama a este método y para qué:
     * - Ruta POST /reset-password (password.update).
     *
     * A quién llama este método y para qué:
     * - OneTimeCode::verify(): compara el código.
     * - passwordRules(): reglas de contraseña (PasswordValidationRules).
     *
     * @throws ValidationException si el código no sirve o la contraseña no cumple.
     */
    public function update(Request $request, OneTimeCode $codes): RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_KEY);

        if (! is_string($email)) {
            return to_route('password.request');
        }

        $user = User::query()->where('email', $email)->first();
        $length = Config::integer('arena.one_time_codes.length');

        // Primero se valida todo; el código se gasta solo si la contraseña ya cumple.
        $request->validate([
            'code' => ['required', 'string', "digits:{$length}"],
            'password' => $this->passwordRules($user?->document_number),
        ], [], ['code' => 'código', 'password' => 'contraseña']);

        if ($user === null || ! $codes->verify(OneTimeCode::RESET_PASSWORD, $user, $request->string('code')->toString())) {
            throw ValidationException::withMessages([
                'code' => 'El código no es válido o ya venció. Revisa tu correo o pide uno nuevo.',
            ]);
        }

        // Nueva contraseña y nuevo remember_token (cierra las sesiones "recordarme").
        $user->forceFill([
            'password' => $request->string('password')->toString(),
            'remember_token' => Str::random(60),
        ])->save();

        event(new PasswordReset($user));

        $request->session()->forget(self::SESSION_KEY);

        return to_route('login')->with('status', 'Tu contraseña se cambió. Ya puedes iniciar sesión.');
    }

    private function normalizeEmail(mixed $email): mixed
    {
        return is_string($email) && config('fortify.lowercase_usernames') ? Str::lower(trim($email)) : $email;
    }
}
