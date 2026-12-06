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
