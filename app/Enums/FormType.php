<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

/**
 * Visibilidad de un formulario.
 * - Public: cualquier persona con el link (uuid) lo puede llenar.
 * - Closed: solo los usuarios listados en user_has_form lo pueden llenar.
 */
enum FormType: string
{
    use HasLabels;

    case Public = 'public';
    case Closed = 'closed';

    protected static function labelKey(): string
    {
        return 'forms.types';
    }
}
