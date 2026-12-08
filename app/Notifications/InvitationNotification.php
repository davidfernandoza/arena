<?php

namespace App\Notifications;

use App\Models\Invitation;
use App\Support\BrandedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;

/**
 * Correo de invitación a una empresa. Va en cola y solo después de que la
 * transacción que creó la invitación se confirme (afterCommit).
 * Lleva un botón con enlace firmado que abre directo el formulario para terminar el registro.
 * El código de la invitación no se muestra: solo sirve para invalidar enlaces viejos al reenviar.
 */
class InvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  Invitation  $invitation  invitación a la que pertenece el código.
     * @param  string  $code  código en claro (no se muestra; en la base de datos queda su hash).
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
     * - Arma el correo con el botón que lleva a terminar el registro.
     *
     * Paso a paso:
     * - Pone el nombre de la empresa en el asunto.
     * - Recuerda con qué correo se va a registrar.
     * - El botón es un enlace firmado (invitations.accept.link) que lleva directo a terminar
     *   el registro; vence con la invitación.
     * - Avisa cuántos días dura la invitación.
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
     * - URL::temporarySignedRoute() y Invitation::linkVersion(): enlace firmado del botón.
     * - BrandedMail::make(): plantilla de correos de Arena.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $company = $this->invitation->company()->withoutGlobalScopes()->value('name');
        $app = Config::string('app.name');
        $days = Config::integer('arena.invitations.expire_days');

        return BrandedMail::make("Te invitaron a {$company} en {$app}", [
            'preheader' => "Termina tu registro en {$company}. La invitación vence en {$days} días.",
            'greeting' => "Hola, {$this->invitation->full_name}",
            'intro' => [
                "Te invitaron a unirte a {$company} en {$app}.",
                "Usa el botón para terminar tu registro con tu correo ({$this->invitation->email}).",
            ],
            // Sin código visible: el botón ya lleva directo al registro.
            'code' => null,
            // Enlace firmado: lleva directo al formulario de registro y vence con la invitación.
            'action' => ['text' => 'Terminar mi registro', 'url' => URL::temporarySignedRoute(
                'invitations.accept.link',
                $this->invitation->expires_at,
                ['id' => $this->invitation->id, 'v' => $this->invitation->linkVersion()],
            )],
            'outro' => [
                "La invitación vence en {$days} días.",
                'Si no esperabas esta invitación, puedes ignorar este correo.',
            ],
        ]);
    }
}
