<?php

namespace App\Actions\Invitations;

use App\Models\Invitation;
use App\Notifications\InvitationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Crea o reenvía una invitación y manda el correo con un enlace nuevo.
 */
class SendInvitation
{
    /**
     * Qué hace (simple):
     * - Guarda la invitación con un código nuevo y envía el correo. Si es un reenvío, el
     *   código anterior deja de servir. Toca seguridad: genera el código de acceso.
     *
     * Paso a paso:
     * - Abre una transacción.
     * - Genera código nuevo y vencimiento (Invitation::issueCode) y guarda.
     * - Si vienen teams, sincroniza el pivote invitation_has_team.
     * - Encola el correo; sale solo cuando la transacción se confirma.
     *
     * Parámetros:
     * - $invitation: invitación nueva (sin guardar) o existente (reenvío).
     * - $teamIds: teams a los que entrará la persona; null = no tocar los teams (reenvío).
     *
     * Retorna:
     * - Invitation: la invitación guardada.
     *
     * Quién llama a este método y para qué:
     * - InvitationController::store(): invitar desde Usuarios o desde el asistente (paso 3).
     * - InvitationController::resend(): mandar otro enlace.
     *
     * A quién llama este método y para qué:
     * - Invitation::issueCode(): código y vencimiento.
     * - Invitation::syncPivot(): guarda teams con soft delete.
     * - Notification::route(): manda el correo a un correo que todavía no es usuario.
     *
     * @param  list<int>|null  $teamIds
     */
    public function handle(Invitation $invitation, ?array $teamIds = null): Invitation
    {
        return DB::transaction(function () use ($invitation, $teamIds): Invitation {
            $code = $invitation->issueCode();
            $invitation->save();

            if ($teamIds !== null) {
                $invitation->syncPivot($invitation->teams(), $teamIds);
            }

            Notification::route('mail', $invitation->email)
                ->notify(new InvitationNotification($invitation, $code));

            return $invitation;
        });
    }
}
