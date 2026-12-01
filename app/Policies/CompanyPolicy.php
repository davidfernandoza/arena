<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

/**
 * Empresas: solo usuarios de plataforma (companies.view-all) las administran.
 */
class CompanyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPlatformUser() && $user->can('companies.view');
    }

    public function create(User $user): bool
    {
        return $user->isPlatformUser() && $user->can('companies.create');
    }

    public function update(User $user, Company $company): bool
    {
        return $user->isPlatformUser() && $user->can('companies.update');
    }

    public function delete(User $user, Company $company): bool
    {
        return $user->isPlatformUser() && $user->can('companies.delete');
    }
}
