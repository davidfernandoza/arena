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
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

/**
 * Invitaciones: la cuenta se crea al aceptar, solo con correo + código válidos.
 */
class InvitationTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    /**
     * Invita y devuelve el código en claro que viajó en el correo.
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

        $code = null;
        Notification::assertSentTo(new AnonymousNotifiable, InvitationNotification::class, function (InvitationNotification $notification) use (&$code): bool {
            $code = $notification->code;

            return true;
        });
        auth()->logout();

        return (string) $code;
    }

    /**
     * Datos del paso 2 (crear la cuenta).
     *
     * @return array<string, mixed>
     */
    private function account(array $overrides = []): array
    {
        return [
            'password' => 'password',
            'password_confirmation' => 'password',
            'document_type' => 'cc',
            'document_number' => '1000000003',
            ...$overrides,
        ];
    }

    public function test_valid_invitation_creates_verified_user_with_role_and_teams(): void
    {
        $admin = $this->companyAdmin();
        $team = Team::factory()->create(['id_company' => $admin->id_company]);
        $code = $this->invite($admin, ['teams' => [$team->id]]);

        $this->assertSame(Config::integer('arena.invitations.code_length'), strlen($code));
        $this->assertNotSame($code, Invitation::sole()->token_hash);

        $this->get(route('invitations.accept'))->assertOk();
        // El código se acepta en minúsculas y con espacios; el correo sin importar mayúsculas.
        $this->post(route('invitations.accept.verify'), ['email' => 'LUIS@example.com', 'code' => ' '.strtolower($code)])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('invitations.accept'));
        $this->post(route('invitations.accept.store'), $this->account())->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'luis@example.com')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame($admin->id_company, $user->id_company);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->hasRole('cliente'));
        $this->assertSame([$team->id], $user->teams->pluck('id')->all());
        $this->assertNotNull(Invitation::sole()->accepted_at);

        auth()->logout();
        $this->post(route('invitations.accept.verify'), ['email' => 'luis@example.com', 'code' => $code])
            ->assertSessionHasErrors('code');
        $this->assertSame(1, User::query()->where('email', 'luis@example.com')->count());
    }

    public function test_code_only_works_with_the_invited_email(): void
    {
        $code = $this->invite($this->companyAdmin());

        $this->post(route('invitations.accept.verify'), ['email' => 'otro@example.com', 'code' => $code])
            ->assertSessionHasErrors('code');
        $this->post(route('invitations.accept.store'), $this->account())->assertRedirect(route('invitations.accept'));

        $this->assertSame(0, User::query()->where('email', 'luis@example.com')->count());
    }

    public function test_invited_person_can_add_profile_photo_when_accepting(): void
    {
        Storage::fake(Config::string('arena.files.disk'));
        $code = $this->invite($this->companyAdmin());

        $this->post(route('invitations.accept.verify'), ['email' => 'luis@example.com', 'code' => $code]);
        $this->post(route('invitations.accept.store'), $this->account([
            'avatar' => UploadedFile::fake()->image('yo.png', 512, 512),
        ]))->assertRedirect(route('dashboard'));

        $this->assertNotNull(User::query()->where('email', 'luis@example.com')->sole()->id_avatar_file);
    }

    public function test_expired_cancelled_or_inactive_company_invitation_does_not_create_user(): void
    {
        $admin = $this->companyAdmin();
        $verify = fn (string $email, string $code) => $this->post(route('invitations.accept.verify'), ['email' => $email, 'code' => $code]);

        $code = $this->invite($admin);
        Invitation::query()->withoutGlobalScopes()->update(['expires_at' => now()->subMinute()]);
        $verify('luis@example.com', $code)->assertSessionHasErrors('code');

        Invitation::query()->withoutGlobalScopes()->forceDelete();
        $code = $this->invite($admin);
        Invitation::query()->withoutGlobalScopes()->sole()->delete();
        $verify('luis@example.com', $code)->assertSessionHasErrors('code');

        $code = $this->invite($admin, ['email' => 'otro@example.com']);
        Company::query()->whereKey($admin->id_company)->update(['is_active' => false]);
        $verify('otro@example.com', $code)->assertSessionHasErrors('code');

        $this->assertSame(0, User::query()->whereIn('email', ['luis@example.com', 'otro@example.com'])->count());
    }

    public function test_invitation_that_expires_after_the_code_step_is_rejected(): void
    {
        $code = $this->invite($this->companyAdmin());

        $this->post(route('invitations.accept.verify'), ['email' => 'luis@example.com', 'code' => $code])->assertSessionHasNoErrors();
        Invitation::query()->withoutGlobalScopes()->update(['expires_at' => now()->subMinute()]);

        $this->post(route('invitations.accept.store'), $this->account())->assertSessionHasErrors('password');
        $this->assertSame(0, User::query()->where('email', 'luis@example.com')->count());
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
