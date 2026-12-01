<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class TeamManagementTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    public function test_user_without_permission_gets_403(): void
    {
        $this->actingAs(User::factory()->create())->get(route('teams.index'))->assertForbidden();
    }

    public function test_admin_only_lists_teams_of_their_company(): void
    {
        $admin = $this->companyAdmin();
        Team::factory()->create(['id_company' => $admin->id_company]);
        Team::factory()->create();

        $this->actingAs($admin)->get(route('teams.index'))
            ->assertInertia(fn (Assert $page) => $page->component('teams/Index')->has('teams.data', 1));
    }

    public function test_creates_team_with_members_of_same_company(): void
    {
        $admin = $this->companyAdmin();
        $member = User::factory()->create(['id_company' => $admin->id_company]);

        $this->actingAs($admin)->post(route('teams.store'), ['name' => 'Backend', 'users' => [$member->id]])
            ->assertSessionHasNoErrors();

        $team = Team::sole();
        $this->assertSame($admin->id_company, $team->id_company);
        $this->assertSame([$member->id], $team->users()->pluck('users.id')->all());
    }

    public function test_member_from_another_company_is_rejected(): void
    {
        $admin = $this->companyAdmin();
        $outsider = User::factory()->create();

        $this->actingAs($admin)->post(route('teams.store'), ['name' => 'Backend', 'users' => [$outsider->id]])
            ->assertSessionHasErrors('users.0');
    }

    public function test_company_admin_cannot_choose_another_company(): void
    {
        $admin = $this->companyAdmin();
        $other = Team::factory()->create();

        $this->actingAs($admin)->post(route('teams.store'), ['name' => 'X', 'id_company' => $other->id_company])
            ->assertSessionHasErrors('id_company');
    }

    public function test_team_of_another_company_is_not_found(): void
    {
        $admin = $this->companyAdmin();
        $team = Team::factory()->create();

        $this->actingAs($admin)->put(route('teams.update', $team), ['name' => 'X'])->assertNotFound();
    }
}
