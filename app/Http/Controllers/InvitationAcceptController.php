<?php

namespace App\Http\Controllers;

use App\Actions\Invitations\AcceptInvitation;
use App\Concerns\PasswordValidationRules;
use App\Models\Invitation;
use App\Support\FileRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Página pública (sin sesión) donde el invitado elige su contraseña y se crea su cuenta.
 * Rutas con throttle para que no se puedan probar tokens a lo loco.
 */
class InvitationAcceptController extends Controller
{
    use PasswordValidationRules;

    /**
     * Qué hace (simple):
     * - Muestra el formulario para terminar el registro, o un aviso si el enlace ya no sirve.
     *
     * Paso a paso:
     * - Busca la invitación con Invitation::findUsable().
     * - Si sirve: envía nombre, correo y empresa (solo lectura) para el formulario.
     * - Si no: envía invitation = null y la página muestra "enlace no válido".
     *
     * Parámetros:
     * - $token: token en claro del enlace.
     *
     * Retorna:
     * - Response: página auth/AcceptInvitation.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /invitations/accept/{token} (enlace del correo).
     *
     * A quién llama este método y para qué:
     * - Invitation::findUsable(): valida el enlace.
     */
    public function show(string $token): Response
    {
        $invitation = Invitation::findUsable($token);

        return Inertia::render('auth/AcceptInvitation', [
            'token' => $token,
            'invitation' => $invitation ? [
                'full_name' => $invitation->full_name,
                'email' => $invitation->email,
                'company' => $invitation->company->name,
            ] : null,
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    /**
     * Qué hace (simple):
     * - Crea la cuenta del invitado con la contraseña elegida e inicia su sesión.
     *   Toca seguridad: crea cuentas a partir de un enlace.
     *
     * Paso a paso:
     * - Valida la contraseña (mismas reglas que el registro, con confirmación).
     * - AcceptInvitation crea la cuenta (correo ya verificado), rol y teams.
     * - Inicia sesión y regenera la sesión.
     * - Redirige al dashboard (los invitados nunca van al asistente).
     *
     * Parámetros:
     * - $request: password, password_confirmation y avatar (foto opcional).
     * - $token: token en claro del enlace.
     * - $acceptInvitation: acción que crea la cuenta.
     *
     * Retorna:
     * - RedirectResponse: al dashboard con aviso.
     *
     * Quién llama a este método y para qué:
     * - Ruta POST /invitations/accept/{token}.
     *
     * A quién llama este método y para qué:
     * - AcceptInvitation::handle(): crea la cuenta.
     * - Auth::login(): inicia la sesión.
     */
    public function store(Request $request, string $token, AcceptInvitation $acceptInvitation): RedirectResponse
    {
        $request->validate(
            ['password' => $this->passwordRules(), ...FileRules::image('avatar')],
            [],
            ['password' => 'contraseña', 'avatar' => 'foto de perfil'],
        );

        $user = $acceptInvitation->handle($token, $request->string('password')->toString(), $request->file('avatar'));

        Auth::login($user);
        $request->session()->regenerate();

        return $this->redirectWithSuccess(route('dashboard'), '¡Bienvenido a '.config('app.name').'!');
    }
}
