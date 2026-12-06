<?php

namespace Tests\Feature;

use App\Enums\RoleType;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

/**
 * Empresas: solo usuarios de plataforma (companies.view-all). Roles globales: solo
 * plataforma los cambia (los roles propios de empresa están en CompanyRoleTest, bloque K).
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

    public function test_company_admin_cannot_change_global_roles_or_manage_companies(): void
    {
        $admin = $this->companyAdmin();

        $role = Role::findByName(Config::string('arena.company_admin_role'), 'web');
        $this->actingAs($admin)->put(route('roles.update', $role), ['name' => $role->name, 'type' => 'company'])->assertForbidden();
        $cliente = Role::findByName('cliente', 'web');
        $this->actingAs($admin)->delete(route('roles.destroy', $cliente))->assertForbidden();
        $this->actingAs($admin)->get(route('companies.index'))->assertForbidden();
    }

    public function test_platform_admin_creates_role_with_permissions(): void
    {
        $platform = $this->platformAdmin();

        $this->actingAs($platform)->post(route('roles.store'), ['name' => 'lector', 'type' => 'company', 'permissions' => ['tasks.view']])
            ->assertSessionHasNoErrors();

        $role = Role::findByName('lector', 'web');
        $this->assertSame(['tasks.view'], $role->permissions->pluck('name')->all());
        $this->assertSame(RoleType::Company, $role->type);
    }

    public function test_company_role_cannot_receive_platform_permission(): void
    {
        $platform = $this->platformAdmin();

        $this->actingAs($platform)
            ->post(route('roles.store'), ['name' => 'espía', 'type' => 'company', 'permissions' => [Role::PLATFORM_PERMISSION]])
            ->assertSessionHasErrors('permissions.0');
        $this->assertNull(Role::query()->where('name', 'espía')->first());

        $this->actingAs($platform)
            ->post(route('roles.store'), ['name' => 'soporte', 'type' => 'platform', 'permissions' => [Role::PLATFORM_PERMISSION]])
            ->assertSessionHasNoErrors();
        $this->assertSame(RoleType::Platform, Role::findByName('soporte', 'web')->type);
    }

    public function test_system_roles_cannot_be_deleted_renamed_or_retyped(): void
    {
        $platform = $this->platformAdmin();

        foreach (Role::systemNames() as $name) {
            $role = Role::findByName($name, 'web');

            $this->actingAs($platform)->delete(route('roles.destroy', $role))->assertForbidden();
            $this->actingAs($platform)->put(route('roles.update', $role), ['name' => $name.' 2', 'type' => $role->type->value])
                ->assertSessionHasErrors('name');
            $other = $role->type === RoleType::Company ? 'platform' : 'company';
            $this->actingAs($platform)->put(route('roles.update', $role), ['name' => $name, 'type' => $other])
                ->assertSessionHasErrors('type');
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
