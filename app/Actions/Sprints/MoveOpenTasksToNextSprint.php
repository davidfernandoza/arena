<?php

namespace App\Actions\Sprints;

use App\Actions\Tasks\AddTaskToGroups;
use App\Models\Group;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Botón "Pasar al siguiente sprint" (bloque 0.4): la única acción que mueve tareas
 * entre sprints. Cerrar un sprint (a mano o con el cron) ya no las mueve.
 */
class MoveOpenTasksToNextSprint
{
    public function __construct(private AddTaskToGroups $addTaskToGroups) {}

    /**
     * Qué hace (simple):
     * - Pasa las tareas sin cerrar de un sprint ya cerrado al sprint actual del área.
     *
     * Paso a paso:
     * - Busca el sprint actual (el de mayor número) del área del sprint dado.
     * - Si el sprint dado es el actual (no ha concluido), no hace nada.
     * - Por cada tarea del sprint cuyo estado no es cerrado: quita el vínculo con el
     *   sprint viejo (soft delete) y la pone en el actual con AddTaskToGroups (también
     *   en sus grupos dependientes, ej. Backlog). Todo en una transacción.
     *
     * Parámetros:
     * - $sprint: sprint ya cerrado (cualquiera, no solo el último cerrado).
     *
     * Retorna:
     * - int: cuántas tareas se movieron (0 si no había o si el sprint es el actual).
     *
     * Quién llama a este método y para qué:
     * - AreaController::moveOpenTasks() (botón "Pasar al siguiente sprint").
     *
     * A quién llama este método y para qué:
     * - Task::softDetach(): saca la tarea del sprint viejo.
     * - AddTaskToGroups::handle(): la pone en el sprint actual.
     */
    public function handle(Group $sprint): int
    {
        return DB::transaction(function () use ($sprint): int {
            $current = Group::query()
                ->where('id_area', $sprint->id_area)
                ->whereNotNull('sprint_number')
                ->orderByDesc('sprint_number')
                ->lockForUpdate()
                ->first();

            if ($current === null || $current->id === $sprint->id) {
                return 0;
            }

            $tasks = $sprint->tasks()
                ->whereHas('status', fn (Builder $status) => $status->where('is_closed', false))
                ->get();

            foreach ($tasks as $task) {
                $task->softDetach($task->groups(), [$sprint->id]);
                $this->addTaskToGroups->handle($task, [$current->id]);
            }

            return $tasks->count();
        });
    }
}
