<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Sentry\State\Scope;
use Symfony\Component\HttpFoundation\Response;

use function Sentry\configureScope;

/**
 * Agrega a logs y Sentry quién hizo la petición: solo el id del usuario y de su empresa.
 * Nunca datos personales (correo, nombre). Va en el grupo "web" porque necesita la sesión.
 */
class AddRequestContext
{
    /**
     * Qué hace (simple):
     * - Si hay usuario logueado, agrega user_id y company_id al contexto de logs y a Sentry.
     *
     * Paso a paso:
     * - Lee el usuario de la sesión.
     * - Context::add() con los ids (aparecen en cada log de la petición).
     * - En Sentry: usuario = solo id; tag company_id.
     *
     * Parámetros:
     * - $request: petición actual.
     * - $next: siguiente paso del pipeline.
     *
     * Retorna:
     * - Response sin cambios.
     *
     * Quién llama a este método y para qué:
     * - Grupo de middleware "web" (bootstrap/app.php).
     *
     * A quién llama este método y para qué:
     * - Context::add(), Sentry\configureScope().
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User) {
            Context::add(['user_id' => $user->id, 'company_id' => $user->id_company]);

            configureScope(function (Scope $scope) use ($user): void {
                $scope->setUser(['id' => (string) $user->id]);
                $scope->setTag('company_id', (string) $user->id_company);
            });
        }

        return $next($request);
    }
}
