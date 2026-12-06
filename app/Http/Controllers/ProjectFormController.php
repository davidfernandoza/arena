<?php

namespace App\Http\Controllers;

use App\Enums\FormType;
use App\Http\Resources\FormResource;
use App\Http\Resources\ProjectResource;
use App\Models\Form;
use App\Models\Project;
use App\Models\User;
use App\Support\SelectOptions;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pestaña "Formularios" de un proyecto (bloque U): los formularios cuyo grupo destino
 * es de ese proyecto. Crear y editar usan las rutas de siempre (FormController).
 */
class ProjectFormController extends Controller
{
    /**
     * Qué hace (simple):
     * - Muestra los formularios que crean tareas en este proyecto, con botón para crear
     *   uno nuevo que ya apunta a un grupo del proyecto.
     *
     * Paso a paso:
     * - Revisa que vea el proyecto (ProjectPolicy::view) y los formularios (forms.view).
     * - Busca formularios cuyo grupo destino esté en un área del proyecto; búsqueda y
     *   paginación como en la lista general.
     * - Envía opciones del formulario de configuración limitadas a este proyecto: sus
     *   grupos, sus estados y las personas de su empresa.
     * - Si quien entra es de plataforma, manda la empresa del proyecto para que el
     *   formulario nuevo quede en esa empresa (no se elige en esta pestaña).
     *
     * Parámetros:
     * - $request: "search" y "page".
     * - $project: proyecto de la ruta.
     * - $actor: usuario logueado.
     *
     * Retorna:
     * - Response: página projects/Forms.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /projects/{project}/forms (pestaña del proyecto).
     *
     * A quién llama este método y para qué:
     * - Project::groups(): grupos del proyecto. SelectOptions: opciones filtradas.
     * - FormResource / ProjectResource: datos para la página.
     */
    public function index(Request $request, Project $project, #[CurrentUser] User $actor): Response
    {
        Gate::authorize('view', $project);
        Gate::authorize('viewAny', Form::class);

        $forms = Form::query()
            ->whereIn('id_group', $project->groups()->select('groups.id'))
            ->search($request->string('search')->toString(), ['name'])
            ->latest('id')
            ->paginate(Config::integer('arena.per_page'))
            ->withQueryString();

        return Inertia::render('projects/Forms', [
            'project' => new ProjectResource($project),
            'forms' => FormResource::collection($forms),
            'fixedCompanyId' => $actor->isPlatformUser() ? $project->id_company : null,
            'groupOptions' => fn () => SelectOptions::groups($project->id),
            'statusOptions' => fn () => SelectOptions::statuses($project->id),
            'userOptions' => fn () => array_values(array_filter(
                SelectOptions::users($actor),
                fn (array $user): bool => $user['company_id'] === $project->id_company,
            )),
            'formTypes' => fn () => FormType::options(),
        ]);
    }
}
