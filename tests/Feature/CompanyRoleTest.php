<?php

namespace Tests\Feature;

use App\Enums\RoleType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

/**
 * Bloque K: cada empresa crea y administra sus propios roles; las plantillas generales
 * las comparten todas y solo plataforma las cambia.
 */
class CompanyRoleTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    private function createRole(User $actor, array $data): Role
    {
        $this->actingAs($actor)->post(route('roles.store'), ['type' => 'company', 'permissions' => [], ...$data])
            ->assertSessionHasNoErrors();

        return Role::query()->where('name', $data['name'])->latest('id')->firstOrFail();
    }

    public function test_company_admin_creates_own_role_and_only_sees_templates_and_own_roles(): void
    {
        $admin = $this->companyAdmin();
        $other = $this->companyAdmin();
        $this->createRole($other, ['name' => 'ajeno']);

        $role = $this->createRole($admin, ['name' => 'soporte', 'permissions' => ['tasks.view', 'comments.create']]);

        $this->assertSame($admin->id_company, $role->id_company);
        $this->assertSame(RoleType::Company, $role->type);
        $this->assertSame(['comments.create', 'tasks.view'], $role->permissions->pluck('name')->sort()->values()->all());

        $this->actingAs($admin)->get(route('roles.index'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('roles/Index')
                ->where('roles.data', fn ($rows) => collect($rows)->pluck('name')->sort()->values()->all() === ['administrador', 'cliente', 'product manager', 'soporte', 'usuario'])
                ->where('roles.data', fn ($rows) => collect($rows)->firstWhere('name', 'administrador')['users_count'] === 1)
                ->where('roles.data', fn ($rows) => collect($rows)->firstWhere('name', 'cliente')['can_update'] === false)
                ->where('roles.data', fn ($rows) => collect($rows)->firstWhere('name', 'soporte')['can_update'] === true)
                ->where('permissionGroups', fn ($groups) => ! collect($groups)->pluck('permissions')->flatten(1)->pluck('name')->contains(Role::PLATFORM_PERMISSION)));
    }

    public function test_company_admin_only_changes_roles_of_its_company(): void
    {
        $admin = $this->companyAdmin();
        $other = $this->companyAdmin();
        $own = $this->createRole($admin, ['name' => 'soporte']);
        $foreign = $this->createRole($other, ['name' => 'ventas']);

        $this->actingAs($admin)->put(route('roles.update', $foreign), ['name' => 'robado', 'type' => 'company'])->assertForbidden();
        $this->actingAs($admin)->delete(route('roles.destroy', $foreign))->assertForbidden();

        $this->actingAs($admin)->put(route('roles.update', $own), ['name' => 'soporte N1', 'type' => 'company', 'permissions' => ['tasks.view']])
            ->assertSessionHasNoErrors();
        $this->assertSame('soporte N1', $own->fresh()->name);

        $this->actingAs($admin)->delete(route('roles.destroy', $own))->assertSessionHasNoErrors();
        $this->assertNull(Role::find($own->id));
        $this->assertNotNull(Role::find($foreign->id));
    }

    public function test_company_role_cannot_be_platform_or_choose_company_or_have_platform_permission(): void
    {
        $admin = $this->companyAdmin();
        $other = $this->companyAdmin();

        $this->actingAs($admin)->post(route('roles.store'), ['name' => 'x', 'type' => 'platform'])->assertSessionHasErrors('type');
        $this->actingAs($admin)->post(route('roles.store'), ['name' => 'x', 'type' => 'company', 'id_company' => $other->id_company])
            ->assertSessionHasErrors('id_company');
        $this->actingAs($admin)->post(route('roles.store'), ['name' => 'x', 'type' => 'company', 'permissions' => [Role::PLATFORM_PERMISSION]])
            ->assertSessionHasErrors('permissions.0');
        $this->assertNull(Role::query()->where('name', 'x')->first());
    }

    public function test_cannot_grant_permissions_one_does_not_have(): void
    {
        $platform = $this->platformAdmin();
        $admin = $this->companyAdmin();
        $limited = $this->createRole($platform, [
            'name' => 'jefe de roles',
            'id_company' => $admin->id_company,
            'permissions' => ['roles.view', 'roles.create', 'tasks.view'],
        ]);
        $manager = User::factory()->create(['id_company' => $admin->id_company])->assignRole($limited);

        $this->actingAs($manager)->post(route('roles.store'), ['name' => 'poderoso', 'type' => 'company', 'permissions' => ['users.delete']])
            ->assertSessionHasErrors('permissions.0');
        $this->createRole($manager, ['name' => 'lector', 'permissions' => ['tasks.view']]);
    }

    public function test_names_are_unique_per_company_and_cannot_repeat_a_general_role(): void
    {
        $admin = $this->companyAdmin();
        $other = $this->companyAdmin();

        $this->createRole($admin, ['name' => 'soporte']);
        $this->createRole($other, ['name' => 'soporte']);
        $this->assertSame(2, Role::query()->where('name', 'soporte')->count());

        $this->actingAs($admin)->post(route('roles.store'), ['name' => 'soporte', 'type' => 'company'])->assertSessionHasErrors('name');
        $this->actingAs($admin)->post(route('roles.store'), ['name' => 'cliente', 'type' => 'company'])->assertSessionHasErrors('name');

        $platform = $this->platformAdmin();
        $this->actingAs($platform)->post(route('roles.store'), ['name' => 'soporte', 'type' => 'company'])
            ->assertSessionHasErrors('name');
    }

    public function test_platform_creates_role_for_a_company_which_is_always_company_type(): void
    {
        $platform = $this->platformAdmin();
        $admin = $this->companyAdmin();

        $this->actingAs($platform)->post(route('roles.store'), ['name' => 'auditor', 'type' => 'platform', 'id_company' => $admin->id_company])
            ->assertSessionHasErrors('type');
        $role = $this->createRole($platform, ['name' => 'auditor', 'id_company' => $admin->id_company]);

        $this->assertSame($admin->id_company, $role->id_company);
        $this->actingAs($platform)->put(route('roles.update', $role), ['name' => 'auditor', 'type' => 'company', 'id_company' => $platform->id_company])
            ->assertSessionHasErrors('id_company');
    }

    public function test_company_roles_are_only_assignable_inside_their_company(): void
    {
        Notification::fake();
        $admin = $this->companyAdmin();
        $other = $this->companyAdmin();
        $own = $this->createRole($admin, ['name' => 'soporte', 'permissions' => ['tasks.view']]);
        $foreign = $this->createRole($other, ['name' => 'ventas']);

        $payload = [
            'full_name' => 'Ana Pérez',
            'email' => 'ana@example.com',
            'password' => 'password-segura',
            'password_confirmation' => 'password-segura',
            'document_type' => 'cc',
            'document_number' => '1000000002',
        ];

        $this->actingAs($admin)->post(route('users.store'), [...$payload, 'roles' => [$foreign->id]])->assertSessionHasErrors('roles.0');
        $this->actingAs($admin)->post(route('invitations.store'), ['full_name' => 'Luis', 'email' => 'luis@example.com', 'id_role' => $foreign->id])
            ->assertSessionHasErrors('id_role');

        $this->actingAs($admin)->post(route('users.store'), [...$payload, 'roles' => [$own->id]])->assertSessionHasNoErrors();
        $user = User::where('email', 'ana@example.com')->sole();
        $this->assertTrue($user->can('tasks.view'));
        $this->assertFalse($user->can('tasks.create'));

        $this->actingAs($admin)->get(route('users.index'))
            ->assertInertia(fn (Assert $page) => $page->where('roleOptions', fn ($options) => ! collect($options)->pluck('value')->contains($foreign->id)
                && collect($options)->pluck('value')->contains($own->id)));
    }

    public function test_general_templates_stay_assignable_by_every_company(): void
    {
        $admin = $this->companyAdmin();
        $cliente = Role::findByName('cliente', 'web');

        $this->assertNull($cliente->id_company);
        $this->actingAs($admin)->post(route('users.store'), [
            'full_name' => 'Eva',
            'email' => 'eva@example.com',
            'password' => 'password-segura',
            'password_confirmation' => 'password-segura',
            'document_type' => 'cc',
            'document_number' => '1000000002',
            'roles' => [$cliente->id],
        ])->assertSessionHasNoErrors();
        $this->assertSame(['cliente'], User::where('email', 'eva@example.com')->sole()->getRoleNames()->all());
    }
}
