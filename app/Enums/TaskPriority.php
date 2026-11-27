<?php

namespace App\Enums;

/**
 * Prioridad de una tarea.
 */
enum TaskPriority: string
{
    case Urgent = 'urgente';
    case High = 'alta';
    case Normal = 'normal';
    case Low = 'baja';
    case Delete = 'borrar';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
