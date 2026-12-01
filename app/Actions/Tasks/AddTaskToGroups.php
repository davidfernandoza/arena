<?php

namespace App\Actions\Tasks;

use App\Models\Group;
use App\Models\Task;

class AddTaskToGroups
{
    /**
     * Qué hace (simple):
     * - Pone una tarea en uno o varios grupos y, siguiendo las dependencias, también en
     *   los grupos "out" (ej. lo que entra al sprint queda registrado en el backlog).
     *   Solo agrega: nunca quita la tarea de ningún grupo.
     *
     * Paso a paso:
     * - Calcula todos los grupos alcanzables desde los grupos dados (en cadena, sin ciclos).
     * - Vincula la tarea a todos, restaurando vínculos borrados en vez de duplicarlos.
     *
     * Parámetros:
     * - $task: tarea a ubicar.
     * - $groupIds: grupos destino directos.
     *
     * Retorna:
     * - void: actualiza group_has_task.
     *
     * Quién llama a este método y para qué:
     * - SaveTaskRelations (crear/editar tarea). En Fase 4 lo usará el cierre de sprints y
     *   en Fase 7 el envío de formularios.
     *
     * A quién llama este método y para qué:
     * - Group::reachableFrom(): grupos out en cadena.
     * - Task::attachWithoutDuplicating(): vincular sin duplicar.
     *
     * @param  array<int, int>  $groupIds
     */
    public function handle(Task $task, array $groupIds): void
    {
        if ($groupIds === []) {
            return;
        }

        $task->attachWithoutDuplicating($task->groups(), [...$groupIds, ...Group::reachableFrom($groupIds)]);
    }
}
