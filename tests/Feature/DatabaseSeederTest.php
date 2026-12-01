<?php

namespace Tests\Feature;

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
        config([
            'arena.seed.admin.email' => 'admin@example.com',
            'arena.seed.admin.password' => 'secret-password',
        ]);

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $admin = User::sole();

        $this->assertSame(config('arena.seed.company'), $admin->company->name);
        $this->assertSame([config('arena.seed.team')], $admin->teams->pluck('name')->all());
        $this->assertTrue($admin->hasRole(config('arena.super_admin_role')));
        $this->assertTrue($admin->hasAllPermissions(Permission::all()));
        $this->assertNotNull($admin->email_verified_at);
    }
}
