<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

/**
 * Tipo de rol:
 * - company: se asigna dentro de una empresa (administrador, product manager, cliente...).
 * - platform: administra la plataforma completa (super-administrador). Solo lo asigna
 *   otro usuario de plataforma.
 */
enum RoleType: string
{
    use HasLabels;

    case Company = 'company';
    case Platform = 'platform';

    protected static function labelKey(): string
    {
        return 'roles.types';
    }
}
