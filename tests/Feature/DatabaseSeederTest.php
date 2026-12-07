<?php

namespace Tests\Feature;

use App\Enums\RoleType;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_admin_with_company_team_and_all_permissions(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $admin = User::sole();

        $this->assertSame(config('arena.seed.company'), $admin->company->name);
        $this->assertSame([config('arena.seed.team')], $admin->teams->pluck('name')->all());
        $this->assertTrue($admin->hasRole(config('arena.super_admin_role')));
        $this->assertTrue($admin->hasAllPermissions(Permission::all()));
        $this->assertNotNull($admin->email_verified_at);
    }

    public function test_seeder_creates_platform_role_and_company_role_templates(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(RoleType::Platform, Role::findByName(config('arena.super_admin_role'), 'web')->type);

        foreach ([config('arena.company_admin_role'), 'product manager', 'cliente', 'usuario'] as $name) {
            $role = Role::findByName($name, 'web');

            $this->assertSame(RoleType::Company, $role->type);
            $this->assertTrue($role->isSystem());
            $this->assertFalse($role->hasPermissionTo(Role::PLATFORM_PERMISSION));
        }

        $this->assertFalse(Role::findByName('cliente', 'web')->hasPermissionTo('tasks.create'));
        $this->assertTrue(Role::findByName('product manager', 'web')->hasPermissionTo('tasks.create'));

        // "usuario": trabaja en los proyectos de sus teams, sin administrarlos.
        $usuario = Role::findByName('usuario', 'web');
        $this->assertTrue($usuario->hasAllPermissions(['projects.view', 'tasks.create', 'tasks.update', 'comments.create', 'files.create']));
        $this->assertFalse($usuario->hasAnyPermission(['tasks.delete', 'projects.update', 'projects.view-all', 'status.update', 'users.view']));
        $this->assertNull(Role::query()->where('name', 'miembro')->first());
    }
}
