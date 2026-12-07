<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

/**
 * Tipo de documento de identificación de una persona (Colombia).
 * Las etiquetas visibles están en lang/es/users.php ("document_types").
 */
enum DocumentType: string
{
    use HasLabels;

    case CitizenshipCard = 'cc';
    case ForeignerId = 'ce';
    case IdentityCard = 'ti';
    case Passport = 'pa';
    case TemporaryProtectionPermit = 'ppt';
    case Nit = 'nit';

    protected static function labelKey(): string
    {
        return 'users.document_types';
    }
}
