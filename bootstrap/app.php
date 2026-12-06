<?php

use App\Http\Middleware\AddRequestContext;
use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\EnsureCompanyIsActive;
use App\Http\Middleware\EnsureOnboardingIsComplete;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Inertia\Inertia;
use Sentry\Laravel\Integration;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(AssignRequestId::class);

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->alias(['onboarding' => EnsureOnboardingIsComplete::class]);

        $middleware->web(append: [
            AddRequestContext::class,
            EnsureCompanyIsActive::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Envía a Sentry las excepciones reportables (sin DSN no envía nada). Laravel ya no
        // reporta 404, 403, validación (422), CSRF ni throttling.
        Integration::handles($exceptions);

        // Evita saturar Sentry/logs si el mismo error se repite muchas veces por minuto.
        $exceptions->throttle(fn (Throwable $exception) => Limit::perMinute(
            (int) config('arena.errors.report_per_minute'),
        )->by($exception::class));

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Página de error en español (con el código para soporte) fuera de modo depuración.
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            $status = $response->getStatusCode();

            if (config('app.debug') || $request->expectsJson() || ! in_array($status, [403, 404, 419, 429, 500, 503], true)) {
                return $response;
            }

            if ($status === 419) {
                Inertia::flash('toast', ['type' => 'error', 'message' => 'La página expiró. Inténtalo de nuevo.']);

                return back();
            }

            return Inertia::render('ErrorPage', [
                'status' => $status,
                'requestId' => Context::get('request_id'),
            ])->toResponse($request)->setStatusCode($status);
        });
    })->create();
