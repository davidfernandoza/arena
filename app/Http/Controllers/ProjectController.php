<?php

namespace App\Http\Controllers;

use App\Actions\Files\ReplaceImage;
use App\Actions\Projects\CreateProject;
use App\Enums\AreaType;
use App\Enums\NotificationEvent;
use App\Enums\NotificationRecipient;
use App\Http\Requests\ProjectRequest;
use App\Http\Resources\AreaResource;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\StatusResource;
use App\Models\Project;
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
 * CRUD de proyectos y su página de configuración (estados, áreas y grupos).
 */
class ProjectController extends Controller
{
    /**
     * Qué hace (simple):
     * - Lista los proyectos que el usuario puede ver (por sus teams o projects.view-all).
     *
     * Paso a paso:
     * - Revisa projects.view.
     * - Aplica Project::visibleTo() (regla única), búsqueda y paginación.
     * - Envía opciones de teams y empresas para el formulario.
     * - Envía los proyectos que se pueden usar en "Copiar configuración de…" (bloque U).
     *
     * Parámetros:
     * - $request: "search" y "page".
     * - $actor: usuario logueado.
     *
     * Retorna:
     * - Response: página projects/Index.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /projects.
     *
     * A quién llama este método y para qué:
     * - Project::visibleTo(), SelectOptions.
     */
    public function index(Request $request, #[CurrentUser] User $actor): Response
    {
        Gate::authorize('viewAny', Project::class);

        $projects = Project::query()
            ->visibleTo($actor)
            ->with(['teams:id,name,id_avatar_file', 'company:id,name'])
            ->withCount('tasks')
            ->search($request->string('search')->toString(), ['name'])
            ->latest('id')
            ->paginate(Config::integer('arena.per_page'))
            ->withQueryString();

        return Inertia::render('projects/Index', [
            'projects' => ProjectResource::collection($projects),
            'teamOptions' => fn () => SelectOptions::teams(),
            'companyOptions' => fn () => SelectOptions::companies($actor),
            'copyOptions' => fn () => $actor->can('projects.create') ? SelectOptions::projectsToCopy($actor) : [],
        ]);
    }

    public function store(ProjectRequest $request, CreateProject $createProject, ReplaceImage $replaceImage): RedirectResponse
    {
        $project = $createProject->handle(
            $request->companyId(),
            $request->string('name')->toString(),
            array_map('intval', $request->validated('teams', [])),
            $request->copySource(),
        );

        // Avatar opcional del proyecto.
        $replaceImage->handle($project, 'id_avatar_file', $request->file('avatar'));

        // Desde el asistente de empresa nueva se queda en el asistente (paso 4).
        $user = $request->user();
        if ($user instanceof User && $user->needsOnboarding()) {
            return $this->backWithSuccess('Proyecto creado.');
        }

        return $this->redirectWithSuccess(route('projects.show', $project), 'Proyecto creado.');
    }

    /**
     * Qué hace (simple):
     * - Muestra la configuración de un proyecto: sus teams, estados, áreas y grupos.
     *
     * Paso a paso:
     * - Revisa ProjectPolicy::view (permiso + visibilidad).
     * - Carga teams, estados con conteo de tareas y áreas con grupos y dependencias.
     * - Envía opciones (teams, tipos de área) para los formularios.
     *
     * Parámetros:
     * - $project: proyecto de la ruta.
     *
     * Retorna:
     * - Response: página projects/Show.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /projects/{project}.
     *
     * A quién llama este método y para qué:
     * - Relaciones del proyecto y Resources.
     */
    public function show(Project $project): Response
    {
        Gate::authorize('view', $project);

        $project->load(['teams:id,name,id_avatar_file', 'teams.leaders:id,full_name', 'areas.groups.outGroups:id']);

        return Inertia::render('projects/Show', [
            'project' => new ProjectResource($project),
            'statuses' => StatusResource::collection($project->statuses()->withCount('tasks')->get()),
            'areas' => AreaResource::collection($project->areas),
            'teamOptions' => fn () => SelectOptions::teams(),
            // Avisos del proyecto (bloque A): matriz evento × destinatario.
            'notificationRules' => fn () => array_map(
                fn (array $recipients): array => array_map(fn (NotificationRecipient $recipient): string => $recipient->value, $recipients),
                $project->notificationRecipients(),
            ),
            'notificationDefaults' => fn () => ! $project->hasCustomNotificationRules(),
            'notificationEvents' => fn () => array_map(fn (NotificationEvent $event): array => ['value' => $event->value, 'label' => $event->label()], NotificationEvent::projectEvents()),
            'notificationRecipients' => fn () => NotificationRecipient::options(),
            'areaTypes' => fn () => array_map(fn (AreaType $type): array => [
                'value' => $type->value,
                'label' => __("areas.types.{$type->value}"),
            ], AreaType::cases()),
        ]);
    }

    public function update(ProjectRequest $request, Project $project, ReplaceImage $replaceImage): RedirectResponse
    {
        DB::transaction(function () use ($request, $project): void {
            $project->update([...$request->safe()->only('name'), 'id_company' => $request->companyId()]);
            $project->syncPivot($project->teams(), $request->validated('teams', []));
        });

        // Avatar: nuevo, quitado (remove_avatar) o sin cambios.
        $replaceImage->handle($project, 'id_avatar_file', $request->file('avatar'), $request->boolean('remove_avatar'));

        return $this->backWithSuccess('Proyecto actualizado.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);

        $project->delete();

        // Desde el asistente de empresa nueva se vuelve al mismo paso; desde otras pantallas,
        // al listado (la configuración del proyecto borrado ya no existe).
        if (str_starts_with(url()->previous(), route('onboarding.show'))) {
            return $this->backWithSuccess('Proyecto eliminado.');
        }

        return $this->redirectWithSuccess(route('projects.index'), 'Proyecto eliminado.');
    }
}
