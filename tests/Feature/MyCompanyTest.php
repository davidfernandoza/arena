<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

/**
 * Módulo "Mi empresa": solo roles de compañía; el administrador cambia nombre y logo.
 */
class MyCompanyTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    public function test_company_admin_sees_and_updates_own_company(): void
    {
        $admin = $this->companyAdmin();

        $this->actingAs($admin)->get(route('my-company.show'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('my-company/Show')
                ->where('company.name', $admin->company->name)
                ->where('canUpdate', true));

        $this->actingAs($admin)->put(route('my-company.update'), ['name' => 'nueva EMPRESA de prueba'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Nueva Empresa de Prueba', $admin->company->fresh()->name);
    }

    public function test_name_must_be_unique(): void
    {
        $admin = $this->companyAdmin();
        $other = Company::factory()->create();

        $this->actingAs($admin)->put(route('my-company.update'), ['name' => $other->name])
            ->assertSessionHasErrors('name');
    }

    public function test_company_user_without_permission_cannot_enter_or_update(): void
    {
        $admin = $this->companyAdmin();
        $worker = User::factory()->create(['id_company' => $admin->id_company])->assignRole('usuario');

        $this->actingAs($worker)->get(route('my-company.show'))->assertForbidden();
        $this->actingAs($worker)->put(route('my-company.update'), ['name' => 'Otra'])->assertForbidden();
    }

    public function test_platform_user_does_not_use_my_company(): void
    {
        $platform = $this->platformAdmin();

        $this->actingAs($platform)->get(route('my-company.show'))->assertForbidden();
        $this->actingAs($platform)->put(route('my-company.update'), ['name' => 'Otra'])->assertForbidden();
    }
}
