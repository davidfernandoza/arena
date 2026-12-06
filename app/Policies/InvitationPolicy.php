<?php

namespace App\Policies;

use App\Models\Invitation;
use App\Models\User;

/**
 * Invitaciones: las maneja quien puede crear usuarios, solo en las empresas a las
 * que tiene acceso (la propia, o todas si es de plataforma).
 */
class InvitationPolicy
{
    public function create(User $user): bool
    {
        return $user->can('users.create');
    }

    public function update(User $user, Invitation $invitation): bool
    {
        return $user->can('users.create')
            && $invitation->accepted_at === null
            && $user->canAccessCompany($invitation->id_company);
    }

    public function delete(User $user, Invitation $invitation): bool
    {
        return $this->update($user, $invitation);
    }
}
