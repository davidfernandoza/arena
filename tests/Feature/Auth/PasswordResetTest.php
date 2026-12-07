<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Restablecer contraseña con un código por correo (sin enlaces con token).
 */
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Pide el código para el correo y devuelve el que se envió (o null si no se envió).
     */
    private function requestCode(string $email, ?User $user = null): ?string
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => $email])->assertRedirect(route('password.reset'));

        if ($user === null) {
            return null;
        }

        $code = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use (&$code): bool {
            $code = $notification->code;

            return true;
        });

        return $code;
    }

    public function test_forgot_password_screen_can_be_rendered(): void
    {
        $this->withoutVite()->get(route('password.request'))->assertOk();
    }

    public function test_reset_screen_without_email_in_session_goes_back(): void
    {
        $this->get(route('password.reset'))->assertRedirect(route('password.request'));
    }

    public function test_password_can_be_reset_with_the_code(): void
    {
        $user = User::factory()->create();
        $code = $this->requestCode($user->email, $user);

        $this->withoutVite()->get(route('password.reset'))->assertOk();

        $this->post(route('password.update'), [
            'code' => $code,
            'password' => 'nueva-clave-segura',
            'password_confirmation' => 'nueva-clave-segura',
        ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('nueva-clave-segura', $user->fresh()->password));
    }

    public function test_wrong_code_does_not_reset_and_invalid_password_does_not_spend_the_code(): void
    {
        $user = User::factory()->create();
        $code = $this->requestCode($user->email, $user);
        $wrong = $code === '000000' ? '111111' : '000000';

        $this->post(route('password.update'), [
            'code' => $wrong, 'password' => 'nueva-clave-segura', 'password_confirmation' => 'nueva-clave-segura',
        ])->assertSessionHasErrors('code');

        // Contraseña igual al documento: falla sin gastar el código.
        $this->post(route('password.update'), [
            'code' => $code, 'password' => $user->document_number, 'password_confirmation' => $user->document_number,
        ])->assertSessionHasErrors('password');

        $this->post(route('password.update'), [
            'code' => $code, 'password' => 'nueva-clave-segura', 'password_confirmation' => 'nueva-clave-segura',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('nueva-clave-segura', $user->fresh()->password));
    }

    public function test_unknown_email_gets_the_same_answer_and_no_email(): void
    {
        $this->requestCode('nadie@example.com');

        Notification::assertNothingSent();
    }
}
