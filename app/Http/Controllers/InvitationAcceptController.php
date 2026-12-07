<?php

namespace App\Http\Controllers;

use App\Actions\Invitations\AcceptInvitation;
use App\Concerns\DocumentValidationRules;
use App\Concerns\PasswordValidationRules;
use App\Models\Invitation;
use App\Support\FileRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Página pública (sin sesión) para aceptar una invitación, en dos pasos y sin tokens en
 * la URL:
 * 1) La persona escribe su correo y el código que le llegó (verify()).
 * 2) Escribe su documento, elige su contraseña y se crea su cuenta (store()).
 * Entre un paso y otro, el id de la invitación validada queda en la sesión.
 * Rutas con throttle para que no se puedan probar códigos a lo loco.
 */
class InvitationAcceptController extends Controller
{
    use DocumentValidationRules, PasswordValidationRules;

    private const SESSION_KEY = 'invitation.accept_id';

    /**
     * Qué hace (simple):
     * - Muestra el paso 1 (correo + código) o, si ya se validó, el paso 2 (crear cuenta).
     *
     * Paso a paso:
     * - Con ?cambiar=1 olvida la invitación validada (para usar otro código).
     * - Busca la invitación guardada en la sesión y revisa que siga vigente.
     * - Si sirve: envía nombre, correo y empresa (solo lectura) para el paso 2.
     * - Si no: envía invitation = null y la página muestra el paso 1.
     *
     * Parámetros:
     * - $request: sesión y "cambiar".
     *
     * Retorna:
     * - Response: página auth/AcceptInvitation.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /invitations/accept (botón del correo).
     *
     * A quién llama este método y para qué:
     * - Invitation::findUsableById(): revisa que la invitación siga vigente.
     */
    public function show(Request $request): Response
    {
        if ($request->boolean('cambiar')) {
            $request->session()->forget(self::SESSION_KEY);
        }

        $id = $request->session()->get(self::SESSION_KEY);
        $invitation = is_int($id) ? Invitation::findUsableById($id) : null;

        return Inertia::render('auth/AcceptInvitation', [
            'invitation' => $invitation ? [
                'full_name' => $invitation->full_name,
                'email' => $invitation->email,
                'company' => $invitation->company->name,
            ] : null,
            'codeLength' => Config::integer('arena.invitations.code_length'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    /**
     * Qué hace (simple):
     * - Paso 1: revisa correo + código y, si coinciden con una invitación vigente, la
     *   guarda en la sesión para el paso 2. Toca seguridad.
     *
     * Paso a paso:
     * - Valida que vengan correo y código.
     * - Busca la invitación con Invitation::findUsable() (correo + hash del código).
     * - Si no hay: error genérico (no dice si el correo existe).
     * - Si hay: regenera la sesión, guarda el id y vuelve a la página.
     *
     * Parámetros:
     * - $request: email y code.
     *
     * Retorna:
     * - RedirectResponse: a la página de aceptar (ahora en el paso 2).
     *
     * Quién llama a este método y para qué:
     * - Ruta POST /invitations/accept/code.
     *
     * A quién llama este método y para qué:
     * - Invitation::findUsable(): valida correo + código.
     *
     * @throws ValidationException si el código no sirve.
     */
    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate(
            ['email' => ['required', 'string', 'email', 'max:255'], 'code' => ['required', 'string', 'max:20']],
            [],
            ['email' => 'correo electrónico', 'code' => 'código'],
        );

        $invitation = Invitation::findUsable($data['email'], $data['code']);

        if ($invitation === null) {
            throw ValidationException::withMessages([
                'code' => 'El correo y el código no coinciden con una invitación vigente.',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, $invitation->id);

        return to_route('invitations.accept');
    }

    /**
     * Qué hace (simple):
     * - Paso 2: crea la cuenta del invitado con su documento y contraseña e inicia su sesión.
     *   Toca seguridad: crea cuentas a partir de una invitación.
     *
     * Paso a paso:
     * - Si en la sesión no hay invitación validada, vuelve al paso 1.
     * - Valida documento (tipo + número sin repetir) y contraseña (mismas reglas que el
     *   registro, con confirmación y distinta al documento).
     * - AcceptInvitation crea la cuenta (correo ya verificado), rol y teams.
     * - Limpia la sesión, inicia sesión y la regenera.
     * - Redirige al dashboard (los invitados nunca van al asistente).
     *
     * Parámetros:
     * - $request: document_type, document_number, password, password_confirmation y
     *   avatar (foto opcional).
     * - $acceptInvitation: acción que crea la cuenta.
     *
     * Retorna:
     * - RedirectResponse: al dashboard con aviso, o al paso 1.
     *
     * Quién llama a este método y para qué:
     * - Ruta POST /invitations/accept.
     *
     * A quién llama este método y para qué:
     * - AcceptInvitation::handle(): crea la cuenta.
     * - Auth::login(): inicia la sesión.
     */
    public function store(Request $request, AcceptInvitation $acceptInvitation): RedirectResponse
    {
        $id = $request->session()->get(self::SESSION_KEY);

        if (! is_int($id)) {
            return to_route('invitations.accept');
        }

        $account = $request->validate(
            [
                ...$this->documentRules($request->input('document_type')),
                'password' => $this->passwordRules($request->input('document_number')),
                ...FileRules::image('avatar'),
            ],
            [],
            ['password' => 'contraseña', 'avatar' => 'foto de perfil', ...$this->documentAttributes()],
        );

        $user = $acceptInvitation->handle(
            $id,
            Arr::only($account, ['password', 'document_type', 'document_number']),
            $request->file('avatar'),
        );

        $request->session()->forget(self::SESSION_KEY);
        Auth::login($user);
        $request->session()->regenerate();

        return $this->redirectWithSuccess(route('dashboard'), '¡Bienvenido a '.config('app.name').'!');
    }
}
