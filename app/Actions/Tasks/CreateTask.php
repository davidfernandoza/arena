<?php

namespace App\Actions\Tasks;

use App\Actions\Notifications\NotifyProjectEvent;
use App\Enums\NotificationEvent;
use App\Models\Project;
use App\Models\Status;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateTask
{
    public function __construct(
        private SaveTaskRelations $saveTaskRelations,
        private NotifyProjectEvent $notify,
    ) {}

    /**
     * Qué hace (simple):
     * - Crea una tarea en un proyecto con su estado, sus grupos, personas, teams y
     *   dependencias. Recibe todo ya resuelto: no vuelve a buscar el proyecto con filtros
     *   de empresa (así sirve también para formularios públicos, Fase 7).
     *
     * Paso a paso:
     * - Abre una transacción.
     * - Crea la tarea con el proyecto y el estado recibidos, al final de su columna.
     * - Guarda vínculos con SaveTaskRelations; si hay creador, queda con is_creator.
     *
     * Parámetros:
     * - $project: proyecto ya autorizado.
     * - $status: estado inicial (del mismo proyecto, validado antes).
     * - $attributes: name, description, priority, start_date, end_date, hours.
     * - $relations: groups, watchers, teams, dependencies (ids validados) y responsible (id o null).
     * - $creator: opcional; null en formularios llenados por invitados u otra empresa.
     *
     * Retorna:
     * - Task: la tarea creada.
     *
     * Quién llama a este método y para qué:
     * - TaskController::store(). En Fase 7, SubmitForm.
     *
     * A quién llama este método y para qué:
     * - SaveTaskRelations::handle().
     *
     * @param  array<string, mixed>  $attributes
     * @param  array{groups?: array<int, int>, watchers?: array<int, int>, teams?: array<int, int>, dependencies?: array<int, int>, responsible?: int|null}  $relations
     */
    public function handle(Project $project, Status $status, array $attributes, array $relations, ?User $creator = null, NotificationEvent $event = NotificationEvent::TaskCreated): Task
    {
        return DB::transaction(function () use ($project, $status, $attributes, $relations, $creator, $event): Task {
            $task = new Task($attributes);
            $task->id_project = $project->id;
            $task->id_status = $status->id;
            $task->position = MoveTask::nextPosition($project->id, $status->id);
            $task->save();

            $this->saveTaskRelations->handle($task, $relations, $creator?->id);

            // Bloque A: el responsable ya recibe "tarea asignada" (SaveTaskRelations).
            $responsible = $relations['responsible'] ?? null;
            $this->notify->forTask($event, $task, [], [], $responsible === null ? [] : [(int) $responsible]);

            return $task;
        });
    }
}
