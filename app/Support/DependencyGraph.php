<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Recorre tablas de dependencias "in → out" con soft delete (group_dependencies,
 * task_dependencies) para saber a dónde se llega en cadena y detectar ciclos.
 */
class DependencyGraph
{
    /**
     * Qué hace (simple):
     * - Devuelve todos los ids a los que se llega siguiendo las flechas desde los ids
     *   dados (A → B → C), sin dar vueltas infinitas.
     *
     * Paso a paso:
     * - Empieza con los ids de inicio.
     * - Por cada nivel busca sus destinos activos (deleted_at nulo).
     * - Guarda los visitados y solo sigue con los nuevos.
     *
     * Parámetros:
     * - $table: tabla pivote (ej. group_dependencies).
     * - $from: columna origen (ej. id_group_in).
     * - $to: columna destino (ej. id_group_out).
     * - $start: ids de inicio.
     *
     * Retorna:
     * - array<int, int>: ids alcanzables.
     *
     * Quién llama a este método y para qué:
     * - Group::reachableFrom(): copiar tareas entre grupos.
     * - wouldCycle(): detectar ciclos en grupos y tareas.
     *
     * A quién llama este método y para qué:
     * - DB::table(): lectura por niveles del pivote.
     *
     * @param  array<int, int>  $start
     * @return array<int, int>
     */
    public static function reachable(string $table, string $from, string $to, array $start): array
    {
        $visited = [];
        $frontier = $start;

        while ($frontier !== []) {
            $next = DB::table($table)
                ->whereIn($from, $frontier)
                ->whereNull('deleted_at')
                ->pluck($to)
                ->map(fn (mixed $id): int => (int) $id)
                ->all();

            $frontier = array_values(array_diff(array_unique($next), $visited));
            $visited = [...$visited, ...$frontier];
        }

        return $visited;
    }

    /**
     * Qué hace (simple):
     * - Dice si agregar flechas $id → $targets formaría un ciclo (volver a $id).
     *
     * Paso a paso:
     * - Si algún destino es el mismo $id, hay ciclo.
     * - Si desde los destinos se puede llegar a $id, hay ciclo.
     *
     * Parámetros:
     * - $table, $from, $to: igual que reachable().
     * - $id: registro que recibe las flechas nuevas.
     * - $targets: destinos propuestos.
     *
     * Retorna:
     * - bool: true si hay ciclo.
     *
     * Quién llama a este método y para qué:
     * - Group::wouldCreateCycle() y Task::wouldCreateCycle(): validar en Form Requests.
     *
     * A quién llama este método y para qué:
     * - reachable().
     *
     * @param  array<int, int>  $targets
     */
    public static function wouldCycle(string $table, string $from, string $to, int $id, array $targets): bool
    {
        return in_array($id, $targets, true) || in_array($id, self::reachable($table, $from, $to, $targets), true);
    }
}
