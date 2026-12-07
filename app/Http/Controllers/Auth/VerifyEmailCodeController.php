<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\OneTimeCode;
use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\ValidationException;

/**
 * Verifica el correo con el código que llegó por email (pantalla auth/VerifyEmail).
 */
class VerifyEmailCodeController extends Controller
{
    /**
     * Qué hace (simple):
     * - Revisa el código escrito y, si es correcto, marca el correo como verificado.
     *   Toca seguridad: la ruta tiene throttle para no probar códigos a lo loco.
     *
     * Paso a paso:
     * - Si el correo ya estaba verificado, manda al inicio.
     * - Valida que el código tenga solo dígitos y el largo configurado.
     * - Si el código no sirve (incorrecto, vencido o sin intentos), muestra error.
     * - Si sirve: marca el correo, dispara el evento Verified y manda al inicio.
     *
     * Parámetros:
     * - $request: "code" (el código del correo) y el usuario logueado.
     * - $codes: acción que guarda y revisa los códigos.
     *
     * Retorna:
     * - RedirectResponse: al inicio (?verified=1) o de vuelta con el error.
     *
     * Quién llama a este método y para qué:
     * - Ruta POST /email/verify-code (verification.code).
     *
     * A quién llama este método y para qué:
     * - OneTimeCode::verify(): compara el código (propósito VERIFY_EMAIL).
     * - User::markEmailAsVerified(): guarda la verificación.
     *
     * @throws ValidationException si el código no sirve.
     */
    public function store(Request $request, OneTimeCode $codes): RedirectResponse
    {
        $user = $request->user();
        $home = Config::string('fortify.home');

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended($home.'?verified=1');
        }

        $length = Config::integer('arena.one_time_codes.length');
        $request->validate(['code' => ['required', 'string', "digits:{$length}"]], [], ['code' => 'código']);

        if (! $codes->verify(OneTimeCode::VERIFY_EMAIL, $user, $request->string('code')->toString())) {
            throw ValidationException::withMessages([
                'code' => 'El código no es válido o ya venció. Revisa tu correo o pide uno nuevo.',
            ]);
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return redirect()->intended($home.'?verified=1');
    }
}
