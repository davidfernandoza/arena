<?php

namespace App\Enums;

/**
 * Tipos de área de un proyecto.
 * - General: ordena tareas (ej. backlog con grupos "Todas las tareas", "Bugs").
 * - Sprint: cada grupo es un sprint con fecha de apertura y cierre (usa areas.sprint_days).
 * - Document: los grupos funcionan como carpetas de documentos.
 */
enum AreaType: string
{
    case General = 'general';
    case Sprint = 'sprint';
    case Document = 'document';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
