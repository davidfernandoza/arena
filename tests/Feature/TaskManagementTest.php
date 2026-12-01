<?php

namespace Tests\Feature;

use App\Actions\Projects\CreateProject;
use App\Models\Group;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class TaskManagementTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    private Project $project;

    private Group $backlog;

    /**
     * Usuario con permisos de tareas pero sin tasks.view-all ni projects.view-all.
     */
    private function member(?int $companyId = null): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $role = Role::findOrCreate('miembro', 'web');
        $role->syncPermissions(['projects.view', 'tasks.view', 'tasks.create', 'tasks.update']);

        return User::factory()->create($companyId ? ['id_company' => $companyId] : [])->assignRole($role);
    }

    private function setUpProject(User $owner): void
    {
        $this->project = app(CreateProject::class)->handle($owner->id_company, 'Arena', []);
        $this->backlog = $this->project->groups()->sole();
    }

    private function joinProjectTeam(User $user): Team
    {
        $team = Team::factory()->create(['id_company' => $user->id_company]);
        $team->syncPivot($team->users(), [$user->id]);
        $this->project->syncPivot($this->project->teams(), [$team->id]);

        return $team;
    }

    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Diseñar login',
            'id_status' => $this->project->statuses()->first()->id,
            'priority' => 'alta',
            'groups' => [$this->backlog->id],
            ...$overrides,
        ];
    }

    public function test_creator_is_linked_and_task_is_copied_to_out_groups(): void
    {
        $member = $this->member();
        $this->setUpProject($member);
        $this->joinProjectTeam($member);
        $sprint = $this->backlog->area->groups()->create(['name' => 'Sprint 1']);
        $sprint->syncPivot($sprint->outGroups(), [$this->backlog->id]);

        $this->actingAs($member)->post(route('projects.tasks.store', $this->project), $this->payload(['groups' => [$sprint->id]]))
            ->assertSessionHasNoErrors();

        $task = Task::sole();
        $this->assertTrue((bool) $task->users()->sole()->pivot->is_creator);
        $this->assertEqualsCanonicalizing([$sprint->id, $this->backlog->id], $task->groups()->pluck('groups.id')->all());
    }

    public function test_removing_from_in_group_keeps_out_group_and_restores_without_duplicates(): void
    {
        $member = $this->member();
        $this->setUpProject($member);
        $this->joinProjectTeam($member);
        $sprint = $this->backlog->area->groups()->create(['name' => 'Sprint 1']);
        $sprint->syncPivot($sprint->outGroups(), [$this->backlog->id]);
        $this->actingAs($member)->post(route('projects.tasks.store', $this->project), $this->payload(['groups' => [$sprint->id]]));
        $task = Task::sole();

        $this->actingAs($member)->put(route('projects.tasks.update', [$this->project, $task]), $this->payload(['groups' => [$this->backlog->id]]));
        $this->assertSame([$this->backlog->id], $task->groups()->pluck('groups.id')->all());

        $this->actingAs($member)->put(route('projects.tasks.update', [$this->project, $task]), $this->payload(['groups' => [$sprint->id, $this->backlog->id]]));
        $this->assertSame(2, DB::table('group_has_task')->where('id_task', $task->id)->count());
    }

    public function test_visibility_rules(): void
    {
        $owner = $this->member();
        $this->setUpProject($owner);
        $task = Task::factory()->create(['id_project' => $this->project->id, 'id_status' => $this->project->statuses()->first()->id]);

        $outsider = $this->member($owner->id_company);
        $linked = $this->member($owner->id_company);
        $task->syncLinkedUsers([], [$linked->id]);
        $viaTaskTeam = $this->member($owner->id_company);
        $team = Team::factory()->create(['id_company' => $owner->id_company]);
        $team->syncPivot($team->users(), [$viaTaskTeam->id]);
        $task->syncPivot($task->teams(), [$team->id]);
        $viaProjectTeam = $this->member($owner->id_company);
        $this->joinProjectTeam($viaProjectTeam);
        $admin = $this->companyAdmin($owner->company);
        $otherCompany = $this->companyAdmin();

        $this->assertFalse($task->isVisibleTo($outsider));
        $this->assertTrue($task->isVisibleTo($linked));
        $this->assertTrue($task->isVisibleTo($viaTaskTeam));
        $this->assertTrue($task->isVisibleTo($viaProjectTeam));
        $this->assertTrue($task->isVisibleTo($admin));

        $this->actingAs($otherCompany);
        $this->assertFalse($task->isVisibleTo($otherCompany));
    }

    public function test_linked_user_sees_only_their_task_in_project_page(): void
    {
        $owner = $this->member();
        $this->setUpProject($owner);
        $statusId = $this->project->statuses()->first()->id;
        $mine = Task::factory()->create(['id_project' => $this->project->id, 'id_status' => $statusId]);
        Task::factory()->create(['id_project' => $this->project->id, 'id_status' => $statusId]);
        $linked = $this->member($owner->id_company);
        $mine->syncLinkedUsers([$linked->id], []);

        $this->actingAs($linked)->get(route('projects.tasks.index', $this->project))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('tasks/Index')->has('tasks', 1)->where('tasks.0.id', $mine->id));
    }

    public function test_links_from_another_company_or_project_are_rejected(): void
    {
        $member = $this->member();
        $this->setUpProject($member);
        $this->joinProjectTeam($member);
        $foreignTeam = Team::factory()->create();
        $foreignStatus = Project::factory()->create(['id_company' => $member->id_company])->statuses()->create(['name' => 'X', 'position' => 0]);

        $this->actingAs($member)->post(route('projects.tasks.store', $this->project), $this->payload([
            'teams' => [$foreignTeam->id],
            'id_status' => $foreignStatus->id,
        ]))->assertSessionHasErrors(['teams.0', 'id_status']);
    }

    public function test_dependency_cycle_is_rejected(): void
    {
        $member = $this->member();
        $this->setUpProject($member);
        $this->joinProjectTeam($member);
        $statusId = $this->project->statuses()->first()->id;
        [$a, $b] = Task::factory()->count(2)->create(['id_project' => $this->project->id, 'id_status' => $statusId]);
        $b->syncPivot($b->dependencies(), [$a->id]);

        $this->actingAs($member)->put(route('projects.tasks.update', [$this->project, $a]), $this->payload(['dependencies' => [$b->id]]))
            ->assertSessionHasErrors('dependencies');
    }

    public function test_board_moves_to_another_column_at_the_end(): void
    {
        $member = $this->member();
        $this->setUpProject($member);
        $this->joinProjectTeam($member);
        [$todo, $done] = $this->project->statuses()->take(2)->get()->all();
        $existing = Task::factory()->create(['id_project' => $this->project->id, 'id_status' => $done->id, 'position' => 0]);
        $task = Task::factory()->create(['id_project' => $this->project->id, 'id_status' => $todo->id]);

        $this->actingAs($member)->patch(route('projects.tasks.move', [$this->project, $task]), ['id_status' => $done->id])
            ->assertSessionHasNoErrors();

        $this->assertSame(
            [$existing->id, $task->id],
            Task::where('id_status', $done->id)->orderBy('position')->pluck('id')->all(),
        );
    }

    public function test_board_reorders_inside_the_same_column(): void
    {
        $member = $this->member();
        $this->setUpProject($member);
        $this->joinProjectTeam($member);
        $statusId = $this->project->statuses()->first()->id;
        [$a, $b, $c] = collect([0, 1, 2])->map(fn (int $position) => Task::factory()->create([
            'id_project' => $this->project->id,
            'id_status' => $statusId,
            'position' => $position,
        ]))->all();

        $this->actingAs($member)->patch(route('projects.tasks.move', [$this->project, $c]), ['id_status' => $statusId, 'before_id' => $a->id])
            ->assertSessionHasNoErrors();

        $this->assertSame([$c->id, $a->id, $b->id], Task::where('id_status', $statusId)->orderBy('position')->pluck('id')->all());
    }

    public function test_tasks_older_than_the_limit_go_to_the_old_list(): void
    {
        config(['arena.tasks_view_limit' => 2]);
        $member = $this->member();
        $this->setUpProject($member);
        $this->joinProjectTeam($member);
        $statusId = $this->project->statuses()->first()->id;
        [$oldest, $middle, $newest] = Task::factory()->count(3)->create(['id_project' => $this->project->id, 'id_status' => $statusId])->all();

        $this->actingAs($member)->get(route('projects.tasks.index', $this->project))
            ->assertInertia(fn (Assert $page) => $page->has('tasks', 2)->where('oldCount', 1)->where('oldTasks', null));

        $this->actingAs($member)->get(route('projects.tasks.index', [$this->project, 'view' => 'old']))
            ->assertInertia(fn (Assert $page) => $page->has('tasks', 0)->has('oldTasks.data', 1)->where('oldTasks.data.0.id', $oldest->id));
    }
}
