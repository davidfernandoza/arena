<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Saca de la sesión a quien pertenece a una empresa desactivada o borrada.
 * Los usuarios de plataforma no se bloquean (si no, nadie podría reactivarla).
 */
class EnsureCompanyIsActive
{
    /**
     * Qué hace (simple):
     * - Si la empresa de la persona está desactivada, cierra su sesión y la manda al
     *   login con un aviso. Toca seguridad: corta el acceso de empresas desactivadas.
     *
     * Paso a paso:
     * - Si no hay sesión o es usuario de plataforma, deja pasar.
     * - Busca la empresa (sin filtros) y revisa que exista y esté activa.
     * - Si no lo está: cierra sesión, invalida la sesión y redirige al login.
     *
     * Parámetros:
     * - $request: petición actual.
     * - $next: siguiente paso de la cadena.
     *
     * Retorna:
     * - Response: la respuesta normal o la redirección al login.
     *
     * Quién llama a este método y para qué:
     * - Grupo "web" (bootstrap/app.php): se revisa en cada petición con sesión.
     *
     * A quién llama este método y para qué:
     * - User::isPlatformUser(): excepción para plataforma.
     * - Auth::guard('web')->logout(): cierra la sesión.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $user->isPlatformUser()) {
            return $next($request);
        }

        $active = Company::query()->whereKey($user->id_company)->value('is_active');

        if ((bool) $active) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Tu empresa está desactivada. Habla con el administrador de Arena.');
    }
}
