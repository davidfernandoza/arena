<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Búsqueda simple por texto en varias columnas.
 */
trait Searchable
{
    /**
     * Qué hace (simple):
     * - Filtra registros cuyo texto contiene lo que el usuario escribió en el buscador.
     *
     * Paso a paso:
     * - Si el término viene vacío, no filtra.
     * - Agrupa los OR dentro de un where(...) para no romper otros filtros (ej. empresa).
     * - Busca con LIKE en cada columna; el término va enlazado (sin SQL crudo).
     *
     * Parámetros:
     * - $query: consulta en construcción.
     * - $term: texto buscado. Opcional; null o vacío = sin filtro.
     * - $columns: columnas donde buscar. Las define el código, nunca el usuario.
     *
     * Retorna:
     * - void: modifica la consulta.
     *
     * Quién llama a este método y para qué:
     * - Controladores index de cada CRUD: Model::query()->search($term, ['name']).
     *
     * A quién llama este método y para qué:
     * - Builder::orWhereLike(): arma la condición de búsqueda por columna.
     *
     * @param  Builder<static>  $query
     * @param  list<string>  $columns
     */
    public function scopeSearch(Builder $query, ?string $term, array $columns): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $query) use ($term, $columns): void {
            foreach ($columns as $column) {
                $query->orWhereLike($query->qualifyColumn($column), "%{$term}%");
            }
        });
    }
}
