<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

/**
 * Roles: son globales (los comparten todas las empresas), por eso solo los
 * administra un usuario de plataforma. Los roles de sistema no se pueden borrar.
 */
class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPlatformUser() && $user->can('roles.view');
    }

    public function create(User $user): bool
    {
        return $user->isPlatformUser() && $user->can('roles.create');
    }

    public function update(User $user, Role $role): bool
    {
        return $user->isPlatformUser() && $user->can('roles.update');
    }

    public function delete(User $user, Role $role): bool
    {
        return $user->isPlatformUser() && $user->can('roles.delete') && ! $role->isSystem();
    }
}
