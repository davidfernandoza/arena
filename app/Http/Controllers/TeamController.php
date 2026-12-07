<?php

namespace App\Http\Controllers;

use App\Actions\Files\ReplaceImage;
use App\Actions\Notifications\NotifyProjectEvent;
use App\Enums\NotificationEvent;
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
     * - Busca por nombre, carga miembros, líder y empresa, pagina.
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
            ->with(['users:id,full_name', 'leaders:id', 'company:id,name'])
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

    public function store(TeamRequest $request, ReplaceImage $replaceImage): RedirectResponse
    {
        $team = DB::transaction(function () use ($request): Team {
            $team = Team::create([...$request->safe()->only('name'), 'id_company' => $request->companyId()]);
            $this->syncMembers($team, $request);
            $team->setLeader($request->filled('id_leader') ? $request->integer('id_leader') : null);

            return $team;
        });

        // Avatar opcional del team.
        $replaceImage->handle($team, 'id_avatar_file', $request->file('avatar'));

        return $this->backWithSuccess('Team creado.');
    }

    public function update(TeamRequest $request, Team $team, ReplaceImage $replaceImage): RedirectResponse
    {
        DB::transaction(function () use ($request, $team): void {
            $team->update([...$request->safe()->only('name'), 'id_company' => $request->companyId()]);
            $this->syncMembers($team, $request);
            $team->setLeader($request->filled('id_leader') ? $request->integer('id_leader') : null);
        });

        // Avatar: nuevo, quitado (remove_avatar) o sin cambios.
        $replaceImage->handle($team, 'id_avatar_file', $request->file('avatar'), $request->boolean('remove_avatar'));

        return $this->backWithSuccess('Team actualizado.');
    }

    /**
     * Qué hace (simple):
     * - Guarda los miembros del team y avisa a los que entraron (bloque A).
     *
     * Paso a paso:
     * - Lee los miembros actuales, sincroniza con los del formulario (soft delete).
     * - A los nuevos les manda el aviso general "te agregaron al team" (con enlace a
     *   Proyectos, donde ahora ven los proyectos del team).
     *
     * Parámetros:
     * - $team: team creado o editado.
     * - $request: datos validados.
     *
     * Retorna:
     * - void.
     *
     * Quién llama a este método y para qué:
     * - store() y update().
     *
     * A quién llama este método y para qué:
     * - Team::syncPivot(), NotifyProjectEvent::toUsers().
     */
    private function syncMembers(Team $team, TeamRequest $request): void
    {
        $before = $team->users()->pluck('users.id')->map(fn (mixed $id): int => (int) $id)->all();
        $after = array_map('intval', $request->validated('users', []));

        $team->syncPivot($team->users(), $after);

        app(NotifyProjectEvent::class)->toUsers(
            NotificationEvent::AddedToTeam,
            array_values(array_diff($after, $before)),
            ['team' => $team->name],
            route('projects.index'),
        );
    }

    public function destroy(Team $team): RedirectResponse
    {
        Gate::authorize('delete', $team);

        $team->delete();

        return $this->backWithSuccess('Team eliminado.');
    }
}
