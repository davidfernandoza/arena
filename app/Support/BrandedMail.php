<?php

namespace App\Support;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Config;

/**
 * Arma todos los correos de Arena con la misma plantilla Blade:
 * - HTML: resources/views/emails/branded.blade.php (diseño con tablas y estilos en línea,
 *   que es lo que soportan Gmail, Outlook y Apple Mail).
 * - Texto plano: resources/views/emails/branded-text.blade.php. Mandar las dos versiones
 *   (multipart/alternative) ayuda a no caer en spam y a leerse en cualquier cliente.
 */
class BrandedMail
{
    /**
     * Qué hace (simple):
     * - Crea el correo con asunto y contenido usando la plantilla de Arena.
     *
     * Paso a paso:
     * - Completa el contenido con valores vacíos para lo que no se mande.
     * - Agrega nombre de la app, color de marca y URL de la app.
     * - Le dice a MailMessage que use la vista HTML y la vista de texto plano.
     *
     * Parámetros:
     * - $subject: asunto del correo.
     * - $content: partes del correo:
     *   - preheader: texto corto que se ve junto al asunto en la bandeja (opcional).
     *   - greeting: saludo ("Hola, Ana").
     *   - intro: párrafos antes del botón o código.
     *   - code: código grande para copiar (verificación), opcional.
     *   - action: ['text' => ..., 'url' => ...] para el botón, opcional.
     *   - outro: párrafos finales (vencimiento, "si no fuiste tú...").
     *
     * Retorna:
     * - MailMessage: listo para devolver desde toMail() de una notificación.
     *
     * Quién llama a este método y para qué:
     * - VerifyEmailCodeNotification, ResetPasswordNotification, InvitationNotification,
     *   ArenaNotification: todos los correos con el mismo diseño.
     *
     * A quién llama este método y para qué:
     * - MailMessage::view(): HTML + texto plano.
     *
     * @param  array{preheader?: string, greeting?: string, intro?: list<string>, code?: string|null, action?: array{text: string, url: string}|null, outro?: list<string>}  $content
     */
    public static function make(string $subject, array $content): MailMessage
    {
        $data = [
            'subject' => $subject,
            'preheader' => $content['preheader'] ?? '',
            'greeting' => $content['greeting'] ?? '',
            'intro' => $content['intro'] ?? [],
            'code' => $content['code'] ?? null,
            'action' => $content['action'] ?? null,
            'outro' => $content['outro'] ?? [],
            'appName' => Config::string('app.name'),
            'appUrl' => Config::string('app.url'),
            // Ícono en PNG con URL absoluta (public/images/arena-mark.png).
            'markUrl' => asset('images/arena-mark.png'),
            'brandColor' => Config::string('arena.mail.brand_color'),
            'brandDark' => Config::string('arena.mail.brand_dark'),
            'brandSoft' => Config::string('arena.mail.brand_soft'),
            'accentColor' => Config::string('arena.mail.accent_color'),
        ];

        return (new MailMessage)
            ->subject($subject)
            ->view(['emails.branded', 'emails.branded-text'], $data);
    }
}
