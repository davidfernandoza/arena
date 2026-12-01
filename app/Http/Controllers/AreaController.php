<?php

namespace App\Http\Controllers;

use App\Actions\Sprints\CloseSprint;
use App\Actions\Sprints\StartSprint;
use App\Enums\AreaType;
use App\Http\Requests\AreaRequest;
use App\Models\Area;
use App\Models\Group;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Áreas de un proyecto (rutas /projects/{project}/areas) y cierre manual de sprints.
 */
class AreaController extends Controller
{
    /**
     * Qué hace (simple):
     * - Crea un área. Si es de sprints, crea de una vez el "Sprint 1" desde hoy.
     *
     * Paso a paso:
     * - En una transacción crea el área.
     * - Si es tipo sprint, llama a StartSprint con número 1 y fecha de hoy.
     *
     * Parámetros:
     * - $request: datos validados por AreaRequest.
     * - $project: proyecto de la ruta.
     * - $startSprint: acción que crea sprints.
     *
     * Retorna:
     * - RedirectResponse con aviso.
     *
     * Quién llama a este método y para qué:
     * - Ruta POST /projects/{project}/areas.
     *
     * A quién llama este método y para qué:
     * - StartSprint::handle().
     */
    public function store(AreaRequest $request, Project $project, StartSprint $startSprint): RedirectResponse
    {
        DB::transaction(function () use ($request, $project, $startSprint): void {
            $area = $project->areas()->create($request->validated());

            if ($area->type === AreaType::Sprint) {
                $startSprint->handle($area, 1, Date::now());
            }
        });

        return $this->backWithSuccess('Área creada.');
    }

    public function update(AreaRequest $request, Project $project, Area $area): RedirectResponse
    {
        $area->update($request->validated());

        return $this->backWithSuccess('Área actualizada.');
    }

    public function destroy(Project $project, Area $area): RedirectResponse
    {
        Gate::authorize('delete', [Area::class, $project]);

        $area->delete();

        return $this->backWithSuccess('Área eliminada.');
    }

    /**
     * Qué hace (simple):
     * - Botón "Cerrar sprint ahora": cierra el sprint indicado aunque no haya vencido y
     *   abre el siguiente con las tareas abiertas.
     *
     * Paso a paso:
     * - Revisa groups.update en el proyecto.
     * - Exige que el área sea de sprints (si no, 422).
     * - Llama a CloseSprint con el sprint que vio el usuario (doble clic no crea dos sprints).
     *
     * Parámetros:
     * - $project, $area, $group: de la ruta (scoped: el sprint es de esa área).
     * - $closeSprint: acción de cierre.
     *
     * Retorna:
     * - RedirectResponse con aviso.
     *
     * Quién llama a este método y para qué:
     * - Ruta POST /projects/{project}/areas/{area}/sprints/{group}/close.
     *
     * A quién llama este método y para qué:
     * - CloseSprint::handle().
     */
    public function closeSprint(Project $project, Area $area, Group $group, CloseSprint $closeSprint): RedirectResponse
    {
        Gate::authorize('update', [Group::class, $project]);

        if ($area->type !== AreaType::Sprint) {
            throw ValidationException::withMessages(['area' => 'Esta área no es de sprints.']);
        }

        $next = $closeSprint->handle($area, $group->id);

        return $this->backWithSuccess($next === null ? 'Ese sprint ya estaba cerrado.' : "Sprint cerrado. Empieza {$next->name}.");
    }
}
