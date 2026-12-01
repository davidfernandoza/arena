<?php

namespace App\Http\Controllers;

use App\Enums\AreaType;
use App\Http\Requests\DocumentFilterRequest;
use App\Http\Resources\AreaResource;
use App\Http\Resources\DocumentResource;
use App\Http\Resources\ProjectResource;
use App\Models\FileLink;
use App\Models\Group;
use App\Models\Project;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Módulo Documentos: todos los archivos de un proyecto (de tareas, comentarios y
 * carpetas) y las carpetas de las áreas de documentos.
 */
class DocumentController extends Controller
{
    /**
     * Qué hace (simple):
     * - Lista los documentos del proyecto que el usuario puede ver, con filtros por
     *   carpeta, origen y nombre, y muestra las carpetas para navegar y subir.
     *
     * Paso a paso:
     * - Revisa que vea el proyecto y tenga files.view.
     * - Filtra vínculos con FileLink::visibleInProject() (tareas y comentarios solo si los ve).
     * - Aplica filtros y pagina (más nuevos primero).
     * - Envía las áreas de documentos con sus carpetas.
     *
     * Parámetros:
     * - $request: filtros (folder, origin, search).
     * - $project: proyecto de la ruta.
     * - $actor: usuario logueado.
     *
     * Retorna:
     * - Response: página documents/Index.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /projects/{project}/documents.
     *
     * A quién llama este método y para qué:
     * - FileLink::visibleInProject(), DocumentResource, AreaResource.
     */
    public function index(DocumentFilterRequest $request, Project $project, #[CurrentUser] User $actor): Response
    {
        Gate::authorize('view', $project);
        abort_unless($actor->can('files.view'), 403);

        $groupAlias = (new Group)->getMorphClass();

        $documents = FileLink::query()
            ->visibleInProject($project, $actor)
            ->when($request->filled('folder'), fn (Builder $query) => $query->where('model_name', $groupAlias)->where('id_model', $request->integer('folder')))
            ->when($request->filled('origin'), fn (Builder $query) => $query->where('model_name', $request->string('origin')->toString()))
            ->when($request->filled('search'), fn (Builder $query) => $query->whereHas('file', fn (Builder $files) => $files->search($request->string('search')->toString(), ['name'])))
            ->with(['file', 'owner'])
            ->latest('id')
            ->paginate(Config::integer('arena.per_page'))
            ->withQueryString();

        return Inertia::render('documents/Index', [
            'project' => new ProjectResource($project),
            'documents' => DocumentResource::collection($documents),
            'folders' => AreaResource::collection($project->areas()->where('type', AreaType::Document)->with('groups')->get()),
            'filters' => $request->validated(),
        ]);
    }
}
