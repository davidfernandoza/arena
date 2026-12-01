<?php

namespace App\Actions\Sprints;

use App\Actions\Tasks\AddTaskToGroups;
use App\Models\Area;
use App\Models\Group;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

class CloseSprint
{
    public function __construct(
        private StartSprint $startSprint,
        private AddTaskToGroups $addTaskToGroups,
    ) {}

    /**
     * Qué hace (simple):
     * - Cierra el sprint actual de un área y abre el siguiente (Sprint N → Sprint N+1),
     *   pasando las tareas que siguen abiertas al sprint nuevo. Todo o nada.
     *
     * Paso a paso:
     * - Abre una transacción y bloquea el área (si dos procesos cierran a la vez, uno espera).
     * - Busca el último sprint. Si no hay ninguno, crea el Sprint 1 y termina.
     * - Si se pidió cerrar un sprint específico y ya no es el último, no hace nada
     *   (evita crear dos sprints por doble clic o por el cron).
     * - Inicio del nuevo = fecha de cierre del actual, o ahora si se cierra antes de tiempo
     *   (en ese caso el actual queda cerrado ahora).
     * - Crea Sprint N+1 y le copia las dependencias del actual (ej. → Backlog).
     * - Por cada tarea abierta (estado no cerrado) del sprint actual: la saca de ese sprint
     *   (soft delete del vínculo) y la pone en el nuevo con AddTaskToGroups (sigue en el backlog).
     * - Si algo falla se revierte todo: no queda un sprint a medias.
     *
     * Parámetros:
     * - $area: área tipo sprint.
     * - $expectedSprintId: opcional; sprint que se quiere cerrar (el que vio el usuario o el cron).
     *
     * Retorna:
     * - Group|null: el sprint nuevo, o null si no hizo nada.
     *
     * Quién llama a este método y para qué:
     * - Comando arena:rollover-sprints (cada hora, sprints vencidos).
     * - AreaController::closeSprint() (botón "Cerrar sprint ahora").
     *
     * A quién llama este método y para qué:
     * - StartSprint::handle(): crear el sprint.
     * - Group::syncPivot(): copiar dependencias.
     * - AddTaskToGroups::handle(): pasar tareas abiertas.
     */
    public function handle(Area $area, ?int $expectedSprintId = null): ?Group
    {
        return DB::transaction(function () use ($area, $expectedSprintId): ?Group {
            Area::query()->whereKey($area->id)->lockForUpdate()->first();

            $current = $area->groups()->reorder()->whereNotNull('sprint_number')->orderByDesc('sprint_number')->first();
            $now = Date::now();

            if ($current === null) {
                return $this->startSprint->handle($area, 1, $now);
            }

            if ($expectedSprintId !== null && $current->id !== $expectedSprintId) {
                return null;
            }

            $startsAt = $current->end_date !== null && $current->end_date->lessThan($now) ? $current->end_date : $now;
            $current->update(['end_date' => $startsAt]);

            $next = $this->startSprint->handle($area, (int) $current->sprint_number + 1, $startsAt);
            $next->syncPivot($next->outGroups(), $current->outGroups()->pluck('groups.id')->all());

            $this->moveOpenTasks($current, $next);

            return $next;
        });
    }

    /**
     * Qué hace (simple):
     * - Pasa las tareas abiertas de un sprint al siguiente.
     *
     * Paso a paso:
     * - Busca tareas del sprint cuyo estado no es cerrado.
     * - Marca como borrado su vínculo con el sprint viejo.
     * - Las agrega al sprint nuevo (y a sus grupos dependientes) sin duplicar.
     *
     * Parámetros:
     * - $from: sprint que se cierra.
     * - $to: sprint nuevo.
     *
     * Retorna:
     * - void.
     *
     * Quién llama a este método y para qué:
     * - handle().
     *
     * A quién llama este método y para qué:
     * - AddTaskToGroups::handle().
     */
    private function moveOpenTasks(Group $from, Group $to): void
    {
        $tasks = $from->tasks()
            ->whereHas('status', fn (Builder $status) => $status->where('is_closed', false))
            ->get();

        if ($tasks->isEmpty()) {
            return;
        }

        foreach ($tasks as $task) {
            $task->softDetach($task->groups(), [$from->id]);
            $this->addTaskToGroups->handle($task, [$to->id]);
        }
    }
}
