<?php

namespace App\Http\Controllers;

use App\Http\Requests\TeamRequest;
use App\Http\Resources\TeamResource;
use App\Models\Team;
use App\Models\User;
use App\Support\SelectOptions;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * CRUD de teams (grupos de trabajo) y sus miembros.
 */
class TeamController extends Controller
{
    /**
     * Qué hace (simple):
     * - Muestra la lista de teams de la empresa con buscador y paginación.
     *
     * Paso a paso:
     * - Revisa el permiso teams.view.
     * - Busca por nombre, carga miembros y empresa, pagina.
     * - Envía opciones de miembros y empresas para el formulario.
     *
     * Parámetros:
     * - $request: trae "search" y "page".
     * - $actor: usuario logueado (para las opciones que puede ver).
     *
     * Retorna:
     * - Response: página teams/Index.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /teams.
     *
     * A quién llama este método y para qué:
     * - Team (CompanyScope filtra empresa), SelectOptions (opciones del formulario).
     */
    public function index(Request $request, #[CurrentUser] User $actor): Response
    {
        Gate::authorize('viewAny', Team::class);

        $teams = Team::query()
            ->with(['users:id,full_name', 'company:id,name'])
            ->search($request->string('search')->toString(), ['name'])
            ->latest('id')
            ->paginate(Config::integer('arena.per_page'))
            ->withQueryString();

        return Inertia::render('teams/Index', [
            'teams' => TeamResource::collection($teams),
            'userOptions' => fn () => SelectOptions::users($actor),
            'companyOptions' => fn () => SelectOptions::companies($actor),
        ]);
    }

    public function store(TeamRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $team = Team::create([...$request->safe()->only('name'), 'id_company' => $request->companyId()]);
            $team->syncPivot($team->users(), $request->validated('users', []));
        });

        return $this->backWithSuccess('Team creado.');
    }

    public function update(TeamRequest $request, Team $team): RedirectResponse
    {
        DB::transaction(function () use ($request, $team): void {
            $team->update([...$request->safe()->only('name'), 'id_company' => $request->companyId()]);
            $team->syncPivot($team->users(), $request->validated('users', []));
        });

        return $this->backWithSuccess('Team actualizado.');
    }

    public function destroy(Team $team): RedirectResponse
    {
        Gate::authorize('delete', $team);

        $team->delete();

        return $this->backWithSuccess('Team eliminado.');
    }
}
