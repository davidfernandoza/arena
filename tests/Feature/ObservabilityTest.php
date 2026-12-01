<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

/**
 * Fase 9: request_id, contexto sin datos personales y página de error en español.
 */
class ObservabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_response_has_a_request_id_and_reuses_a_valid_incoming_one(): void
    {
        $generated = $this->get(route('home'))->headers->get('X-Request-Id');
        $this->assertTrue(Str::isUuid((string) $generated));

        $incoming = (string) Str::uuid();
        $this->withHeader('X-Request-Id', $incoming)->get(route('home'))->assertHeader('X-Request-Id', $incoming);
        $this->withHeader('X-Request-Id', 'no-es-uuid')->get(route('home'))->assertHeader('X-Request-Id');
    }

    public function test_logs_context_has_user_and_company_ids_but_no_personal_data(): void
    {
        Route::middleware('web')->get('/_test/context', fn () => Context::all());
        $user = User::factory()->create();

        $context = $this->actingAs($user)->get('/_test/context')->json();

        $this->assertSame($user->id, $context['user_id']);
        $this->assertSame($user->id_company, $context['company_id']);
        $this->assertTrue(Str::isUuid($context['request_id']));
        $this->assertArrayNotHasKey('email', $context);
    }

    public function test_errors_show_a_spanish_page_with_the_request_id_when_not_debugging(): void
    {
        config(['app.debug' => false]);
        Route::middleware('web')->get('/_test/boom', fn () => throw new RuntimeException('falla de prueba'));

        $response = $this->get('/_test/boom');

        $response->assertStatus(500)
            ->assertInertia(fn (Assert $page) => $page->component('ErrorPage')
                ->where('status', 500)
                ->where('requestId', $response->headers->get('X-Request-Id')));

        $this->get('/no-existe')->assertStatus(404)->assertInertia(fn (Assert $page) => $page->where('status', 404));
    }
}
