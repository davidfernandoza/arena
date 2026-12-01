<?php

namespace App\Policies;

/**
 * Status: permiso "status.*" + proyecto visible (ver ProjectChildPolicy).
 */
class StatusPolicy extends ProjectChildPolicy
{
    protected function module(): string
    {
        return 'status';
    }
}
