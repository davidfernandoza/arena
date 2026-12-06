<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

/**
 * A quién se le avisa en un proyecto (bloque A). Se combina con NotificationEvent en
 * project_notification_rules. Nunca se avisa a quien hizo la acción ni a quien no
 * puede ver la tarea.
 */
enum NotificationRecipient: string
{
    use HasLabels;

    case Responsible = 'responsible';
    case Creator = 'creator';
    case Watchers = 'watchers';
    case Mentioned = 'mentioned';
    case ProjectTeams = 'project_teams';

    protected static function labelKey(): string
    {
        return 'notifications.recipients';
    }
}
