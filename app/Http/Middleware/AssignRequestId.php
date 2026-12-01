<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Sentry\State\Scope;
use Symfony\Component\HttpFoundation\Response;

use function Sentry\configureScope;

/**
 * Da a cada petición un código único (request_id) que viaja a los logs, a Sentry y a la
 * respuesta (header X-Request-Id). Es global: existe aunque la petición falle temprano.
 */
class AssignRequestId
{
    /**
     * Qué hace (simple):
     * - Marca la petición con un request_id y lo devuelve en la respuesta, para que soporte
     *   pueda encontrar el error exacto en los logs y en Sentry.
     *
     * Paso a paso:
     * - Usa el X-Request-Id que venga del balanceador si es un UUID válido; si no, crea uno.
     * - Lo guarda en Context de Laravel (se agrega solo a cada log de esta petición).
     * - Lo pone como tag en Sentry.
     * - Agrega el header X-Request-Id a la respuesta.
     *
     * Parámetros:
     * - $request: petición actual.
     * - $next: siguiente paso del pipeline.
     *
     * Retorna:
     * - Response con el header X-Request-Id.
     *
     * Quién llama a este método y para qué:
     * - Middleware global (bootstrap/app.php), en cada petición.
     *
     * A quién llama este método y para qué:
     * - Context::add(), Sentry\configureScope().
     */
    public function handle(Request $request, Closure $next): Response
    {
        $incoming = (string) $request->headers->get('X-Request-Id');
        $requestId = Str::isUuid($incoming) ? $incoming : (string) Str::uuid();

        Context::add('request_id', $requestId);
        configureScope(fn (Scope $scope) => $scope->setTag('request_id', $requestId));

        $response = $next($request);
        $response->headers->set('X-Request-Id', $requestId);

        return $response;
    }
}
