<?php

namespace Tests\Feature;

use App\Actions\Projects\CreateProject;
use App\Enums\AreaType;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_dashboard_shows_the_roles_of_the_user(): void
    {
        $admin = $this->companyAdmin();

        $this->withoutVite()->actingAs($admin)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('auth.user.roles', [Config::string('arena.company_admin_role')]));
    }

    public function test_sidebar_submenu_lists_only_projects_of_my_teams(): void
    {
        $admin = $this->companyAdmin();
        $worker = User::factory()->create(['id_company' => $admin->id_company])->assignRole('usuario');
        $team = Team::factory()->create(['id_company' => $admin->id_company]);
        $team->syncPivot($team->users(), [$worker->id]);

        $mine = app(CreateProject::class)->handle($admin->id_company, 'Mío', [$team->id]);
        app(CreateProject::class)->handle($admin->id_company, 'Ajeno', []);

        $this->withoutVite()->actingAs($worker)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('navProjects', [['id' => $mine->id, 'name' => 'Mío', 'avatar' => null]]));
    }

    public function test_sidebar_submenu_shows_the_five_most_worked_projects(): void
    {
        $admin = $this->companyAdmin();
        // 6 proyectos; el índice mayor tiene la tarea más reciente. El "Sin tareas" va al final.
        foreach (range(1, 6) as $i) {
            Date::setTestNow("2026-12-0{$i} 10:00:00");
            $project = app(CreateProject::class)->handle($admin->id_company, "P{$i}", []);
            Task::factory()->create(['id_project' => $project->id, 'id_status' => $project->statuses()->first()->id]);
        }
        Date::setTestNow('2026-12-09 10:00:00');
        app(CreateProject::class)->handle($admin->id_company, 'Sin tareas', []);

        $this->withoutVite()->actingAs($admin)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where(
                'navProjects',
                fn ($rows) => collect($rows)->pluck('name')->all() === ['P6', 'P5', 'P4', 'P3', 'P2'],
            ));
    }

    public function test_shows_my_open_tasks_counters_and_current_sprint(): void
    {
        Date::setTestNow('2026-12-10 09:00:00');
        $admin = $this->companyAdmin();
        $project = app(CreateProject::class)->handle($admin->id_company, 'Arena', []);
        $team = Team::factory()->create(['id_company' => $admin->id_company]);
        $team->syncPivot($team->users(), [$admin->id]);
        $project->syncPivot($project->teams(), [$team->id]);
        [$open, $closed] = [$project->statuses()->where('is_closed', false)->first(), $project->statuses()->where('is_closed', true)->first()];

        $overdue = Task::factory()->create(['id_project' => $project->id, 'id_status' => $open->id, 'end_date' => '2026-12-01']);
        $soon = Task::factory()->create(['id_project' => $project->id, 'id_status' => $open->id, 'end_date' => '2026-12-11']);
        $noDate = Task::factory()->create(['id_project' => $project->id, 'id_status' => $open->id, 'end_date' => null]);
        $done = Task::factory()->create(['id_project' => $project->id, 'id_status' => $closed->id]);
        $notMine = Task::factory()->create(['id_project' => $project->id, 'id_status' => $open->id]);
        foreach ([$overdue, $soon, $done, $noDate] as $task) {
            $task->syncLinkedUsers([$admin->id], []);
        }

        $this->actingAs($admin)->post(route('projects.areas.store', $project), [
            'name' => 'Sprints', 'type' => AreaType::Sprint->value, 'sprint_days' => 14,
        ]);
        $sprint = $project->groups()->where('sprint_number', 1)->sole();
        $soon->attachWithoutDuplicating($soon->groups(), [$sprint->id]);
        $done->attachWithoutDuplicating($done->groups(), [$sprint->id]);

        // Proyecto de otra empresa con sprint: no debe aparecer.
        $other = $this->companyAdmin();
        $foreign = app(CreateProject::class)->handle($other->id_company, 'Ajeno', []);
        $foreign->areas()->create(['name' => 'S', 'type' => AreaType::Sprint, 'sprint_days' => 7])
            ->groups()->create(['name' => 'Sprint 1', 'sprint_number' => 1]);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->component('Dashboard')
                ->where('stats.open', 3)
                ->where('stats.overdue', 1)
                ->where('stats.due_soon', 1)
                ->where('stats.no_date', 1)
                ->where('filter', null)
                ->where('tasks.0.id', $overdue->id)
                ->where('tasks.0.is_overdue', true)
                ->has('tasks', 3)
                ->has('sprints', 1)
                ->where('sprints.0.name', 'Sprint 1')
                ->where('sprints.0.open_count', 1)
                ->where('sprints.0.closed_count', 1)
                ->where('sprints.0.days_left', 14)
                ->where('sprints.0.project.name', 'Arena'));

        // Las tarjetas filtran "Mis tareas".
        foreach (['overdue' => $overdue, 'due_soon' => $soon, 'no_date' => $noDate] as $filter => $task) {
            $this->actingAs($admin)->get(route('dashboard', ['filter' => $filter]))
                ->assertInertia(fn (Assert $page) => $page->where('filter', $filter)->has('tasks', 1)->where('tasks.0.id', $task->id));
        }

        $this->assertNotContains($notMine->id, [$overdue->id, $soon->id]);
    }
}
