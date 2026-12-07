<?php

namespace App\Http\Controllers;

use App\Actions\Invitations\SendInvitation;
use App\Http\Requests\InvitationRequest;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Invitar, reenviar y cancelar invitaciones (desde Usuarios y desde el asistente).
 * La lista de pendientes se muestra en UserController::index() y OnboardingController::show().
 */
class InvitationController extends Controller
{
    /**
     * Qué hace (simple):
     * - Crea una invitación y manda el correo con el enlace para terminar el registro.
     *
     * Paso a paso:
     * - InvitationRequest valida permiso, correo libre, rol de compañía y teams de la empresa.
     * - Arma la invitación con la empresa, el rol y quién invita.
     * - SendInvitation la guarda con su código y encola el correo.
     *
     * Parámetros:
     * - $request: full_name, email, id_role, teams (y id_company si es de plataforma).
     * - $sendInvitation: acción que guarda y envía.
     * - $actor: quien invita.
     *
     * Retorna:
     * - RedirectResponse: vuelve a la pantalla anterior con aviso.
     *
     * Quién llama a este método y para qué:
     * - Ruta POST /invitations (pantalla Usuarios y paso 3 del asistente).
     *
     * A quién llama este método y para qué:
     * - SendInvitation::handle(): guarda y envía el correo.
     */
    public function store(InvitationRequest $request, SendInvitation $sendInvitation, #[CurrentUser] User $actor): RedirectResponse
    {
        $invitation = new Invitation([
            'id_company' => $request->companyId(),
            'id_role' => $request->integer('id_role'),
            'invited_by' => $actor->id,
            'full_name' => $request->string('full_name')->toString(),
            'email' => $request->string('email')->lower()->toString(),
        ]);

        $sendInvitation->handle($invitation, array_values(array_map('intval', $request->validated('teams', []))));

        return $this->backWithSuccess('Invitación enviada.');
    }

    /**
     * Qué hace (simple):
     * - Manda otra vez la invitación con un enlace nuevo (el anterior deja de servir) y
     *   le renueva el vencimiento.
     *
     * Paso a paso:
     * - Revisa InvitationPolicy::update (permiso, empresa y que no esté aceptada).
     * - SendInvitation genera código nuevo y envía el correo (sin tocar los teams).
     *
     * Parámetros:
     * - $invitation: invitación pendiente.
     * - $sendInvitation: acción que guarda y envía.
     *
     * Retorna:
     * - RedirectResponse: vuelve con aviso.
     *
     * Quién llama a este método y para qué:
     * - Ruta POST /invitations/{invitation}/resend.
     *
     * A quién llama este método y para qué:
     * - SendInvitation::handle().
     */
    public function resend(Invitation $invitation, SendInvitation $sendInvitation): RedirectResponse
    {
        Gate::authorize('update', $invitation);

        $sendInvitation->handle($invitation);

        return $this->backWithSuccess('Invitación reenviada.');
    }

    /**
     * Qué hace (simple):
     * - Cancela una invitación pendiente (soft delete): su enlace deja de servir.
     *
     * Paso a paso:
     * - Revisa InvitationPolicy::delete.
     * - Borra con soft delete.
     *
     * Parámetros:
     * - $invitation: invitación pendiente.
     *
     * Retorna:
     * - RedirectResponse: vuelve con aviso.
     *
     * Quién llama a este método y para qué:
     * - Ruta DELETE /invitations/{invitation}.
     *
     * A quién llama este método y para qué:
     * - Model::delete() (SoftDeletes).
     */
    public function destroy(Invitation $invitation): RedirectResponse
    {
        Gate::authorize('delete', $invitation);

        $invitation->delete();

        return $this->backWithSuccess('Invitación cancelada.');
    }
}
