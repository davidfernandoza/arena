<?php

namespace App\Models;

use App\Enums\NotificationEvent;
use App\Enums\NotificationRecipient;
use App\Models\Concerns\RecordsActivity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Regla de avisos de un proyecto (bloque A): "por este evento, avisar a este
 * destinatario". Una fila por combinación activa; desmarcar = soft delete.
 *
 * @property int $id
 * @property int $id_project
 * @property NotificationEvent $event
 * @property NotificationRecipient $recipient
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['id_project', 'event', 'recipient'])]
class ProjectNotificationRule extends Model
{
    use RecordsActivity, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['event' => NotificationEvent::class, 'recipient' => NotificationRecipient::class];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'id_project');
    }

    /**
     * Nombre legible para la auditoría (ej. "Comentario nuevo → Responsable").
     */
    public function activityLabel(): string
    {
        return $this->event->label().' → '.$this->recipient->label();
    }
}
