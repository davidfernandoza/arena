<?php

namespace App\Http\Resources;

use App\Enums\NotificationEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Un aviso de la campanita / módulo Notificaciones (bloque A).
 *
 * @mixin DatabaseNotification
 */
class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var array<string, mixed> $data */
        $data = (array) $this->data;
        $event = NotificationEvent::tryFrom((string) ($data['event'] ?? $this->type));

        return [
            'id' => $this->id,
            'event' => $event?->value,
            'event_label' => $event?->label() ?? '',
            'message' => (string) ($data['message'] ?? ''),
            'project_id' => $data['project_id'] ?? null,
            'project_name' => $data['project_name'] ?? null,
            'task_id' => $data['task_id'] ?? null,
            'is_read' => $this->read_at !== null,
            'created_at' => $this->created_at?->toIso8601String(),
            'created_at_diff' => $this->created_at?->diffForHumans(),
        ];
    }
}
