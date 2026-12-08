<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

/**
 * Teams: permiso de Spatie + misma empresa (o plataforma).
 */
class TeamPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('teams.view');
    }

    public function create(User $user): bool
    {
        return $user->can('teams.create');
    }

    public function update(User $user, Team $team): bool
    {
        return $user->can('teams.update') && $user->canAccessCompany($team->id_company);
    }

    public function delete(User $user, Team $team): bool
    {
        // El team por defecto de la empresa ("Administrativo") nunca se borra; sí se renombra.
        return ! $team->is_default && $user->can('teams.delete') && $user->canAccessCompany($team->id_company);
    }
}
