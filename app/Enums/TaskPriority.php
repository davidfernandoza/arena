<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

/**
 * Prioridad de una tarea.
 */
enum TaskPriority: string
{
    use HasLabels;

    case Urgent = 'urgente';
    case High = 'alta';
    case Normal = 'normal';
    case Low = 'baja';
    case Delete = 'borrar';

    protected static function labelKey(): string
    {
        return 'tasks.priorities';
    }
}
