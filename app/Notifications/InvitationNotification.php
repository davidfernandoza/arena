<?php

namespace App\Notifications;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Config;

/**
 * Correo de invitación a una empresa. Va en cola y solo después de que la
 * transacción que creó la invitación se confirme (afterCommit).
 */
class InvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  Invitation  $invitation  invitación a la que pertenece el enlace.
     * @param  string  $token  token en claro del enlace (no se guarda en la base de datos).
     */
    public function __construct(public Invitation $invitation, public string $token)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Qué hace (simple):
     * - Arma el correo con el enlace para terminar el registro.
     *
     * Paso a paso:
     * - Pone el nombre de la empresa en el asunto.
     * - Agrega el botón con la ruta invitations.accept y el token.
     * - Avisa cuántos días dura el enlace.
     *
     * Parámetros:
     * - $notifiable: destinatario (ruta "mail" con el correo invitado).
     *
     * Retorna:
     * - MailMessage: el correo listo para enviar.
     *
     * Quién llama a este método y para qué:
     * - El sistema de notificaciones de Laravel al procesar la cola.
     *
     * A quién llama este método y para qué:
     * - route(): arma el enlace absoluto.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $company = $this->invitation->company()->withoutGlobalScopes()->value('name');

        return (new MailMessage)
            ->subject("Te invitaron a {$company} en ".config('app.name'))
            ->greeting("Hola, {$this->invitation->full_name}")
            ->line("Te invitaron a unirte a {$company} en ".config('app.name').'.')
            ->action('Aceptar invitación', route('invitations.accept', $this->token))
            ->line('El enlace vence en '.Config::integer('arena.invitations.expire_days').' días.')
            ->line('Si no esperabas esta invitación, puedes ignorar este correo.');
    }
}
