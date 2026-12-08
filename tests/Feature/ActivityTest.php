<?php

namespace Tests\Feature;

use App\Actions\Projects\CreateProject;
use App\Models\Activity;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class ActivityTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    public function test_changes_are_recorded_with_who_company_and_before_after(): void
    {
        $admin = $this->companyAdmin();
        $project = app(CreateProject::class)->handle($admin->id_company, 'Arena', []);
        $this->actingAs($admin);
        $task = Task::factory()->create(['id_project' => $project->id, 'id_status' => $project->statuses()->first()->id, 'name' => 'Antes']);

        $task->update(['name' => 'Después']);

        $activity = Activity::where('subject_type', 'task')->where('event', 'updated')->sole();
        $this->assertSame($admin->id, $activity->causer_id);
        $this->assertSame($admin->id_company, $activity->id_company);
        $this->assertSame('Antes', $activity->attribute_changes['old']['name']);
        $this->assertSame('Después', $activity->attribute_changes['attributes']['name']);
    }

    public function test_relation_changes_are_recorded_once_in_one_place(): void
    {
        $admin = $this->companyAdmin();
        $team = Team::factory()->create(['id_company' => $admin->id_company]);
        $member = User::factory()->create(['id_company' => $admin->id_company]);
        $this->actingAs($admin);

        $team->syncPivot($team->users(), [$member->id]);
        $team->syncPivot($team->users(), []);

        $events = Activity::where('subject_type', 'team')->where('event', 'relation')->oldest('id')->get();
        $this->assertSame([[$member->id], []], [$events[0]->getProperty('attached'), $events[0]->getProperty('detached')]);
        $this->assertSame([[], [$member->id]], [$events[1]->getProperty('attached'), $events[1]->getProperty('detached')]);
    }

    public function test_passwords_are_never_logged(): void
    {
        $admin = $this->companyAdmin();
        $this->actingAs($admin);

        $admin->update(['password' => 'nueva-clave-segura', 'full_name' => 'Nuevo nombre']);

        $activity = Activity::where('subject_type', 'user')->where('event', 'updated')->latest('id')->first();
        $this->assertArrayNotHasKey('password', $activity->attribute_changes['attributes']);
        $this->assertSame('Nuevo Nombre', $activity->attribute_changes['attributes']['full_name']);
    }

    public function test_activity_page_only_shows_the_company_and_requires_permission(): void
    {
        $admin = $this->companyAdmin();
        $other = $this->companyAdmin();
        $this->actingAs($admin);
        Team::factory()->create(['id_company' => $admin->id_company, 'name' => 'Mío']);
        $this->actingAs($other);
        Team::factory()->create(['id_company' => $other->id_company, 'name' => 'Ajeno']);

        $this->actingAs($admin)->get(route('activity.index', ['module' => 'team']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('activity/Index')
                ->has('activities.data', 1)
                ->where('activities.data.0.subject', 'Mío')
                ->where('activities.data.0.action', 'creó el team'));

        $this->actingAs(User::factory()->create())->get(route('activity.index'))->assertForbidden();

        // Los roles "usuario" y "cliente" del seeder no ven la pantalla Actividad.
        foreach (['usuario', 'cliente'] as $role) {
            $user = User::factory()->create(['id_company' => $admin->id_company])->assignRole($role);
            $this->assertFalse($user->can('activity.view'), $role);
            $this->actingAs($user)->get(route('activity.index'))->assertForbidden();
        }
    }
}
