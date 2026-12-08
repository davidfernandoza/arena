<?php

namespace Tests\Feature;

use App\Models\Project;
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

    public function test_team_never_ends_with_two_leaders(): void
    {
        $admin = $this->companyAdmin();
        [$ana, $luis] = User::factory()->count(2)->create(['id_company' => $admin->id_company])->all();

        $this->actingAs($admin)->post(route('teams.store'), ['name' => 'Backend', 'users' => [$ana->id, $luis->id], 'id_leader' => $ana->id])
            ->assertSessionHasNoErrors();
        $team = Team::sole();
        $this->assertSame([$ana->id], $team->leaders()->pluck('users.id')->all());

        $this->actingAs($admin)->put(route('teams.update', $team), ['name' => 'Backend', 'users' => [$ana->id, $luis->id], 'id_leader' => $luis->id])
            ->assertSessionHasNoErrors();
        $this->assertSame([$luis->id], $team->leaders()->pluck('users.id')->all());

        // Ana sale y vuelve al team: no regresa siendo líder.
        $this->actingAs($admin)->put(route('teams.update', $team), ['name' => 'Backend', 'users' => [$luis->id], 'id_leader' => $luis->id]);
        $this->actingAs($admin)->put(route('teams.update', $team), ['name' => 'Backend', 'users' => [$ana->id, $luis->id], 'id_leader' => $luis->id]);
        $this->assertSame([$luis->id], $team->leaders()->pluck('users.id')->all());

        $this->actingAs($admin)->put(route('teams.update', $team), ['name' => 'Backend', 'users' => [$ana->id, $luis->id], 'id_leader' => null]);
        $this->assertSame([], $team->leaders()->pluck('users.id')->all());
    }

    public function test_leader_must_be_a_member(): void
    {
        $admin = $this->companyAdmin();
        [$ana, $luis] = User::factory()->count(2)->create(['id_company' => $admin->id_company])->all();

        $this->actingAs($admin)->post(route('teams.store'), ['name' => 'Backend', 'users' => [$ana->id], 'id_leader' => $luis->id])
            ->assertSessionHasErrors('id_leader');
    }

    public function test_project_settings_show_leaders_of_its_teams(): void
    {
        $admin = $this->companyAdmin();
        $ana = User::factory()->create(['id_company' => $admin->id_company]);
        $team = Team::factory()->create(['id_company' => $admin->id_company, 'name' => 'Backend']);
        $team->syncPivot($team->users(), [$ana->id]);
        $team->setLeader($ana->id);
        $project = Project::factory()->create(['id_company' => $admin->id_company]);
        $project->syncPivot($project->teams(), [$team->id]);

        $this->actingAs($admin)->get(route('projects.show', $project))
            ->assertInertia(fn (Assert $page) => $page->where('project.teams.0.leader', $ana->full_name));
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

    public function test_default_team_can_be_renamed_but_not_deleted(): void
    {
        $admin = $this->companyAdmin();
        $team = Team::factory()->create(['id_company' => $admin->id_company, 'name' => 'Administrativo']);
        $team->forceFill(['is_default' => true])->save();

        $this->actingAs($admin)->put(route('teams.update', $team), ['name' => 'Gerencia'])->assertSessionHasNoErrors();
        $this->assertSame('Gerencia', $team->fresh()->name);

        $this->actingAs($admin)->delete(route('teams.destroy', $team))->assertForbidden();
        $this->assertNotSoftDeleted($team);
    }
}
