<?php

namespace Tests\Feature;

use App\Actions\Projects\CreateProject;
use App\Enums\AreaType;
use App\Models\Area;
use App\Models\Group;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class SprintTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    private Project $project;

    private Group $backlog;

    private function sprintArea(int $days = 14): Area
    {
        $admin = $this->companyAdmin();
        $this->project = app(CreateProject::class)->handle($admin->id_company, 'Arena', []);
        $this->backlog = $this->project->groups()->sole();

        $this->actingAs($admin)->post(route('projects.areas.store', $this->project), [
            'name' => 'Sprints',
            'type' => AreaType::Sprint->value,
            'sprint_days' => $days,
        ])->assertSessionHasNoErrors();

        return Area::where('type', AreaType::Sprint)->sole();
    }

    private function sprints(Area $area): array
    {
        return $area->groups()->reorder()->orderBy('sprint_number')->pluck('name')->all();
    }

    public function test_sprint_area_can_start_its_first_sprint_on_a_chosen_day(): void
    {
        Date::setTestNow('2026-12-01 09:00:00');
        $admin = $this->companyAdmin();
        $this->project = app(CreateProject::class)->handle($admin->id_company, 'Arena', []);

        $this->actingAs($admin)->post(route('projects.areas.store', $this->project), [
            'name' => 'Sprints', 'type' => AreaType::Sprint->value, 'sprint_days' => 7, 'sprint_start' => '2026-12-10',
        ])->assertSessionHasNoErrors();

        $sprint = Area::where('type', AreaType::Sprint)->sole()->groups()->sole();
        $this->assertSame('2026-12-10', $sprint->start_date->toDateString());
        $this->assertSame('2026-12-17', $sprint->end_date->toDateString());
    }

    public function test_creating_a_sprint_area_starts_sprint_1(): void
    {
        Date::setTestNow('2026-12-01 09:00:00');

        $area = $this->sprintArea(14);
        $sprint = $area->groups()->sole();

        $this->assertSame('Sprint 1', $sprint->name);
        $this->assertSame('2026-12-15', $sprint->end_date->toDateString());
    }

    public function test_command_closes_only_due_sprints_and_is_idempotent(): void
    {
        Date::setTestNow('2026-12-01 09:00:00');
        $area = $this->sprintArea(7);

        $this->artisan('arena:rollover-sprints')->assertSuccessful();
        $this->assertSame(['Sprint 1'], $this->sprints($area), 'Con fecha futura no se crea N+1.');

        Date::setTestNow('2026-12-08 10:00:00');
        $this->artisan('arena:rollover-sprints')->assertSuccessful();
        $this->artisan('arena:rollover-sprints')->assertSuccessful();

        $this->assertSame(['Sprint 1', 'Sprint 2'], $this->sprints($area));
        $next = $area->groups()->where('sprint_number', 2)->sole();
        $this->assertSame('2026-12-08', $next->start_date->toDateString());
        $this->assertSame('2026-12-15', $next->end_date->toDateString());
    }

    public function test_closing_a_sprint_does_not_move_tasks_but_the_button_does(): void
    {
        Date::setTestNow('2026-12-01 09:00:00');
        $area = $this->sprintArea(7);
        $sprint1 = $area->groups()->sole();
        $sprint1->syncPivot($sprint1->outGroups(), [$this->backlog->id]);
        [$open, $closed] = [$this->project->statuses()->where('is_closed', false)->first(), $this->project->statuses()->where('is_closed', true)->first()];
        $openTask = Task::factory()->create(['id_project' => $this->project->id, 'id_status' => $open->id]);
        $doneTask = Task::factory()->create(['id_project' => $this->project->id, 'id_status' => $closed->id]);
        foreach ([$openTask, $doneTask] as $task) {
            $task->attachWithoutDuplicating($task->groups(), [$sprint1->id, $this->backlog->id]);
        }

        Date::setTestNow('2026-12-08 10:00:00');
        $this->artisan('arena:rollover-sprints')->assertSuccessful();

        $sprint2 = $area->groups()->where('sprint_number', 2)->sole();
        $this->assertSame([$this->backlog->id], $sprint2->outGroups()->pluck('groups.id')->all(), 'Hereda dependencias.');
        // El cron cierra y abre, pero no mueve tareas.
        $this->assertEqualsCanonicalizing([$sprint1->id, $this->backlog->id], $openTask->groups()->pluck('groups.id')->all());

        // Bombita: el sprint cerrado tiene 1 tarea sin cerrar.
        $this->get(route('projects.tasks.index', $this->project))->assertInertia(fn ($page) => $page
            ->where('areas.1.groups.1.open_tasks_count', 1));

        // "Pasar al siguiente sprint": solo la abierta pasa al actual; la cerrada se queda.
        $this->post(route('projects.areas.sprints.move-open-tasks', [$this->project, $area, $sprint1]))->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing([$sprint2->id, $this->backlog->id], $openTask->groups()->pluck('groups.id')->all());
        $this->assertEqualsCanonicalizing([$sprint1->id, $this->backlog->id], $doneTask->groups()->pluck('groups.id')->all());

        // En el sprint actual el botón no hace nada.
        $this->post(route('projects.areas.sprints.move-open-tasks', [$this->project, $area, $sprint2]))->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing([$sprint2->id, $this->backlog->id], $openTask->groups()->pluck('groups.id')->all());
    }

    public function test_manual_close_twice_creates_only_one_new_sprint(): void
    {
        Date::setTestNow('2026-12-01 09:00:00');
        $area = $this->sprintArea(14);
        $sprint1 = $area->groups()->sole();
        $route = route('projects.areas.sprints.close', [$this->project, $area, $sprint1]);

        $this->post($route)->assertSessionHasNoErrors();
        $this->post($route)->assertSessionHasNoErrors();

        $this->assertSame(['Sprint 1', 'Sprint 2'], $this->sprints($area));
        $this->assertSame('2026-12-01', $sprint1->fresh()->end_date->toDateString(), 'Cerrar antes de tiempo deja el cierre en hoy.');
    }

    public function test_plus_button_starts_next_sprint_and_tasks_filter_by_sprint(): void
    {
        Date::setTestNow('2026-12-01 09:00:00');
        $area = $this->sprintArea(14);
        $sprint1 = $area->groups()->sole();
        $status = $this->project->statuses()->first();
        $inSprint = Task::factory()->create(['id_project' => $this->project->id, 'id_status' => $status->id]);
        $inSprint->attachWithoutDuplicating($inSprint->groups(), [$sprint1->id]);
        $outside = Task::factory()->create(['id_project' => $this->project->id, 'id_status' => $status->id]);
        $outside->attachWithoutDuplicating($outside->groups(), [$this->backlog->id]);

        // "+" de la lista de sprints: cierra el actual y empieza el siguiente.
        // Sin día de inicio, o antes del sprint actual: no.
        $this->post(route('projects.areas.sprints.store', [$this->project, $area]))->assertSessionHasErrors('start_date');
        $this->post(route('projects.areas.sprints.store', [$this->project, $area]), ['start_date' => '2026-11-30'])->assertSessionHasErrors('start_date');

        // Con día de inicio: el actual se cierra ese día y el nuevo dura sprint_days desde ahí.
        $this->post(route('projects.areas.sprints.store', [$this->project, $area]), ['start_date' => '2026-12-05'])->assertSessionHasNoErrors();
        $this->assertSame(['Sprint 1', 'Sprint 2'], $this->sprints($area));
        $this->assertSame('2026-12-05', $sprint1->fresh()->end_date->toDateString());
        $sprint2 = $area->groups()->where('sprint_number', 2)->sole();
        $this->assertSame('2026-12-05', $sprint2->start_date->toDateString());
        $this->assertSame('2026-12-19', $sprint2->end_date->toDateString());

        // Un área que no es de sprints no acepta el "+".
        $this->post(route('projects.areas.sprints.store', [$this->project, $this->backlog->area]), ['start_date' => '2026-12-05'])->assertSessionHasErrors('area');

        // Filtro de arriba por sprint.
        $this->get(route('projects.tasks.index', [$this->project, 'sprint' => $sprint1->id]))
            ->assertInertia(fn ($page) => $page->has('tasks', 1)->where('tasks.0.id', $inSprint->id));
    }

    public function test_sprint_area_default_copy_group_applies_to_every_new_sprint(): void
    {
        Date::setTestNow('2026-12-01 09:00:00');
        $admin = $this->companyAdmin();
        $this->project = app(CreateProject::class)->handle($admin->id_company, 'Arena', []);
        $this->backlog = $this->project->groups()->sole();

        $this->actingAs($admin)->post(route('projects.areas.store', $this->project), [
            'name' => 'Sprints', 'type' => AreaType::Sprint->value, 'sprint_days' => 14, 'id_copy_group' => $this->backlog->id,
        ])->assertSessionHasNoErrors();
        $area = Area::where('type', AreaType::Sprint)->sole();
        $this->assertSame($this->backlog->id, $area->id_copy_group);
        $sprint1 = $area->groups()->sole();
        $this->assertSame([$this->backlog->id], $sprint1->outGroups()->pluck('groups.id')->all(), 'Sprint 1 nace con la copia.');

        // Un sprint no vale como grupo de copia por defecto.
        $this->put(route('projects.areas.update', [$this->project, $area]), ['name' => 'Sprints', 'sprint_days' => 14, 'id_copy_group' => $sprint1->id])
            ->assertSessionHasErrors('id_copy_group');

        // Cierre automático: el nuevo también nace con la copia por defecto.
        Date::setTestNow('2026-12-16 09:00:00');
        $this->artisan('arena:rollover-sprints')->assertSuccessful();
        $this->assertSame([$this->backlog->id], $area->groups()->where('sprint_number', 2)->sole()->outGroups()->pluck('groups.id')->all());

        // "+": se puede cambiar al crear (vacío = sin copia); un sprint no vale.
        $url = route('projects.areas.sprints.store', [$this->project, $area]);
        $this->post($url, ['start_date' => '2026-12-17', 'out_groups' => [$sprint1->id]])->assertSessionHasErrors('out_groups.0');
        $this->post($url, ['start_date' => '2026-12-17'])->assertSessionHasNoErrors();
        $this->assertSame([], $area->groups()->where('sprint_number', 3)->sole()->outGroups()->pluck('groups.id')->all());
        $this->post($url, ['start_date' => '2026-12-18', 'out_groups' => [$this->backlog->id]])->assertSessionHasNoErrors();
        $this->assertSame([$this->backlog->id], $area->groups()->where('sprint_number', 4)->sole()->outGroups()->pluck('groups.id')->all());
    }

    public function test_task_end_date_cannot_pass_its_sprint_end(): void
    {
        Date::setTestNow('2026-12-01 09:00:00');
        $area = $this->sprintArea(14);
        $sprint = $area->groups()->sole(); // 01/12 -> 15/12
        $status = $this->project->statuses()->first();
        $task = Task::factory()->create(['id_project' => $this->project->id, 'id_status' => $status->id, 'start_date' => '2026-12-10', 'end_date' => '2026-12-20']);
        $task->attachWithoutDuplicating($task->groups(), [$this->backlog->id]);
        $url = route('projects.tasks.update', [$this->project, $task]);

        // Asignar el sprint con fecha de cierre después de su fin: error para el modal.
        $this->put($url, ['groups' => [$this->backlog->id, $sprint->id], 'inline' => 1])->assertSessionHasErrors('sprint_dates');

        // "Reacomodar": la fecha de cierre pasa al fin del sprint.
        $this->put($url, ['groups' => [$this->backlog->id, $sprint->id], 'sprint_dates' => 'adjust', 'inline' => 1])->assertSessionHasNoErrors();
        $this->assertSame('2026-12-15', $task->fresh()->end_date->toDateString());
        $this->assertSame('2026-12-10', $task->fresh()->start_date->toDateString());

        // Ya en el sprint: mover la fecha más allá del fin no se permite.
        $this->put($url, ['end_date' => '2026-12-16', 'inline' => 1])->assertSessionHasErrors('end_date');

        // "Quitar fechas".
        $this->put($url, ['groups' => [$sprint->id], 'sprint_dates' => 'clear', 'inline' => 1])->assertSessionHasNoErrors();
        $this->assertNull($task->fresh()->end_date);
        $this->assertNull($task->fresh()->start_date);
    }

    public function test_after_cron_was_off_for_several_sprints_one_run_catches_up(): void
    {
        Date::setTestNow('2026-12-01 09:00:00');
        $area = $this->sprintArea(7);

        // Cron apagado ~3 semanas y media: Sprint 1 venció el 8; hoy es el 25.
        Date::setTestNow('2026-12-25 12:00:00');
        $this->artisan('arena:rollover-sprints')->assertSuccessful();
        $this->artisan('arena:rollover-sprints')->assertSuccessful();

        $this->assertSame(['Sprint 1', 'Sprint 2'], $this->sprints($area), 'Una sola ejecución, sin sprints vacíos en medio.');
        $sprint1 = $area->groups()->where('sprint_number', 1)->sole();
        $sprint2 = $area->groups()->where('sprint_number', 2)->sole();
        $this->assertSame('2026-12-08 09:00:00', $sprint1->end_date->toDateTimeString(), 'El vencido queda cerrado en su fecha.');
        $this->assertSame('2026-12-22 09:00:00', $sprint2->start_date->toDateTimeString(), 'Arranca en el periodo de hoy, con el mismo ritmo semanal.');
        $this->assertSame('2026-12-29 09:00:00', $sprint2->end_date->toDateTimeString());

        Date::setTestNow('2026-12-29 10:00:00');
        $this->artisan('arena:rollover-sprints')->assertSuccessful();
        $this->assertSame('2026-12-29 09:00:00', $area->groups()->where('sprint_number', 3)->sole()->start_date->toDateTimeString(), 'Al día: el siguiente sigue pegado.');
    }
}
