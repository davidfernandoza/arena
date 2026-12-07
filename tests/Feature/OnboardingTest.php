<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

/**
 * Asistente de empresa nueva: solo atrapa al dueño mientras no lo termine.
 */
class OnboardingTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    private function owner(): User
    {
        $company = Company::factory()->create();
        $owner = $this->companyAdmin($company);
        $company->forceFill(['id_owner' => $owner->id])->save();

        return $owner;
    }

    public function test_owner_is_redirected_to_pending_step(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->get(route('dashboard'))->assertRedirect(route('onboarding.show'));
        $this->actingAs($owner)->get(route('onboarding.show'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('onboarding/Index')->where('step', 1));
    }

    public function test_invited_user_and_super_admin_never_enter_onboarding(): void
    {
        $owner = $this->owner();
        $invited = User::factory()->create(['id_company' => $owner->id_company])
            ->assignRole(Config::string('arena.company_admin_role'));
        $platform = $this->platformAdmin($owner->company);

        $this->actingAs($invited)->get(route('dashboard'))->assertOk();
        $this->actingAs($invited)->get(route('onboarding.show'))->assertRedirect(route('dashboard'));
        $this->actingAs($platform)->get(route('dashboard'))->assertOk();
    }

    public function test_owner_completes_steps_and_finishes(): void
    {
        $owner = $this->owner();

        // "Tus datos" y "Empresa" no se pueden saltar.
        $this->actingAs($owner)->post(route('onboarding.next'), ['step' => 1])->assertForbidden();

        $this->actingAs($owner)->put(route('onboarding.profile'), [
            'full_name' => 'Ana Pérez',
            'document_type' => 'cc',
            'document_number' => '52123456',
        ])->assertRedirect(route('onboarding.show', ['step' => 2]));
        $this->assertSame(['Ana Pérez', '52123456'], [$owner->fresh()->full_name, $owner->fresh()->document_number]);

        $this->actingAs($owner)->post(route('onboarding.next'), ['step' => 2])->assertForbidden();

        $this->actingAs($owner)->put(route('onboarding.company'), ['name' => 'Acme'])
            ->assertRedirect(route('onboarding.show', ['step' => 3]));
        $this->assertSame('Acme', $owner->company->fresh()->name);

        $this->actingAs($owner)->post(route('onboarding.finish'))->assertForbidden();
        $this->actingAs($owner)->post(route('onboarding.next'), ['step' => 3]);
        $this->actingAs($owner)->post(route('onboarding.next'), ['step' => 4]);
        $this->actingAs($owner)->post(route('onboarding.finish'))->assertRedirect(route('dashboard'));

        $this->assertNotNull($owner->company->fresh()->onboarded_at);
        $this->actingAs($owner)->get(route('dashboard'))->assertOk();
    }

    public function test_profile_step_requires_name_and_unique_document(): void
    {
        $owner = $this->owner();
        $other = User::factory()->create();

        $this->actingAs($owner)->put(route('onboarding.profile'), [
            'full_name' => '',
            'document_type' => 'cc',
            'document_number' => $other->document_number,
        ])->assertSessionHasErrors(['full_name', 'document_number']);

        $this->assertSame(1, $owner->company->fresh()->onboarding_step);
    }

    public function test_user_of_inactive_company_cannot_enter(): void
    {
        $admin = $this->companyAdmin(Company::factory()->inactive()->create());

        $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_platform_admin_cannot_deactivate_own_company(): void
    {
        $platform = $this->platformAdmin();
        $other = Company::factory()->create();

        $this->actingAs($platform)->put(route('companies.update', $platform->company), ['name' => $platform->company->name, 'is_active' => '0'])
            ->assertSessionHasErrors('is_active');
        $this->actingAs($platform)->put(route('companies.update', $other), ['name' => $other->name, 'is_active' => '0'])
            ->assertSessionHasNoErrors();
        $this->assertFalse($other->fresh()->is_active);
    }
}
