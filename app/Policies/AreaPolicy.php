<?php

namespace App\Policies;

/**
 * Area: permiso "areas.*" + proyecto visible (ver ProjectChildPolicy).
 */
class AreaPolicy extends ProjectChildPolicy
{
    protected function module(): string
    {
        return 'areas';
    }
}
