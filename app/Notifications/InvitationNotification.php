<?php

namespace App\Notifications;

use App\Models\Invitation;
use App\Support\BrandedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Config;

/**
 * Correo de invitación a una empresa. Va en cola y solo después de que la
 * transacción que creó la invitación se confirme (afterCommit).
 * Lleva un código y un botón a la página de aceptar SIN token en la URL.
 */
class InvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  Invitation  $invitation  invitación a la que pertenece el código.
     * @param  string  $code  código en claro (en la base de datos solo queda su hash).
     */
    public function __construct(public Invitation $invitation, public string $code)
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
     * - Arma el correo con el código de invitación y el botón a la página de aceptar.
     *
     * Paso a paso:
     * - Pone el nombre de la empresa en el asunto.
     * - Muestra el código grande y el correo con el que se debe usar.
     * - El botón lleva a invitations.accept (sin token; ahí se escribe correo + código).
     * - Avisa cuántos días dura el código.
     *
     * Parámetros:
     * - $notifiable: destinatario (ruta "mail" con el correo invitado).
     *
     * Retorna:
     * - MailMessage: correo HTML + texto plano.
     *
     * Quién llama a este método y para qué:
     * - El sistema de notificaciones de Laravel al procesar la cola.
     *
     * A quién llama este método y para qué:
     * - route(): enlace absoluto a la página de aceptar.
     * - BrandedMail::make(): plantilla de correos de Arena.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $company = $this->invitation->company()->withoutGlobalScopes()->value('name');
        $app = Config::string('app.name');
        $days = Config::integer('arena.invitations.expire_days');

        return BrandedMail::make("Te invitaron a {$company} en {$app}", [
            'preheader' => "Tu código de invitación a {$company}. Vence en {$days} días.",
            'greeting' => "Hola, {$this->invitation->full_name}",
            'intro' => [
                "Te invitaron a unirte a {$company} en {$app}.",
                "Entra a la página de invitaciones, escribe tu correo ({$this->invitation->email}) y este código:",
            ],
            'code' => $this->code,
            'action' => ['text' => 'Ir a aceptar la invitación', 'url' => route('invitations.accept')],
            'outro' => [
                "El código vence en {$days} días.",
                'Si no esperabas esta invitación, puedes ignorar este correo.',
            ],
        ]);
    }
}
