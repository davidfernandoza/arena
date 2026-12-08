<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

/**
 * Modal de bienvenida: una sola vez por persona, después de terminar el registro.
 */
class WelcomeTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    public function test_welcome_shows_once_after_onboarding(): void
    {
        $company = Company::factory()->create();
        $owner = $this->companyAdmin($company);
        $company->forceFill(['id_owner' => $owner->id])->save();

        // Registro sin terminar: no se muestra.
        $this->actingAs($owner)->get(route('onboarding.show'))
            ->assertInertia(fn (Assert $page) => $page->where('showWelcome', false));

        // Registro terminado: se muestra.
        $company->forceFill(['onboarded_at' => now()])->save();
        $this->actingAs($owner)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('showWelcome', true));

        // Al cerrarlo queda visto y no vuelve.
        $this->actingAs($owner)->post(route('welcome.store'))->assertRedirect();
        $this->assertNotNull($owner->fresh()->welcomed_at);
        $this->actingAs($owner->fresh())->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('showWelcome', false));
    }

    public function test_welcome_waits_for_password_change(): void
    {
        $user = $this->companyAdmin(Company::factory()->create(['onboarded_at' => now()]));
        $user->forceFill(['must_change_password' => true])->save();

        $this->actingAs($user)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('showWelcome', false));
    }
}
