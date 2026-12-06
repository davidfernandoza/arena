<?php

namespace App\Actions\Tasks;

use App\Actions\Notifications\NotifyProjectEvent;
use App\Enums\NotificationEvent;
use App\Models\Task;

class SaveTaskRelations
{
    public function __construct(
        private AddTaskToGroups $addTaskToGroups,
        private NotifyProjectEvent $notify,
    ) {}

    /**
     * Qué hace (simple):
     * - Guarda todo lo que se vincula a una tarea: grupos, personas, teams y dependencias.
     *
     * Paso a paso:
     * - Grupos (si vienen): quita los grupos que el usuario desmarcó y agrega los nuevos
     *   con sus copias por dependencia (AddTaskToGroups). Lo que se copió a un grupo "out"
     *   se mantiene mientras siga en un grupo "in".
     * - Personas (bloque 0.2): un solo responsable y las personas vinculadas. Si solo
     *   llega uno de los dos, el otro se conserva como estaba (edición campo por campo).
     *   El responsable nunca queda repetido como vinculado. El creador se conserva.
     * - Teams y dependencias: deja exactamente los enviados.
     *
     * Parámetros:
     * - $task: tarea ya guardada.
     * - $relations: claves opcionales groups, watchers, teams, dependencies (listas de ids)
     *   y responsible (id o null). Una clave ausente = no se toca esa relación.
     * - $creatorId: opcional; solo al crear.
     *
     * Retorna:
     * - void: actualiza los pivotes.
     *
     * Quién llama a este método y para qué:
     * - CreateTask y TaskController::update().
     *
     * A quién llama este método y para qué:
     * - AddTaskToGroups, Task::syncLinkedUsers(), Task::syncPivot(), currentPeople().
     *
     * @param  array{groups?: array<int, int>, watchers?: array<int, int>, teams?: array<int, int>, dependencies?: array<int, int>, responsible?: int|null}  $relations
     */
    public function handle(Task $task, array $relations, ?int $creatorId = null): void
    {
        if (array_key_exists('groups', $relations)) {
            $groupIds = $relations['groups'];
            $current = $task->groups()->pluck('groups.id')->all();
            $task->softDetach($task->groups(), array_diff($current, $groupIds));

            $this->addTaskToGroups->handle($task, $groupIds);
        }

        if (array_key_exists('responsible', $relations) || array_key_exists('watchers', $relations) || $creatorId !== null) {
            [$currentResponsible, $currentWatchers] = $this->currentPeople($task);

            $responsible = array_key_exists('responsible', $relations) ? $relations['responsible'] : $currentResponsible;
            $watchers = array_key_exists('watchers', $relations) ? $relations['watchers'] : $currentWatchers;
            $watchers = array_values(array_diff($watchers, $responsible === null ? [] : [$responsible]));

            $task->syncLinkedUsers($responsible === null ? [] : [$responsible], $watchers, $creatorId);

            // Bloque A: avisar al nuevo responsable (nunca a quien lo asignó).
            if ($responsible !== null && $responsible !== $currentResponsible) {
                $this->notify->forTask(NotificationEvent::TaskAssigned, $task);
            }
        }

        if (array_key_exists('teams', $relations)) {
            $task->syncPivot($task->teams(), $relations['teams']);
        }

        if (array_key_exists('dependencies', $relations)) {
            $task->syncPivot($task->dependencies(), $relations['dependencies']);
        }
    }

    /**
     * Qué hace (simple):
     * - Lee quién es hoy el responsable y quiénes son las personas vinculadas.
     *
     * Paso a paso:
     * - Recorre los vínculos activos de task_has_user.
     * - Responsable = el que tiene is_responsible. Vinculados = los demás que no son
     *   solo el creador.
     *
     * Parámetros:
     * - $task: tarea.
     *
     * Retorna:
     * - array{0: int|null, 1: array<int, int>}: [responsable, vinculados].
     *
     * Quién llama a este método y para qué:
     * - handle(): conservar lo que no llegó en la petición.
     *
     * A quién llama este método y para qué:
     * - Task::users().
     *
     * @return array{0: int|null, 1: array<int, int>}
     */
    private function currentPeople(Task $task): array
    {
        $responsible = null;
        $watchers = [];

        foreach ($task->users()->get(['users.id']) as $user) {
            if ((bool) data_get($user, 'pivot.is_responsible')) {
                $responsible = $user->id;
            } elseif (! data_get($user, 'pivot.is_creator')) {
                $watchers[] = $user->id;
            }
        }

        return [$responsible, $watchers];
    }
}
