<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'full_name' => 'Ana Pérez',
            'email' => 'ana@example.com',
            'password' => 'password-segura',
            'password_confirmation' => 'password-segura',
            'document_type' => 'cc',
            'document_number' => '1000000002',
            ...$overrides,
        ];
    }

    public function test_creates_verified_user_in_admin_company_with_team(): void
    {
        $admin = $this->companyAdmin();
        $team = Team::factory()->create(['id_company' => $admin->id_company]);

        $this->actingAs($admin)->post(route('users.store'), $this->payload(['teams' => [$team->id]]))
            ->assertSessionHasNoErrors();

        $user = User::where('email', 'ana@example.com')->sole();
        $this->assertSame($admin->id_company, $user->id_company);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame([$team->id], $user->teams()->pluck('teams.id')->all());
    }

    public function test_team_from_another_company_is_rejected(): void
    {
        $admin = $this->companyAdmin();
        $team = Team::factory()->create();

        $this->actingAs($admin)->post(route('users.store'), $this->payload(['teams' => [$team->id]]))
            ->assertSessionHasErrors('teams.0');
    }

    public function test_company_admin_cannot_assign_platform_role(): void
    {
        $admin = $this->companyAdmin();
        $platformRole = Role::findByName(Config::string('arena.super_admin_role'), 'web');

        $this->actingAs($admin)->post(route('users.store'), $this->payload(['roles' => [$platformRole->id]]))
            ->assertSessionHasErrors('roles.0');
    }

    public function test_company_admin_cannot_edit_platform_user(): void
    {
        $platform = $this->platformAdmin();
        $admin = $this->companyAdmin($platform->company);

        $this->actingAs($admin)->put(route('users.update', $platform), $this->payload())->assertForbidden();
    }

    public function test_user_cannot_delete_themselves(): void
    {
        $admin = $this->companyAdmin();

        $this->actingAs($admin)->delete(route('users.destroy', $admin))->assertForbidden();
    }

    public function test_cannot_remove_super_admin_role_from_last_one(): void
    {
        $platform = $this->platformAdmin();

        $this->actingAs($platform)->put(route('users.update', $platform), $this->payload([
            'email' => $platform->email,
            'password' => '',
            'password_confirmation' => '',
            'roles' => [],
        ]))->assertSessionHasErrors('roles');
    }

    public function test_user_of_another_company_cannot_be_edited(): void
    {
        $admin = $this->companyAdmin();
        $outsider = User::factory()->create();

        $this->actingAs($admin)->put(route('users.update', $outsider), $this->payload())->assertForbidden();
    }
}
