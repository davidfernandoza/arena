<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

/**
 * Empresas y roles: solo usuarios de plataforma (companies.view-all).
 */
class PlatformManagementTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    public function test_platform_admin_opens_every_management_page(): void
    {
        $platform = $this->platformAdmin();

        foreach (['companies' => 'companies', 'roles' => 'roles', 'teams' => 'teams', 'users' => 'users'] as $route => $prop) {
            $this->actingAs($platform)->get(route("{$route}.index"))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->component("{$route}/Index")->has("{$prop}.data")->has("{$prop}.meta"));
        }
    }

    public function test_company_admin_cannot_manage_roles_or_companies(): void
    {
        $admin = $this->companyAdmin();

        $this->actingAs($admin)->get(route('roles.index'))->assertForbidden();
        $this->actingAs($admin)->post(route('roles.store'), ['name' => 'nuevo'])->assertForbidden();
        $this->actingAs($admin)->get(route('companies.index'))->assertForbidden();
    }

    public function test_platform_admin_creates_role_with_permissions(): void
    {
        $platform = $this->platformAdmin();

        $this->actingAs($platform)->post(route('roles.store'), ['name' => 'lector', 'permissions' => ['tasks.view']])
            ->assertSessionHasNoErrors();

        $this->assertSame(['tasks.view'], Role::findByName('lector', 'web')->permissions->pluck('name')->all());
    }

    public function test_system_roles_cannot_be_deleted(): void
    {
        $platform = $this->platformAdmin();
        foreach (['arena.super_admin_role', 'arena.company_admin_role'] as $key) {
            $role = Role::findByName(Config::string($key), 'web');

            $this->actingAs($platform)->delete(route('roles.destroy', $role))->assertForbidden();
        }
    }

    public function test_company_with_users_cannot_be_deleted(): void
    {
        $platform = $this->platformAdmin();
        $company = Company::factory()->create();
        User::factory()->create(['id_company' => $company->id]);

        $this->actingAs($platform)->delete(route('companies.destroy', $company))->assertSessionHasErrors('company');
        $this->assertNotSoftDeleted($company);
    }
}
