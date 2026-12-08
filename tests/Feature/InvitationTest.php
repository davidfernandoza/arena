<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Invitation;
use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use App\Notifications\InvitationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

/**
 * Invitaciones: la cuenta se crea al aceptar, solo con correo + código válidos.
 */
class InvitationTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    /**
     * Invita y devuelve la URL del botón "Terminar mi registro" que viajó en el correo.
     *
     * @param  array<string, mixed>  $data
     */
    private function invite(User $admin, array $data = []): string
    {
        Notification::fake();

        $this->actingAs($admin)->post(route('invitations.store'), [
            'full_name' => 'Luis Gómez',
            'email' => 'luis@example.com',
            'id_role' => Role::findByName('cliente', 'web')->id,
            ...$data,
        ])->assertSessionHasNoErrors();

        $url = null;
        Notification::assertSentTo(new AnonymousNotifiable, InvitationNotification::class, function (InvitationNotification $notification) use (&$url): bool {
            $mail = $notification->toMail(new AnonymousNotifiable);
            // El correo ya no muestra el código: solo el botón con el enlace firmado.
            $this->assertNull($mail->viewData['code']);
            $url = $mail->viewData['action']['url'] ?? null;

            return true;
        });
        auth()->logout();

        return (string) $url;
    }

    /**
     * Datos del paso 2 (crear la cuenta).
     *
     * @return array<string, mixed>
     */
    private function account(array $overrides = []): array
    {
        return [
            'full_name' => 'Luis Gómez',
            'password' => 'password',
            'password_confirmation' => 'password',
            'document_type' => 'cc',
            'document_number' => '1000000003',
            ...$overrides,
        ];
    }

    public function test_email_button_creates_verified_user_with_role_and_teams(): void
    {
        $admin = $this->companyAdmin();
        $team = Team::factory()->create(['id_company' => $admin->id_company]);
        $url = $this->invite($admin, ['teams' => [$team->id]]);

        $this->get($url)->assertRedirect(route('invitations.accept'));
        $this->get(route('invitations.accept'))
            ->assertInertia(fn (Assert $page) => $page->where('invitation.email', 'luis@example.com'));
        $this->post(route('invitations.accept.store'), $this->account())->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'luis@example.com')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame($admin->id_company, $user->id_company);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->hasRole('cliente'));
        $this->assertSame([$team->id], $user->teams->pluck('id')->all());
        $this->assertNotNull(Invitation::sole()->accepted_at);

        // El enlace ya usado no vuelve a abrir el registro.
        auth()->logout();
        $this->get($url)->assertRedirect(route('invitations.accept'));
        $this->get(route('invitations.accept'))->assertInertia(fn (Assert $page) => $page->where('invitation', null));
        $this->assertSame(1, User::query()->where('email', 'luis@example.com')->count());
    }

    public function test_opening_the_page_with_another_session_open_logs_it_out(): void
    {
        $admin = $this->companyAdmin();
        $this->invite($admin);

        $this->actingAs($admin)->get(route('invitations.accept'))
            ->assertRedirect(route('invitations.accept'));
        $this->assertGuest();
    }

    public function test_email_button_with_another_session_open_logs_it_out_and_opens_the_form(): void
    {
        $admin = $this->companyAdmin();
        $url = $this->invite($admin);

        $this->actingAs($admin)->get($url)->assertRedirect(route('invitations.accept'));
        $this->assertGuest();
        $this->get(route('invitations.accept'))
            ->assertInertia(fn (Assert $page) => $page->where('invitation.email', 'luis@example.com'));

        $this->post(route('invitations.accept.store'), $this->account())->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs(User::query()->where('email', 'luis@example.com')->sole());
    }

    public function test_email_link_is_rejected_if_tampered_or_the_invitation_was_resent(): void
    {
        $admin = $this->companyAdmin();
        $url = $this->invite($admin);

        // Firma alterada.
        $this->get($url.'x')->assertForbidden();

        // Reenviar cambia el código: el enlace viejo ya no abre el registro.
        $this->actingAs($admin)->post(route('invitations.resend', Invitation::sole()));
        auth()->logout();
        $this->get($url)->assertRedirect(route('invitations.accept'));
        $this->get(route('invitations.accept'))->assertInertia(fn (Assert $page) => $page->where('invitation', null));
    }

    public function test_store_does_not_run_while_another_session_is_open(): void
    {
        $admin = $this->companyAdmin();
        $url = $this->invite($admin);
        $this->get($url);

        $this->actingAs($admin)->post(route('invitations.accept.store'), $this->account())
            ->assertRedirect(route('invitations.accept'));
        $this->assertSame(0, User::query()->where('email', 'luis@example.com')->count());
    }

    public function test_email_cannot_be_changed_when_finishing_registration(): void
    {
        $this->get($this->invite($this->companyAdmin()));

        $this->post(route('invitations.accept.store'), $this->account(['email' => 'otro@example.com']))
            ->assertRedirect(route('dashboard'));

        $this->assertSame(1, User::query()->where('email', 'luis@example.com')->count());
        $this->assertSame(0, User::query()->where('email', 'otro@example.com')->count());
    }

    public function test_invited_person_can_correct_the_name_but_it_is_required(): void
    {
        $this->get($this->invite($this->companyAdmin()));

        $this->post(route('invitations.accept.store'), $this->account(['full_name' => '']))
            ->assertSessionHasErrors('full_name');

        $this->post(route('invitations.accept.store'), $this->account(['full_name' => 'luis alberto gómez de la torre']))
            ->assertRedirect(route('dashboard'));

        // Se guarda normalizado (cast NameCase:person).
        $this->assertSame('Luis Alberto Gómez de la Torre', User::query()->where('email', 'luis@example.com')->sole()->full_name);
    }

    public function test_store_without_link_does_nothing(): void
    {
        $this->invite($this->companyAdmin());

        $this->post(route('invitations.accept.store'), $this->account())->assertRedirect(route('invitations.accept'));
        $this->assertSame(0, User::query()->where('email', 'luis@example.com')->count());
    }

    public function test_invited_person_can_add_profile_photo_when_accepting(): void
    {
        Storage::fake(Config::string('arena.files.disk'));
        $url = $this->invite($this->companyAdmin());

        $this->get($url);
        $this->post(route('invitations.accept.store'), $this->account([
            'avatar' => UploadedFile::fake()->image('yo.png', 512, 512),
        ]))->assertRedirect(route('dashboard'));

        $this->assertNotNull(User::query()->where('email', 'luis@example.com')->sole()->id_avatar_file);
    }

    public function test_expired_cancelled_or_inactive_company_invitation_does_not_open_the_form(): void
    {
        $admin = $this->companyAdmin();
        $opensForm = function (string $url): bool {
            $this->get($url);
            $invitation = null;
            $this->get(route('invitations.accept'))->assertInertia(function (Assert $page) use (&$invitation) {
                $invitation = $page->toArray()['props']['invitation'];
            });

            return $invitation !== null;
        };

        $url = $this->invite($admin);
        Invitation::query()->withoutGlobalScopes()->update(['expires_at' => now()->subMinute()]);
        $this->assertFalse($opensForm($url));

        Invitation::query()->withoutGlobalScopes()->forceDelete();
        $url = $this->invite($admin);
        Invitation::query()->withoutGlobalScopes()->sole()->delete();
        $this->assertFalse($opensForm($url));

        $url = $this->invite($admin, ['email' => 'otro@example.com']);
        Company::query()->whereKey($admin->id_company)->update(['is_active' => false]);
        $this->assertFalse($opensForm($url));

        $this->assertSame(0, User::query()->whereIn('email', ['luis@example.com', 'otro@example.com'])->count());
    }

    public function test_invitation_that_expires_after_opening_the_link_is_rejected(): void
    {
        $url = $this->invite($this->companyAdmin());

        $this->get($url);
        Invitation::query()->withoutGlobalScopes()->update(['expires_at' => now()->subMinute()]);

        $this->post(route('invitations.accept.store'), $this->account())->assertSessionHasErrors('password');
        $this->assertSame(0, User::query()->where('email', 'luis@example.com')->count());
    }

    public function test_admin_can_change_role_and_teams_of_a_pending_invitation(): void
    {
        $admin = $this->companyAdmin();
        $teamA = Team::factory()->create(['id_company' => $admin->id_company]);
        $teamB = Team::factory()->create(['id_company' => $admin->id_company]);
        $foreign = Team::factory()->create();
        $this->invite($admin, ['teams' => [$teamA->id]]);
        $invitation = Invitation::sole();
        $usuario = Role::findByName('usuario', 'web');

        $this->actingAs($admin)->put(route('invitations.update', $invitation), ['id_role' => $usuario->id, 'teams' => [$teamB->id]])
            ->assertSessionHasNoErrors();
        $this->assertSame($usuario->id, $invitation->fresh()->id_role);
        $this->assertSame([$teamB->id], $invitation->teams()->pluck('teams.id')->all());

        $this->actingAs($admin)->put(route('invitations.update', $invitation), [
            'id_role' => Role::findByName(Config::string('arena.super_admin_role'), 'web')->id,
            'teams' => [$foreign->id],
        ])->assertSessionHasErrors(['id_role', 'teams.0']);

        // Otra empresa no la puede tocar.
        $this->actingAs($this->companyAdmin())->put(route('invitations.update', $invitation), ['id_role' => $usuario->id, 'teams' => []])
            ->assertStatus(404);
    }

    public function test_cannot_invite_with_platform_role_or_teams_of_another_company(): void
    {
        $admin = $this->companyAdmin();
        $foreignTeam = Team::factory()->create(['id_company' => Company::factory()->create()->id]);

        $this->actingAs($admin)->post(route('invitations.store'), [
            'full_name' => 'X', 'email' => 'x@example.com',
            'id_role' => Role::findByName(Config::string('arena.super_admin_role'), 'web')->id,
        ])->assertSessionHasErrors('id_role');

        $this->actingAs($admin)->post(route('invitations.store'), [
            'full_name' => 'X', 'email' => 'x@example.com',
            'id_role' => Role::findByName('cliente', 'web')->id,
            'teams' => [$foreignTeam->id],
        ])->assertSessionHasErrors('teams.0');

        $this->assertSame(0, Invitation::query()->withoutGlobalScopes()->count());
    }

    public function test_admin_cannot_cancel_invitation_of_another_company(): void
    {
        $other = $this->companyAdmin(Company::factory()->create());
        $this->invite($other);
        $admin = $this->companyAdmin();

        $invitation = Invitation::query()->withoutGlobalScopes()->sole();
        $this->actingAs($admin)->delete(route('invitations.destroy', $invitation))->assertNotFound();
        $this->assertNotSoftDeleted($invitation);
    }
}
