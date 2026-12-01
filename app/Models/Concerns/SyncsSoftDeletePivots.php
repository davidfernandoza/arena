<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Date;

/**
 * Vincula y desvincula registros en tablas pivote que tienen soft delete
 * (user_in_team, project_has_team, group_has_task...). Nunca duplica filas:
 * si el vínculo existía y fue borrado, lo restaura. Cada cambio de vínculos queda en la
 * auditoría (un solo punto para todo el sistema): el modelo debe usar RecordsActivity.
 *
 * Las relaciones deben declararse con ->withTimestamps()->wherePivotNull('deleted_at').
 */
trait SyncsSoftDeletePivots
{
    /**
     * Qué hace (simple):
     * - Agrega vínculos sin crear filas repetidas. Si el vínculo existía pero estaba
     *   borrado (soft delete), lo vuelve a activar.
     *
     * Paso a paso:
     * - Limpia los ids (sin repetidos).
     * - Busca en la tabla pivote los vínculos que ya existen (activos o borrados).
     * - Restaura los borrados (deleted_at = null) y les aplica $attributes.
     * - Inserta solo los ids que no existían.
     * - Registra en la auditoría los agregados/restaurados.
     *
     * Parámetros:
     * - $relation: relación belongsToMany del modelo (ej. $team->users()).
     * - $ids: ids del otro lado a vincular. Vacío = no hace nada.
     * - $attributes: columnas extra del pivote (ej. is_responsible). Opcional.
     *
     * Retorna:
     * - void: guarda los vínculos en la base de datos.
     *
     * Quién llama a este método y para qué:
     * - syncPivot(), AddTaskToGroups, Task::syncLinkedUsers().
     *
     * A quién llama este método y para qué:
     * - pivotQuery(), BelongsToMany::attach(), recordPivotChange().
     *
     * @param  BelongsToMany<*, *>  $relation
     * @param  array<int, int|string>  $ids
     * @param  array<string, mixed>  $attributes
     */
    public function attachWithoutDuplicating(BelongsToMany $relation, array $ids, array $attributes = []): void
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        if ($ids === []) {
            return;
        }

        $relatedKey = $relation->getRelatedPivotKeyName();

        $existing = $this->pivotQuery($relation)
            ->whereIn($relatedKey, $ids)
            ->get([$relatedKey, 'deleted_at']);

        $trashed = $existing->whereNotNull('deleted_at')->pluck($relatedKey)->map(fn (mixed $id): int => (int) $id)->all();

        if ($trashed !== []) {
            $this->pivotQuery($relation)
                ->whereIn($relatedKey, $trashed)
                ->update([...$attributes, 'deleted_at' => null, 'updated_at' => Date::now()]);
        }

        $existingIds = $existing->pluck($relatedKey)->map(fn (mixed $id): int => (int) $id)->all();
        $new = array_values(array_diff($ids, $existingIds));

        if ($new !== []) {
            $relation->attach($new, $attributes);
        }

        $this->recordPivotChange($relation, [...$trashed, ...$new], []);
    }

    /**
     * Qué hace (simple):
     * - Quita vínculos con soft delete (la fila queda marcada como borrada, no se elimina).
     *
     * Paso a paso:
     * - Busca cuáles de los ids están activos.
     * - Les pone deleted_at = ahora.
     * - Registra en la auditoría los quitados.
     *
     * Parámetros:
     * - $relation: relación belongsToMany del modelo.
     * - $ids: ids del otro lado a desvincular.
     *
     * Retorna:
     * - void.
     *
     * Quién llama a este método y para qué:
     * - syncPivot(), SaveTaskRelations (grupos), CloseSprint (sacar tareas del sprint),
     *   Task::syncLinkedUsers().
     *
     * A quién llama este método y para qué:
     * - pivotQuery(), recordPivotChange().
     *
     * @param  BelongsToMany<*, *>  $relation
     * @param  array<int, int|string>  $ids
     */
    public function softDetach(BelongsToMany $relation, array $ids): void
    {
        $ids = array_map('intval', $ids);
        $relatedKey = $relation->getRelatedPivotKeyName();

        $active = $this->pivotQuery($relation)->whereNull('deleted_at')->whereIn($relatedKey, $ids)
            ->pluck($relatedKey)->map(fn (mixed $id): int => (int) $id)->all();

        if ($active === []) {
            return;
        }

        $this->pivotQuery($relation)->whereNull('deleted_at')->whereIn($relatedKey, $active)->update(['deleted_at' => Date::now()]);

        $this->recordPivotChange($relation, [], $active);
    }

    /**
     * Qué hace (simple):
     * - Deja vinculados exactamente los ids recibidos: agrega los nuevos y quita (soft
     *   delete) los que ya no vienen.
     *
     * Paso a paso:
     * - Busca los vínculos activos actuales y quita los que no están en $ids.
     * - Agrega/restaura los de $ids con attachWithoutDuplicating().
     *
     * Parámetros:
     * - $relation: relación belongsToMany del modelo (ej. $team->users()).
     * - $ids: ids que deben quedar vinculados. Vacío = desvincula todos.
     *
     * Retorna:
     * - void: actualiza la tabla pivote.
     *
     * Quién llama a este método y para qué:
     * - Controladores de teams, usuarios, proyectos, tareas, comentarios y formularios.
     *
     * A quién llama este método y para qué:
     * - softDetach() y attachWithoutDuplicating().
     *
     * @param  BelongsToMany<*, *>  $relation
     * @param  array<int, int|string>  $ids
     */
    public function syncPivot(BelongsToMany $relation, array $ids): void
    {
        $ids = array_map('intval', $ids);
        $relatedKey = $relation->getRelatedPivotKeyName();

        $remove = $this->pivotQuery($relation)->whereNull('deleted_at')
            ->when($ids !== [], fn (Builder $query) => $query->whereNotIn($relatedKey, $ids))
            ->pluck($relatedKey)->all();

        $this->softDetach($relation, $remove);
        $this->attachWithoutDuplicating($relation, $ids);
    }

    /**
     * Qué hace (simple):
     * - Arma una consulta a la tabla pivote solo con las filas de este registro,
     *   incluidas las borradas.
     *
     * Paso a paso:
     * - Toma la tabla pivote cruda (sin filtros de la relación).
     * - Filtra por la llave de este modelo (ej. id_team = 5).
     *
     * Parámetros:
     * - $relation: relación belongsToMany de la que sale la tabla pivote.
     *
     * Retorna:
     * - Builder: consulta sobre la tabla pivote.
     *
     * Quién llama a este método y para qué:
     * - Métodos de este trait y Task::syncLinkedUsers().
     *
     * A quién llama este método y para qué:
     * - BelongsToMany::newPivotStatement(): tabla pivote sin filtros.
     *
     * @param  BelongsToMany<*, *>  $relation
     */
    protected function pivotQuery(BelongsToMany $relation): Builder
    {
        return $relation->newPivotStatement()
            ->where($relation->getForeignPivotKeyName(), $relation->getParent()->getKey());
    }

    /**
     * Manda el cambio de vínculos a la auditoría.
     *
     * @param  BelongsToMany<*, *>  $relation
     * @param  array<int, int>  $attached
     * @param  array<int, int>  $detached
     */
    private function recordPivotChange(BelongsToMany $relation, array $attached, array $detached): void
    {
        $this->logRelationChange($relation->getRelationName(), $attached, $detached);
    }

    /**
     * Lo implementa el trait RecordsActivity.
     *
     * @param  array<int, int>  $attached
     * @param  array<int, int>  $detached
     */
    abstract public function logRelationChange(string $relation, array $attached, array $detached): void;
}
