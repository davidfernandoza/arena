<?php

namespace App\Notifications;

use App\Enums\NotificationEvent;
use App\Models\User;
use App\Support\BrandedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Un aviso de Arena (bloque A). Una sola clase para todos los eventos: el texto ya
 * viene armado (NotifyProjectEvent). Se encola y sale después de que la transacción
 * termine bien (afterCommit), por la campanita (canal database) y/o por correo,
 * según lo que eligió cada persona.
 */
class ArenaNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  NotificationEvent  $event  tipo de aviso.
     * @param  string  $message  texto en español, ya armado.
     * @param  string|null  $url  a dónde lleva el clic (ej. la tarea con ?task=ID).
     * @param  int|null  $projectId  proyecto del aviso (filtro del módulo); null = general.
     * @param  int|null  $taskId  tarea del aviso, si hay.
     * @param  string|null  $projectName  nombre del proyecto para mostrar.
     */
    public function __construct(
        public NotificationEvent $event,
        public string $message,
        public ?string $url,
        public ?int $projectId = null,
        public ?int $taskId = null,
        public ?string $projectName = null,
    ) {
        $this->afterCommit();
    }

    /**
     * Qué hace (simple):
     * - Elige por dónde sale el aviso para esta persona.
     *
     * Paso a paso:
     * - Lee User::notificationChannels() (lo que eligió o el valor por defecto).
     * - app → "database" (campanita); mail → "mail".
     *
     * Parámetros:
     * - $notifiable: quien recibe.
     *
     * Retorna:
     * - list<string>: canales (vacío = silenciado).
     *
     * Quién llama a este método y para qué:
     * - Laravel, al enviar.
     *
     * A quién llama este método y para qué:
     * - User::notificationChannels().
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        if (! $notifiable instanceof User) {
            return [];
        }

        $channels = $notifiable->notificationChannels($this->event);

        return array_values(array_filter([
            $channels['app'] ? 'database' : null,
            $channels['mail'] ? 'mail' : null,
        ]));
    }

    /**
     * Tipo guardado en notifications.type (para filtrar por evento).
     */
    public function databaseType(object $notifiable): string
    {
        return $this->event->value;
    }

    /**
     * Datos que guarda la campanita.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => $this->event->value,
            'message' => $this->message,
            'url' => $this->url,
            'project_id' => $this->projectId,
            'project_name' => $this->projectName,
            'task_id' => $this->taskId,
        ];
    }

    /**
     * Correo en español con la plantilla de Arena (HTML + texto) y botón al lugar del aviso.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return BrandedMail::make($this->event->label().($this->projectName ? " · {$this->projectName}" : ''), [
            'preheader' => $this->message,
            'greeting' => __('notifications.mail_greeting', ['name' => $notifiable instanceof User ? $notifiable->full_name : '']),
            'intro' => [$this->message],
            'action' => $this->url === null ? null : ['text' => __('notifications.mail_action'), 'url' => $this->url],
            'outro' => [__('notifications.mail_footer')],
        ]);
    }
}
