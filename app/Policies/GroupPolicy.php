<?php

namespace App\Policies;

/**
 * Group: permiso "groups.*" + proyecto visible (ver ProjectChildPolicy).
 */
class GroupPolicy extends ProjectChildPolicy
{
    protected function module(): string
    {
        return 'groups';
    }
}
