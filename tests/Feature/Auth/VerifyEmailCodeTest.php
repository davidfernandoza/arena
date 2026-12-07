<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\VerifyEmailCodeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Verificación de correo con código (el formato de los correos está en MailFormatTest).
 */
class VerifyEmailCodeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Pide un código para el usuario y lo devuelve (capturado del correo falso).
     */
    private function requestCode(User $user): string
    {
        Notification::fake();

        $this->actingAs($user)->post(route('verification.send'));

        $code = null;
        Notification::assertSentTo($user, VerifyEmailCodeNotification::class, function (VerifyEmailCodeNotification $notification) use (&$code): bool {
            $code = $notification->code;

            return true;
        });

        return (string) $code;
    }

    public function test_correct_code_verifies_the_email(): void
    {
        $user = User::factory()->unverified()->create();
        $code = $this->requestCode($user);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        $this->actingAs($user)->post(route('verification.code'), ['code' => $code])
            ->assertRedirect(route('dashboard', absolute: false).'?verified=1');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_wrong_code_fails_and_too_many_attempts_invalidate_the_code(): void
    {
        $user = User::factory()->unverified()->create();
        $code = $this->requestCode($user);
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < Config::integer('arena.one_time_codes.max_attempts'); $i++) {
            $this->actingAs($user)->post(route('verification.code'), ['code' => $wrong])->assertSessionHasErrors('code');
        }

        $this->actingAs($user)->post(route('verification.code'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_requesting_a_new_code_invalidates_the_previous_one(): void
    {
        $user = User::factory()->unverified()->create();
        $first = $this->requestCode($user);
        $second = $this->requestCode($user);

        if ($first !== $second) {
            $this->actingAs($user)->post(route('verification.code'), ['code' => $first])->assertSessionHasErrors('code');
        }

        $this->actingAs($user)->post(route('verification.code'), ['code' => $second])->assertSessionHasNoErrors();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }
}
