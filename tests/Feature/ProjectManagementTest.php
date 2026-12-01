<?php

namespace Tests\Feature;

use App\Enums\AreaType;
use App\Models\Project;
use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    /**
     * Usuario con permisos de proyectos pero sin projects.view-all: solo ve por sus teams.
     */
    private function member(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $role = Role::findOrCreate('miembro', 'web');
        $role->syncPermissions(['projects.view', 'projects.update', 'status.create', 'status.delete', 'groups.update']);

        return User::factory()->create()->assignRole($role);
    }

    private function projectFor(User $user, bool $withTeam = true): Project
    {
        $project = Project::factory()->create(['id_company' => $user->id_company]);

        if ($withTeam) {
            $team = Team::factory()->create(['id_company' => $user->id_company]);
            $team->syncPivot($team->users(), [$user->id]);
            $project->syncPivot($project->teams(), [$team->id]);
        }

        return $project;
    }

    public function test_creating_a_project_adds_default_statuses_and_backlog(): void
    {
        $admin = $this->companyAdmin();

        $this->actingAs($admin)->post(route('projects.store'), ['name' => 'Arena'])->assertSessionHasNoErrors();

        $project = Project::sole();
        $this->assertSame(array_column(Config::array('arena.default_statuses'), 'name'), $project->statuses()->pluck('name')->all());
        $this->assertSame(Config::string('arena.default_backlog.group'), $project->groups()->sole()->name);
    }

    public function test_project_page_shows_statuses_and_areas(): void
    {
        $admin = $this->companyAdmin();
        $this->actingAs($admin)->post(route('projects.store'), ['name' => 'Arena']);

        $this->actingAs($admin)->get(route('projects.show', Project::sole()))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('projects/Show')
                ->has('statuses', count(Config::array('arena.default_statuses')))
                ->has('areas.0.groups', 1)->where('project.name', 'Arena'));
    }

    public function test_member_only_sees_projects_of_their_teams(): void
    {
        $member = $this->member();
        $mine = $this->projectFor($member);
        $notMine = $this->projectFor($member, withTeam: false);

        $this->actingAs($member)->get(route('projects.index'))
            ->assertInertia(fn (Assert $page) => $page->has('projects.data', 1)->where('projects.data.0.id', $mine->id));

        $this->actingAs($member)->get(route('projects.show', $notMine))->assertForbidden();
    }

    public function test_view_all_permission_sees_every_project_of_the_company(): void
    {
        $admin = $this->companyAdmin();
        $this->projectFor($admin, withTeam: false);

        $this->actingAs($admin)->get(route('projects.index'))
            ->assertInertia(fn (Assert $page) => $page->has('projects.data', 1));
    }

    public function test_team_from_another_company_is_rejected(): void
    {
        $admin = $this->companyAdmin();

        $this->actingAs($admin)->post(route('projects.store'), ['name' => 'X', 'teams' => [Team::factory()->create()->id]])
            ->assertSessionHasErrors('teams.0');
    }

    public function test_only_one_sprint_area_per_project(): void
    {
        $admin = $this->companyAdmin();
        $project = $this->projectFor($admin);
        $payload = ['name' => 'Sprints', 'type' => AreaType::Sprint->value, 'sprint_days' => 14];

        $this->actingAs($admin)->post(route('projects.areas.store', $project), $payload)->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('projects.areas.store', $project), $payload)->assertSessionHasErrors('type');
    }

    public function test_status_with_tasks_cannot_be_deleted(): void
    {
        $member = $this->member();
        $project = $this->projectFor($member);
        $status = $project->statuses()->create(['name' => 'Hecho', 'position' => 0]);
        $project->statuses()->create(['name' => 'Otro', 'position' => 1]);
        $project->tasks()->create(['name' => 'Tarea', 'id_status' => $status->id]);

        $this->actingAs($member)->delete(route('projects.statuses.destroy', [$project, $status]))->assertSessionHasErrors('status');
        $this->assertNotSoftDeleted($status);
    }

    public function test_group_dependency_cycle_is_rejected(): void
    {
        $member = $this->member();
        $project = $this->projectFor($member);
        $area = $project->areas()->create(['name' => 'General', 'type' => AreaType::General]);
        $backlog = $area->groups()->create(['name' => 'Backlog']);
        $bugs = $area->groups()->create(['name' => 'Bugs']);
        $bugs->syncPivot($bugs->outGroups(), [$backlog->id]);

        $this->actingAs($member)->put(route('projects.groups.update', [$project, $backlog]), [
            'name' => 'Backlog',
            'out_groups' => [$bugs->id],
        ])->assertSessionHasErrors('out_groups');
    }

    public function test_child_of_another_project_is_not_found(): void
    {
        $member = $this->member();
        $project = $this->projectFor($member);
        $other = Project::factory()->create(['id_company' => $member->id_company]);
        $foreign = $other->statuses()->create(['name' => 'Ajeno', 'position' => 0]);

        $this->actingAs($member)->delete(route('projects.statuses.destroy', [$project, $foreign]))->assertNotFound();
    }
}
