<?php

namespace App\Http\Controllers;

use App\Http\Requests\StatusRequest;
use App\Models\Project;
use App\Models\Status;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Estados de un proyecto (rutas /projects/{project}/statuses).
 */
class StatusController extends Controller
{
    public function store(StatusRequest $request, Project $project): RedirectResponse
    {
        $project->statuses()->create($request->validated());

        return $this->backWithSuccess('Estado creado.');
    }

    public function update(StatusRequest $request, Project $project, Status $status): RedirectResponse
    {
        $status->update($request->validated());

        return $this->backWithSuccess('Estado actualizado.');
    }

    /**
     * Qué hace (simple):
     * - Elimina un estado solo si ninguna tarea lo usa y no es el último del proyecto.
     *
     * Paso a paso:
     * - Revisa el permiso status.delete y que el proyecto sea visible.
     * - Si tiene tareas o es el único estado, responde 422 con el motivo.
     * - Si no, lo elimina (soft delete).
     *
     * Parámetros:
     * - $project: proyecto de la ruta.
     * - $status: estado a eliminar (debe ser de ese proyecto).
     *
     * Retorna:
     * - RedirectResponse: vuelve con aviso.
     *
     * Quién llama a este método y para qué:
     * - Ruta DELETE /projects/{project}/statuses/{status}.
     *
     * A quién llama este método y para qué:
     * - Status::tasks() y Project::statuses(): validar antes de borrar.
     */
    public function destroy(Project $project, Status $status): RedirectResponse
    {
        Gate::authorize('delete', [Status::class, $project]);

        if ($status->tasks()->exists()) {
            throw ValidationException::withMessages(['status' => 'No se puede eliminar un estado que tiene tareas.']);
        }

        if ($project->statuses()->count() === 1) {
            throw ValidationException::withMessages(['status' => 'El proyecto debe tener al menos un estado.']);
        }

        $status->delete();

        return $this->backWithSuccess('Estado eliminado.');
    }
}
