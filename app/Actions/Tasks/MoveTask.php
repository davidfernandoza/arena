<?php

namespace App\Actions\Tasks;

use App\Models\Task;
use Illuminate\Support\Facades\DB;

class MoveTask
{
    /**
     * Qué hace (simple):
     * - Mueve una tarea en el tablero: le cambia el estado (columna) y la deja en el
     *   lugar elegido, antes de otra tarea o al final de la columna.
     *
     * Paso a paso:
     * - Abre una transacción y bloquea las tareas de esa columna (evita choques si dos
     *   personas mueven a la vez).
     * - Lee el orden actual de la columna destino (todas sus tareas, no solo las visibles,
     *   así el orden es el mismo para todos).
     * - Quita la tarea de la lista y la inserta antes de $beforeId (o al final).
     * - Guarda estado y posición; renumera solo las que cambiaron de lugar.
     *
     * Parámetros:
     * - $task: tarea que se mueve.
     * - $statusId: estado (columna) destino, ya validado del mismo proyecto.
     * - $beforeId: tarea antes de la cual se suelta; null = al final.
     *
     * Retorna:
     * - void: actualiza id_status y position.
     *
     * Quién llama a este método y para qué:
     * - TaskController::move() (arrastrar en el tablero).
     *
     * A quién llama este método y para qué:
     * - Consultas a tasks con lockForUpdate().
     */
    public function handle(Task $task, int $statusId, ?int $beforeId): void
    {
        DB::transaction(function () use ($task, $statusId, $beforeId): void {
            $ids = Task::query()
                ->where('id_project', $task->id_project)
                ->where('id_status', $statusId)
                ->whereKeyNot($task->id)
                ->orderBy('position')
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('id')
                ->map(fn (mixed $id): int => (int) $id)
                ->all();

            $index = $beforeId !== null ? array_search($beforeId, $ids, true) : false;
            $index = is_int($index) ? $index : count($ids);
            array_splice($ids, $index, 0, [$task->id]);

            $current = Task::query()->whereKey($ids)->pluck('position', 'id');

            foreach ($ids as $position => $id) {
                if ($id === $task->id) {
                    $task->update(['id_status' => $statusId, 'position' => $position]);
                } elseif ((int) $current[$id] !== $position) {
                    Task::query()->whereKey($id)->update(['position' => $position]);
                }
            }
        });
    }

    /**
     * Qué hace (simple):
     * - Da la siguiente posición libre al final de una columna (para tareas nuevas o que
     *   cambian de estado desde el formulario).
     *
     * Paso a paso:
     * - Busca la mayor posición del estado en el proyecto y suma 1.
     *
     * Parámetros:
     * - $projectId: proyecto.
     * - $statusId: estado (columna).
     *
     * Retorna:
     * - int: posición al final.
     *
     * Quién llama a este método y para qué:
     * - CreateTask y TaskController::update() (si cambió el estado).
     *
     * A quién llama este método y para qué:
     * - Consulta max(position).
     */
    public static function nextPosition(int $projectId, int $statusId): int
    {
        $max = Task::query()->where('id_project', $projectId)->where('id_status', $statusId)->max('position');

        return $max === null ? 0 : (int) $max + 1;
    }
}
