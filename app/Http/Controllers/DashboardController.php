<?php

namespace App\Http\Controllers;

use App\Actions\Dashboard\BuildDashboard;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pantalla de inicio: mis tareas y el sprint actual de mis proyectos.
 * Cada dato respeta la regla de visibilidad (solo lo que el usuario puede ver).
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, #[CurrentUser] User $actor, BuildDashboard $buildDashboard): Response
    {
        // Los roles llegan en auth.user.roles (HandleInertiaRequests).
        return Inertia::render('Dashboard', $buildDashboard->handle($actor, $request->string('filter')->value()));
    }
}
