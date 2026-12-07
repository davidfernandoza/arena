<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

/**
 * Documento de identificación del usuario y cambio obligatorio de contraseña cuando
 * la contraseña es igual al número de documento.
 */
class UserDocumentTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    public function test_seeded_admin_must_change_password_and_reseeding_keeps_the_new_one(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::sole();
        $this->assertSame('cc', $admin->document_type->value);
        $this->assertSame('1093225188', $admin->document_number);
        $this->assertTrue($admin->must_change_password);

        $this->withoutVite()->actingAs($admin)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('auth.user.must_change_password', true));

        $this->actingAs($admin)->put(route('user-password.update'), [
            'current_password' => '1093225188',
            'password' => 'otra-clave-segura',
            'password_confirmation' => 'otra-clave-segura',
        ])->assertSessionHasNoErrors();

        $this->assertFalse($admin->fresh()->must_change_password);

        $this->seed(DatabaseSeeder::class);

        $admin->refresh();
        $this->assertTrue(Hash::check('otra-clave-segura', $admin->password));
        $this->assertFalse($admin->must_change_password);
    }

    public function test_new_password_cannot_be_the_document_number(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => $user->document_number,
            'password_confirmation' => $user->document_number,
        ])->assertSessionHasErrors('password');
    }

    public function test_admin_can_use_document_as_initial_password_and_document_is_unique(): void
    {
        $admin = $this->companyAdmin();
        $payload = [
            'full_name' => 'Ana Pérez',
            'email' => 'ana@example.com',
            'document_type' => 'cc',
            'document_number' => '52123456',
            'password' => '52123456',
            'password_confirmation' => '52123456',
        ];

        $this->actingAs($admin)->post(route('users.store'), $payload)->assertSessionHasNoErrors();
        $this->assertTrue(User::where('email', 'ana@example.com')->sole()->must_change_password);

        $this->actingAs($admin)->post(route('users.store'), [...$payload, 'email' => 'otra@example.com'])
            ->assertSessionHasErrors('document_number');
    }
}
