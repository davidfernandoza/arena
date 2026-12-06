<?php

namespace Tests\Feature;

use App\Enums\AreaType;
use App\Models\Form;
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

    public function test_new_project_can_copy_the_configuration_of_another(): void
    {
        $admin = $this->companyAdmin();
        $source = $this->projectFor($admin);
        $source->statuses()->create(['name' => 'Por hacer', 'color' => '#111111', 'position' => 0]);
        $source->statuses()->create(['name' => 'Listo', 'color' => '#222222', 'position' => 1, 'is_closed' => true]);
        $general = $source->areas()->create(['name' => 'General', 'type' => AreaType::General]);
        $backlog = $general->groups()->create(['name' => 'Backlog']);
        $bugs = $general->groups()->create(['name' => 'Bugs']);
        $bugs->syncPivot($bugs->outGroups(), [$backlog->id]);
        $sprints = $source->areas()->create(['name' => 'Sprints', 'type' => AreaType::Sprint, 'sprint_days' => 7]);
        $sprints->groups()->create(['name' => 'Sprint 1', 'sprint_number' => 1]);
        $sprints->groups()->create(['name' => 'Sprint 2', 'sprint_number' => 2]);
        $source->tasks()->create(['name' => 'No se copia', 'id_status' => $source->statuses()->first()->id]);

        $this->actingAs($admin)->post(route('projects.store'), ['name' => 'Copia', 'copy_from' => $source->id])
            ->assertSessionHasNoErrors();

        $copy = Project::query()->where('name', 'Copia')->sole();
        $this->assertSame(
            [['Por hacer', '#111111', false], ['Listo', '#222222', true]],
            $copy->statuses()->orderBy('position')->get()->map(fn ($status) => [$status->name, $status->color, $status->is_closed])->all(),
        );
        $this->assertSame(0, $copy->tasks()->count());
        $this->assertEqualsCanonicalizing($source->teams()->pluck('teams.id')->all(), $copy->teams()->pluck('teams.id')->all());

        $copiedSprints = $copy->areas()->where('type', AreaType::Sprint)->sole();
        $this->assertSame(7, $copiedSprints->sprint_days);
        $this->assertSame(['Sprint 1'], $copiedSprints->groups()->pluck('name')->all());

        $copiedGeneral = $copy->areas()->where('type', AreaType::General)->sole();
        $copiedBugs = $copiedGeneral->groups()->where('name', 'Bugs')->sole();
        $copiedBacklog = $copiedGeneral->groups()->where('name', 'Backlog')->sole();
        $this->assertSame([$copiedBacklog->id], $copiedBugs->outGroups()->pluck('groups.id')->all());
    }

    public function test_cannot_copy_configuration_from_a_project_of_another_company(): void
    {
        $admin = $this->companyAdmin();
        $foreign = Project::factory()->create();

        $this->actingAs($admin)->post(route('projects.store'), ['name' => 'Copia', 'copy_from' => $foreign->id])
            ->assertSessionHasErrors('copy_from');
        $this->assertDatabaseMissing('projects', ['name' => 'Copia']);
    }

    public function test_project_forms_tab_lists_only_its_forms(): void
    {
        $admin = $this->companyAdmin();
        $project = $this->projectFor($admin);
        $other = $this->projectFor($admin);
        $mine = $project->areas()->create(['name' => 'General', 'type' => AreaType::General])->groups()->create(['name' => 'Entrada']);
        $theirs = $other->areas()->create(['name' => 'General', 'type' => AreaType::General])->groups()->create(['name' => 'Entrada']);
        $status = $project->statuses()->create(['name' => 'Nuevo', 'position' => 0]);
        $otherStatus = $other->statuses()->create(['name' => 'Nuevo', 'position' => 0]);
        Form::create(['id_company' => $admin->id_company, 'id_group' => $mine->id, 'id_status' => $status->id, 'type' => 'public', 'name' => 'Mío', 'task_name_base' => 'A']);
        Form::create(['id_company' => $admin->id_company, 'id_group' => $theirs->id, 'id_status' => $otherStatus->id, 'type' => 'public', 'name' => 'Ajeno', 'task_name_base' => 'B']);

        $this->actingAs($admin)->get(route('projects.forms.index', $project))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('projects/Forms')
                ->has('forms.data', 1)->where('forms.data.0.name', 'Mío')
                ->has('groupOptions', 1)->has('statusOptions', 1));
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
