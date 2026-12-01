<?php

namespace Tests\Concerns;

use App\Models\Company;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Config;

/**
 * Crea usuarios con los roles reales del seeder para tests de autorización.
 * - platformAdmin(): rol super-administrador (todo el sistema, incluye companies.view-all).
 * - companyAdmin(): rol administrador (su empresa: todo menos companies.view-all).
 */
trait CreatesUsersWithRoles
{
    protected function platformAdmin(?Company $company = null): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        return $this->userInCompany($company)->assignRole(Config::string('arena.super_admin_role'));
    }

    protected function companyAdmin(?Company $company = null): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        return $this->userInCompany($company)->assignRole(Config::string('arena.company_admin_role'));
    }

    private function userInCompany(?Company $company): User
    {
        return User::factory()->create($company ? ['id_company' => $company->id] : []);
    }
}
