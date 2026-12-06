<?php

namespace App\Http\Controllers;

use App\Enums\AreaType;
use App\Http\Requests\DocumentFilterRequest;
use App\Http\Resources\AreaResource;
use App\Http\Resources\DocumentResource;
use App\Models\Area;
use App\Models\FileLink;
use App\Models\Group;
use App\Models\Project;
use App\Models\User;
use App\Support\SelectOptions;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Config;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Módulo "Documentos" del menú principal (bloque W): todos los documentos que la
 * persona puede ver (de sus proyectos y de las áreas de documentos de la empresa).
 */
class CompanyDocumentController extends Controller
{
    /**
     * Qué hace (simple):
     * - Muestra la lista de documentos con filtros (empresa, proyecto, carpeta y nombre)
     *   y a la izquierda las áreas de la empresa con sus carpetas y los proyectos.
     *
     * Paso a paso:
     * - Exige files.view.
     * - Empresa: el super-administrador puede filtrar por una; los demás solo ven la suya
     *   (lo garantizan visibleTo() y el CompanyScope).
     * - Documentos: FileLink::visibleTo() + filtros, más nuevos primero, paginados.
     * - Áreas de la empresa visibles (con carpetas y accesos) y proyectos visibles.
     * - Opciones para administrar áreas (teams y personas) solo si puede administrar.
     *
     * Parámetros:
     * - $request: filtros (company, project, folder, search).
     * - $actor: usuario logueado.
     *
     * Retorna:
     * - Response: página documents/Company.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /documents (menú principal).
     *
     * A quién llama este método y para qué:
     * - FileLink::visibleTo(), Area::companyAreasVisibleTo(), Project::visibleTo(),
     *   SelectOptions, DocumentResource, AreaResource.
     */
    public function index(DocumentFilterRequest $request, #[CurrentUser] User $actor): Response
    {
        abort_unless($actor->can('files.view'), 403);

        $companyId = $actor->isPlatformUser() && $request->filled('company') ? $request->integer('company') : null;
        $groupAlias = (new Group)->getMorphClass();

        $documents = FileLink::query()
            ->visibleTo($actor, $companyId)
            ->when($request->filled('project'), fn (Builder $query) => $query->where('id_project', $request->integer('project')))
            ->when($request->filled('folder'), fn (Builder $query) => $query->where('model_name', $groupAlias)->where('id_model', $request->integer('folder')))
            ->when($request->filled('search'), fn (Builder $query) => $query->whereHas('file', fn (Builder $files) => $files->search($request->string('search')->toString(), ['name'])))
            ->with(['file', 'owner'])
            ->latest('id')
            ->paginate(Config::integer('arena.per_page'))
            ->withQueryString();

        $areas = Area::query()->companyAreasVisibleTo($actor)
            ->when($companyId !== null, fn (Builder $query) => $query->where('id_company', $companyId))
            ->with(['groups', 'teams:id', 'users:id'])
            ->orderBy('name')
            ->get();

        $projects = Project::query()->visibleTo($actor)
            ->when($companyId !== null, fn (Builder $query) => $query->where('id_company', $companyId))
            ->with(['areas' => fn ($query) => $query->where('type', AreaType::Document)->with('groups')])
            ->orderBy('name')
            ->get(['id', 'name', 'id_company']);

        $canManage = $actor->can('documents.view-all') && $actor->can('areas.create');

        return Inertia::render('documents/Company', [
            'documents' => DocumentResource::collection($documents),
            'areas' => AreaResource::collection($areas),
            'projects' => $projects->toBase()->map(fn (Project $project): array => $this->projectRow($project))->all(),
            'filters' => $request->validated(),
            'canManage' => $canManage,
            'companyOptions' => fn () => SelectOptions::companies($actor),
            'teamOptions' => fn () => $canManage ? SelectOptions::teams() : [],
            'userOptions' => fn () => $canManage ? SelectOptions::users($actor) : [],
        ]);
    }

    /**
     * Qué hace (simple):
     * - Arma la fila de un proyecto para el panel izquierdo: nombre y sus carpetas de
     *   documentos ("Área / Carpeta").
     *
     * Paso a paso:
     * - Recorre sus áreas de documentos (ya cargadas) y sus grupos.
     *
     * Parámetros:
     * - $project: proyecto con areas.groups cargados.
     *
     * Retorna:
     * - array{id, name, company_id, folders}.
     *
     * Quién llama a este método y para qué:
     * - index(): prop "projects".
     *
     * A quién llama este método y para qué:
     * - Relaciones ya cargadas (sin consultas extra).
     *
     * @return array{id: int, name: string, company_id: int, folders: list<array{id: int, name: string}>}
     */
    private function projectRow(Project $project): array
    {
        $folders = [];

        foreach ($project->areas as $area) {
            foreach ($area->groups as $group) {
                $folders[] = ['id' => $group->id, 'name' => "{$area->name} / {$group->name}"];
            }
        }

        return ['id' => $project->id, 'name' => $project->name, 'company_id' => $project->id_company, 'folders' => $folders];
    }
}
