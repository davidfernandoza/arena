<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        $response = $this->post(route('register.store'), [
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_registration_creates_company_with_temporary_name_and_admin_role(): void
    {
        $this->post(route('register.store'), [
            'email' => 'ana@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $user = User::query()->where('email', 'ana@example.com')->sole();
        $company = $user->company;

        // Solo correo y contraseña: nombre temporal = parte del correo; sin documento aún.
        $this->assertSame('Empresa de Ana', $company->name);
        $this->assertSame('Ana', $user->full_name);
        $this->assertNull($user->document_number);
        $this->assertSame($user->id, $company->id_owner);
        $this->assertSame(1, $company->onboarding_step);
        $this->assertNull($company->onboarded_at);
        $this->assertTrue($user->hasRole(Config::string('arena.company_admin_role')));
        $this->assertFalse($user->isPlatformUser());

        // Team por defecto "Administrativo" con quien registró la empresa.
        $team = $company->teams()->sole();
        $this->assertSame('Administrativo', $team->name);
        $this->assertTrue($team->is_default);
        $this->assertSame([$user->id], $team->users()->pluck('users.id')->all());
        $this->assertNull($user->email_verified_at);
    }

    public function test_unverified_owner_must_verify_email_before_onboarding(): void
    {
        $this->post(route('register.store'), [
            'email' => 'ana@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->get(route('onboarding.show'))->assertRedirect(route('verification.notice'));
        $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
    }
}
