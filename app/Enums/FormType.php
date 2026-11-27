<?php

namespace App\Enums;

/**
 * Visibilidad de un formulario.
 * - Public: cualquier persona con el link (uuid) lo puede llenar.
 * - Closed: solo los usuarios listados en user_has_form lo pueden llenar.
 */
enum FormType: string
{
    case Public = 'public';
    case Closed = 'closed';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
