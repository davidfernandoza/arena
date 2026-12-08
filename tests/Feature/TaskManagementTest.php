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

    public function test_quick_create_with_only_title_in_a_status(): void
    {
        $member = $this->member();
        $this->setUpProject($member);
        $this->joinProjectTeam($member);
        $status = $this->project->statuses()->orderByDesc('position')->first();

        // Lo que envía QuickTaskInput: título, estado de la sección, prioridad normal y grupo actual.
        $this->actingAs($member)->post(route('projects.tasks.store', $this->project), [
            'name' => 'Llamar al cliente',
            'id_status' => $status->id,
            'priority' => 'normal',
            'groups' => [$this->backlog->id],
        ])->assertSessionHasNoErrors();

        $task = Task::sole();
        $this->assertSame($status->id, $task->id_status);
        $this->assertSame([$this->backlog->id], $task->groups()->pluck('groups.id')->all());
    }

    public function test_subtask_is_created_under_a_task_and_deleted_with_it(): void
    {
        $member = $this->member();
        $member->givePermissionTo('tasks.delete');
        $this->setUpProject($member);
        $this->joinProjectTeam($member);
        $this->actingAs($member)->post(route('projects.tasks.store', $this->project), $this->payload());
        $parent = Task::sole();

        $this->actingAs($member)->post(route('projects.tasks.store', $this->project), $this->payload([
            'name' => 'Subtarea', 'id_parent' => $parent->id, 'priority' => 'normal',
        ]))->assertSessionHasNoErrors();
        $subtask = Task::query()->where('id_parent', $parent->id)->sole();

        // Hasta 3 niveles de subtareas: subtarea > sub-subtarea > nivel 3; el nivel 4 no.
        $level = $subtask;
        foreach ([2, 3] as $depth) {
            $this->actingAs($member)->post(route('projects.tasks.store', $this->project), $this->payload(['name' => "Nivel {$depth}", 'id_parent' => $level->id]))
                ->assertSessionHasNoErrors();
            $level = Task::query()->where('id_parent', $level->id)->sole();
            $this->assertSame($depth, $level->depth());
        }
        $this->actingAs($member)->post(route('projects.tasks.store', $this->project), $this->payload(['id_parent' => $level->id]))
            ->assertSessionHasErrors('id_parent');
        $levelTwo = Task::query()->where('id_parent', $subtask->id)->sole();

        // El padre no se cambia al editar.
        $this->actingAs($member)->put(route('projects.tasks.update', [$this->project, $subtask]), ['id_parent' => $subtask->id, 'inline' => 1])
            ->assertSessionHasErrors('id_parent');

        $this->actingAs($member)->get(route('projects.tasks.index', $this->project))
            ->assertInertia(fn (Assert $page) => $page->where('tasks', fn ($tasks) => collect($tasks)->contains(fn ($task) => $task['id'] === $subtask->id && $task['id_parent'] === $parent->id)));

        // Detalle de la subtarea: su padre y solo SUS subtareas directas.
        $this->actingAs($member)->get(route('projects.tasks.index', [$this->project, 'task' => $subtask->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('taskFamily.parent.id', $parent->id)
                ->has('taskFamily.subtasks', 1)
                ->where('taskFamily.subtasks.0.id', $levelTwo->id)
                ->where('taskFamily.subtasks.0.subtasks_count', 1));

        // Detalle de la principal: sin "parent", solo su subtarea directa.
        $this->actingAs($member)->get(route('projects.tasks.index', [$this->project, 'task' => $parent->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('taskFamily.parent', null)
                ->has('taskFamily.subtasks', 1)
                ->where('taskFamily.subtasks.0.id', $subtask->id));

        // Borrar la principal borra todos los niveles.
        $this->actingAs($member)->delete(route('projects.tasks.destroy', [$this->project, $parent]));
        $this->assertSoftDeleted($parent);
        $this->assertSoftDeleted($subtask);
        $this->assertSoftDeleted($levelTwo);
        $this->assertSoftDeleted($level);
    }

    public function test_subtask_parent_must_be_in_the_same_project(): void
    {
        $member = $this->member();
        $this->setUpProject($member);
        $this->joinProjectTeam($member);
        $other = Project::factory()->create(['id_company' => $member->id_company]);
        $foreign = Task::factory()->create(['id_project' => $other->id, 'id_status' => $other->statuses()->create(['name' => 'X', 'position' => 0])->id]);

        $this->actingAs($member)->post(route('projects.tasks.store', $this->project), $this->payload(['id_parent' => $foreign->id]))
            ->assertSessionHasErrors('id_parent');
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

    public function test_inline_edit_of_one_field_keeps_the_rest(): void
    {
        $member = $this->member();
        $this->setUpProject($member);
        $this->joinProjectTeam($member);
        $mate = User::factory()->create(['id_company' => $member->id_company]);
        $this->project->teams()->first()->users()->attach($mate->id);

        $this->actingAs($member)->post(route('projects.tasks.store', $this->project), $this->payload([
            'description' => '<p>Texto</p>',
            'id_responsible' => $member->id,
            'watchers' => [$mate->id],
            'end_date' => '2026-12-20',
        ]))->assertSessionHasNoErrors();
        $task = Task::sole();

        $this->actingAs($member)->put(route('projects.tasks.update', [$this->project, $task]), ['priority' => 'baja', 'inline' => 1])
            ->assertSessionHasNoErrors();

        $task->refresh();
        $this->assertSame('baja', $task->priority->value);
        $this->assertSame('Diseñar login', $task->name);
        $this->assertSame('<p>Texto</p>', $task->description);
        $this->assertSame('2026-12-20', $task->end_date?->toDateString());
        $this->assertSame([$this->backlog->id], $task->groups()->pluck('groups.id')->all());
        $this->assertSame([$member->id], $task->users()->wherePivot('is_responsible', true)->pluck('users.id')->all());
        $this->assertContains($mate->id, $task->users()->pluck('users.id')->all());

        // Cambiar solo la fecha de inicio a una posterior a la entrega guardada falla.
        $this->actingAs($member)->put(route('projects.tasks.update', [$this->project, $task]), ['start_date' => '2026-12-25'])
            ->assertSessionHasErrors('start_date');
    }

    public function test_only_one_responsible_and_people_must_be_in_project_teams(): void
    {
        $member = $this->member();
        $this->setUpProject($member);
        $this->joinProjectTeam($member);
        $mate = User::factory()->create(['id_company' => $member->id_company]);
        $this->project->teams()->first()->users()->attach($mate->id);
        $outsider = User::factory()->create(['id_company' => $member->id_company]);

        $this->actingAs($member)->post(route('projects.tasks.store', $this->project), $this->payload(['id_responsible' => $outsider->id]))
            ->assertSessionHasErrors('id_responsible');
        $this->actingAs($member)->post(route('projects.tasks.store', $this->project), $this->payload(['watchers' => [$outsider->id]]))
            ->assertSessionHasErrors('watchers.0');
        $this->actingAs($member)->post(route('projects.tasks.store', $this->project), $this->payload(['id_responsible' => [$member->id, $mate->id]]))
            ->assertSessionHasErrors('id_responsible');

        $this->actingAs($member)->post(route('projects.tasks.store', $this->project), $this->payload(['id_responsible' => $member->id]))
            ->assertSessionHasNoErrors();
        $task = Task::sole();

        // Cambiar el responsable deja uno solo; el anterior sigue vinculado si estaba como creador.
        $this->actingAs($member)->put(route('projects.tasks.update', [$this->project, $task]), ['id_responsible' => $mate->id])
            ->assertSessionHasNoErrors();
        $this->assertSame([$mate->id], $task->users()->wherePivot('is_responsible', true)->pluck('users.id')->all());
    }

    public function test_description_html_is_sanitized(): void
    {
        $member = $this->member();
        $this->setUpProject($member);
        $this->joinProjectTeam($member);

        $this->actingAs($member)->post(route('projects.tasks.store', $this->project), $this->payload([
            'description' => '<p onclick="x()" style="color:red">Hola<script>alert(1)</script></p>'
                .'<a href="javascript:alert(1)">a</a><img src="/files/1"><img src="https://evil.test/x.png">',
        ]))->assertSessionHasNoErrors();

        $html = (string) Task::sole()->description;
        $this->assertStringContainsString('<p>Hola</p>', $html);
        $this->assertStringNotContainsString('script', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('style', $html);
        $this->assertStringNotContainsString('javascript', $html);
        $this->assertStringNotContainsString('<img', $html, 'Al crear no hay archivos de la tarea: ninguna imagen pasa.');
    }

    public function test_column_preferences_are_saved_and_validated(): void
    {
        $member = $this->member();

        $this->actingAs($member)->patch(route('preferences.update'), ['key' => 'tasks.columns', 'value' => ['name', 'priority', 'status']])
            ->assertSessionHasNoErrors();
        $this->actingAs($member)->patch(route('preferences.update'), ['key' => 'tasks.collapsed_statuses', 'value' => [3, 4]])
            ->assertSessionHasNoErrors();
        $this->actingAs($member)->patch(route('preferences.update'), ['key' => 'tasks.columns', 'value' => ['password']])
            ->assertSessionHasErrors('value.0');
        $this->actingAs($member)->patch(route('preferences.update'), ['key' => 'otra', 'value' => []])
            ->assertSessionHasErrors('key');

        $this->assertSame(['tasks.columns' => ['name', 'priority', 'status'], 'tasks.collapsed_statuses' => [3, 4]], $member->fresh()->preferences);
    }
}
