<?php

namespace Tests\Feature;

use App\Actions\Projects\CreateProject;
use App\Enums\NotificationEvent;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use App\Notifications\ArenaNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

/**
 * Bloque A: campanita, correo, reglas por proyecto y preferencias por persona.
 */
class NotificationTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    private User $admin;

    private User $ana;

    private User $beto;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->companyAdmin();
        $this->ana = User::factory()->create(['id_company' => $this->admin->id_company]);
        $this->beto = User::factory()->create(['id_company' => $this->admin->id_company]);
        $this->project = app(CreateProject::class)->handle($this->admin->id_company, 'Arena', []);
        $team = Team::factory()->create(['id_company' => $this->admin->id_company]);
        $team->syncPivot($team->users(), [$this->admin->id, $this->ana->id, $this->beto->id]);
        $this->project->syncPivot($this->project->teams(), [$team->id]);
    }

    /**
     * Crea una tarea como el administrador (responsable y vinculados opcionales).
     *
     * @param  array<string, mixed>  $extra
     */
    private function createTask(array $extra = []): Task
    {
        $this->actingAs($this->admin)->post(route('projects.tasks.store', $this->project), [
            'name' => 'Diseñar login',
            'id_status' => $this->project->statuses()->first()->id,
            'priority' => 'normal',
            'groups' => [$this->project->groups()->first()->id],
            ...$extra,
        ])->assertSessionHasNoErrors();

        return Task::query()->latest('id')->firstOrFail();
    }

    private function sentEvent(User $user, NotificationEvent $event): bool
    {
        return Notification::sent($user, ArenaNotification::class)
            ->contains(fn (ArenaNotification $notification): bool => $notification->event === $event);
    }

    public function test_new_responsible_is_notified_but_never_the_person_who_acted(): void
    {
        Notification::fake();

        $this->createTask(['id_responsible' => $this->ana->id]);

        $this->assertTrue($this->sentEvent($this->ana, NotificationEvent::TaskAssigned));
        $this->assertFalse($this->sentEvent($this->ana, NotificationEvent::TaskCreated), 'No recibe dos avisos por lo mismo.');
        Notification::assertNotSentTo($this->admin, ArenaNotification::class);
    }

    public function test_mentioned_people_get_one_notice_and_watchers_get_the_comment(): void
    {
        $task = $this->createTask(['id_responsible' => $this->ana->id, 'watchers' => [$this->beto->id]]);
        Notification::fake();

        $this->actingAs($this->admin)->post(route('projects.tasks.comments.store', [$this->project, $task]), [
            'comment' => 'Hola @Ana',
            'mentions' => [$this->ana->id],
        ])->assertSessionHasNoErrors();

        $this->assertTrue($this->sentEvent($this->ana, NotificationEvent::Mentioned));
        $this->assertFalse($this->sentEvent($this->ana, NotificationEvent::CommentCreated));
        $this->assertTrue($this->sentEvent($this->beto, NotificationEvent::CommentCreated));
    }

    public function test_closing_a_task_notifies_and_project_rules_decide_who(): void
    {
        $task = $this->createTask(['id_responsible' => $this->ana->id, 'watchers' => [$this->beto->id]]);
        $closed = $this->project->statuses()->where('is_closed', true)->firstOrFail();

        // El proyecto decide: al cerrar, solo avisar al responsable.
        $this->actingAs($this->admin)->put(route('projects.notification-rules.update', $this->project), [
            'rules' => ['task_closed' => ['responsible']],
        ])->assertSessionHasNoErrors();
        Notification::fake();

        $this->actingAs($this->admin)->put(route('projects.tasks.update', [$this->project, $task]), [
            'inline' => true,
            'id_status' => $closed->id,
        ])->assertSessionHasNoErrors();

        $this->assertTrue($this->sentEvent($this->ana, NotificationEvent::TaskClosed));
        Notification::assertNotSentTo($this->beto, ArenaNotification::class);
    }

    public function test_project_that_unchecks_everything_sends_nothing(): void
    {
        $this->actingAs($this->admin)->put(route('projects.notification-rules.update', $this->project), ['rules' => []])
            ->assertSessionHasNoErrors();
        Notification::fake();

        $this->createTask(['id_responsible' => $this->ana->id]);

        Notification::assertNothingSent();
    }

    public function test_person_chooses_app_and_or_mail_per_event(): void
    {
        $notification = new ArenaNotification(NotificationEvent::TaskAssigned, 'x', null);
        $this->assertSame(['database', 'mail'], $notification->via($this->ana), 'Por defecto: campanita y correo.');

        $this->actingAs($this->ana)->patch(route('notification-preferences.update'), [
            'channels' => ['task_assigned' => ['app' => '1']],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['database'], $notification->via($this->ana->fresh()));
        $this->assertSame([], (new ArenaNotification(NotificationEvent::Mentioned, 'x', null))->via($this->ana->fresh()), 'Lo que no marcó queda silenciado.');
    }

    public function test_bell_lists_opens_and_marks_only_own_notifications(): void
    {
        $this->createTask(['id_responsible' => $this->ana->id]);
        $notification = $this->ana->notifications()->sole();
        $this->assertSame(NotificationEvent::TaskAssigned->value, $notification->type);

        $this->actingAs($this->ana)->getJson(route('notifications.recent'))
            ->assertOk()->assertJsonPath('unread', 1)->assertJsonPath('data.0.event', 'task_assigned');

        $this->actingAs($this->beto)->get(route('notifications.open', $notification->id))->assertNotFound();

        $this->actingAs($this->ana)->get(route('notifications.open', $notification->id))
            ->assertRedirect(route('projects.tasks.index', ['project' => $this->project->id, 'task' => Task::sole()->id]));
        $this->assertNotNull($notification->fresh()?->read_at);

        $this->actingAs($this->ana)->get(route('notifications.index', ['unread' => 1]))
            ->assertInertia(fn (Assert $page) => $page->component('notifications/Index')->has('notifications.data', 0));
    }

    public function test_due_soon_and_overdue_reminders_go_out_once_a_day(): void
    {
        Date::setTestNow('2026-12-10 08:00:00');
        $soon = $this->createTask(['id_responsible' => $this->ana->id, 'end_date' => '2026-12-11']);
        $late = $this->createTask(['id_responsible' => $this->ana->id, 'end_date' => '2026-12-09']);
        $this->createTask(['id_responsible' => $this->ana->id, 'end_date' => '2026-12-20']);
        Notification::fake();

        $this->artisan('arena:notify-due-tasks')->assertSuccessful();

        $sent = Notification::sent($this->ana, ArenaNotification::class);
        $this->assertSame(
            [[NotificationEvent::DueSoon, $soon->id], [NotificationEvent::Overdue, $late->id]],
            $sent->map(fn (ArenaNotification $notification): array => [$notification->event, $notification->taskId])->values()->all(),
        );
    }

    public function test_added_team_member_gets_a_general_notice(): void
    {
        $team = Team::factory()->create(['id_company' => $this->admin->id_company]);
        Notification::fake();

        $this->actingAs($this->admin)->put(route('teams.update', $team), ['name' => $team->name, 'users' => [$this->ana->id]])
            ->assertSessionHasNoErrors();

        $this->assertTrue($this->sentEvent($this->ana, NotificationEvent::AddedToTeam));
    }
}
