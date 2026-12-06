<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

/**
 * Tipos de acción que generan un aviso (bloque A).
 * - Por proyecto: cada proyecto decide a quién se avisa (project_notification_rules).
 * - Generales (del sistema): los define el sistema, no se configuran por proyecto
 *   (hoy: te agregaron a un team).
 * Cada persona elige si recibe cada tipo en la app (campanita) y/o por correo.
 */
enum NotificationEvent: string
{
    use HasLabels;

    case TaskCreated = 'task_created';
    case TaskAssigned = 'task_assigned';
    case StatusChanged = 'status_changed';
    case TaskClosed = 'task_closed';
    case CommentCreated = 'comment_created';
    case Mentioned = 'mentioned';
    case FileAttached = 'file_attached';
    case DueSoon = 'due_soon';
    case Overdue = 'overdue';
    case FormTaskCreated = 'form_task_created';
    case SprintClosed = 'sprint_closed';
    case SprintStarted = 'sprint_started';
    case AddedToTeam = 'added_to_team';

    protected static function labelKey(): string
    {
        return 'notifications.events';
    }

    /**
     * Si cada proyecto decide a quién se avisa (true) o es un aviso general del sistema.
     */
    public function isProjectEvent(): bool
    {
        return $this !== self::AddedToTeam;
    }

    /**
     * Eventos configurables por proyecto (para la matriz de la configuración del proyecto).
     *
     * @return list<self>
     */
    public static function projectEvents(): array
    {
        return array_values(array_filter(self::cases(), fn (self $event): bool => $event->isProjectEvent()));
    }
}
