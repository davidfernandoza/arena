<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Manda al asistente de empresa a quien la registró y todavía no lo termina.
 * Solo aplica al dueño (id_owner) con onboarded_at vacío: los invitados y el
 * super-administrador nunca entran al asistente.
 */
class EnsureOnboardingIsComplete
{
    /**
     * Qué hace (simple):
     * - Si el dueño de una empresa nueva abre cualquier pantalla, lo lleva al paso
     *   pendiente del asistente.
     *
     * Paso a paso:
     * - Deja pasar si no hay sesión.
     * - Deja pasar todo lo que no sea GET (los formularios del asistente guardan en las
     *   rutas normales: teams, invitaciones, proyectos).
     * - Deja pasar las rutas del propio asistente.
     * - Si la empresa necesita asistente para esta persona, redirige a onboarding.show.
     *
     * Parámetros:
     * - $request: petición actual.
     * - $next: siguiente paso de la cadena.
     *
     * Retorna:
     * - Response: la respuesta normal o la redirección al asistente.
     *
     * Quién llama a este método y para qué:
     * - Grupo de rutas con login de routes/web.php (alias "onboarding").
     *
     * A quién llama este método y para qué:
     * - User::needsOnboarding(): decide si aplica.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $request->isMethod('GET') || $request->routeIs('onboarding.*')) {
            return $next($request);
        }

        if ($user->needsOnboarding()) {
            return redirect()->route('onboarding.show');
        }

        return $next($request);
    }
}
