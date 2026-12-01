<?php

namespace App\Actions\Tasks;

use App\Models\Task;

class SaveTaskRelations
{
    public function __construct(private AddTaskToGroups $addTaskToGroups) {}

    /**
     * Qué hace (simple):
     * - Guarda todo lo que se vincula a una tarea: grupos, personas, teams y dependencias.
     *
     * Paso a paso:
     * - Grupos (si vienen): quita los grupos que el usuario desmarcó y agrega los nuevos
     *   con sus copias por dependencia (AddTaskToGroups). Lo que se copió a un grupo "out"
     *   se mantiene mientras siga en un grupo "in".
     * - Personas: responsables y vinculados (el creador se conserva).
     * - Teams y dependencias: deja exactamente los enviados.
     *
     * Parámetros:
     * - $task: tarea ya guardada.
     * - $relations: arrays de ids con claves opcionales groups, responsibles, watchers,
     *   teams, dependencies. Una clave ausente = no se toca esa relación.
     * - $creatorId: opcional; solo al crear.
     *
     * Retorna:
     * - void: actualiza los pivotes.
     *
     * Quién llama a este método y para qué:
     * - CreateTask y TaskController::update().
     *
     * A quién llama este método y para qué:
     * - AddTaskToGroups, Task::syncLinkedUsers(), Task::syncPivot().
     *
     * @param  array<string, array<int, int>>  $relations
     */
    public function handle(Task $task, array $relations, ?int $creatorId = null): void
    {
        if (array_key_exists('groups', $relations)) {
            $groupIds = $relations['groups'];
            $current = $task->groups()->pluck('groups.id')->all();
            $task->softDetach($task->groups(), array_diff($current, $groupIds));

            $this->addTaskToGroups->handle($task, $groupIds);
        }

        if (array_key_exists('responsibles', $relations) || array_key_exists('watchers', $relations) || $creatorId !== null) {
            $task->syncLinkedUsers($relations['responsibles'] ?? [], $relations['watchers'] ?? [], $creatorId);
        }

        if (array_key_exists('teams', $relations)) {
            $task->syncPivot($task->teams(), $relations['teams']);
        }

        if (array_key_exists('dependencies', $relations)) {
            $task->syncPivot($task->dependencies(), $relations['dependencies']);
        }
    }
}
