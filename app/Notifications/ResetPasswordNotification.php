<?php

namespace App\Notifications;

use App\Support\BrandedMail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Config;

/**
 * Correo con el código para restablecer la contraseña (sin enlaces con token).
 * No va en cola: la persona está esperando el código en la pantalla.
 */
class ResetPasswordNotification extends Notification
{
    /**
     * @param  string  $code  código en claro (en caché solo queda su HMAC).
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
     * - Arma el correo con el código para elegir una contraseña nueva. Toca seguridad.
     *
     * Paso a paso:
     * - Muestra el código grande y cuántos minutos dura.
     * - Avisa que lo ignore si no pidió el cambio.
     *
     * Parámetros:
     * - $notifiable: usuario que pidió restablecer.
     *
     * Retorna:
     * - MailMessage: correo HTML + texto plano.
     *
     * Quién llama a este método y para qué:
     * - Laravel, desde PasswordResetCodeController::send().
     *
     * A quién llama este método y para qué:
     * - BrandedMail::make(): plantilla de correos de Arena.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $minutes = Config::integer('arena.one_time_codes.expire_minutes');
        $app = Config::string('app.name');

        return BrandedMail::make("Tu código para restablecer la contraseña de {$app}: {$this->code}", [
            'preheader' => "Usa este código para elegir una contraseña nueva. Vence en {$minutes} minutos.",
            'greeting' => 'Hola, '.($notifiable->full_name ?? ''),
            'intro' => ['Recibimos una solicitud para restablecer tu contraseña. Escribe este código en la pantalla de Arena:'],
            'code' => $this->code,
            'outro' => [
                "El código vence en {$minutes} minutos y solo se puede usar una vez.",
                'Si no pediste este cambio, ignora este correo: tu contraseña sigue igual.',
            ],
        ]);
    }
}
