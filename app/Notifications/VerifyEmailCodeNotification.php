<?php

namespace App\Notifications;

use App\Support\BrandedMail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Config;

/**
 * Correo con el código para verificar el correo. No va en cola a propósito: la persona
 * está esperando el código en la pantalla y no debe depender de que el worker esté arriba.
 */
class VerifyEmailCodeNotification extends Notification
{
    /**
     * @param  string  $code  código en claro (solo vive en este correo; en caché queda su HMAC).
     */
    public function __construct(public string $code) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Qué hace (simple):
     * - Arma el correo con el código grande y cuánto dura.
     *
     * Paso a paso:
     * - Saluda por el nombre de la persona.
     * - Muestra el código y los minutos de vigencia.
     * - Avisa que lo ignore si no fue quien lo pidió.
     *
     * Parámetros:
     * - $notifiable: usuario que verifica su correo.
     *
     * Retorna:
     * - MailMessage: correo HTML + texto plano.
     *
     * Quién llama a este método y para qué:
     * - Laravel al enviar la notificación desde User::sendEmailVerificationNotification().
     *
     * A quién llama este método y para qué:
     * - BrandedMail::make(): plantilla de correos de Arena.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $minutes = Config::integer('arena.one_time_codes.expire_minutes');
        $app = Config::string('app.name');

        return BrandedMail::make("Tu código de verificación de {$app}: {$this->code}", [
            'preheader' => "Usa este código para verificar tu correo. Vence en {$minutes} minutos.",
            'greeting' => 'Hola, '.($notifiable->full_name ?? ''),
            'intro' => ["Usa este código para verificar tu correo en {$app}:"],
            'code' => $this->code,
            'outro' => [
                "El código vence en {$minutes} minutos y solo se puede usar una vez.",
                'Si no creaste una cuenta ni cambiaste tu correo, puedes ignorar este mensaje.',
            ],
        ]);
    }
}
