<?php

namespace App\Models\Concerns;

use App\Models\File;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Archivos adjuntos de un modelo vía la tabla polimórfica model_has_file
 * (id_model + model_name + id_project).
 *
 * Usa belongsToMany y no morphToMany porque en Laravel morphToMany siempre usa la
 * columna {nombre}_type y esta tabla usa model_name. withPivotValue() filtra por el alias
 * del morph map Y lo escribe solo al adjuntar.
 *
 * El modelo debe implementar App\Models\Contracts\FileOwner.
 */
trait HasFiles
{
    /**
     * Qué hace (simple):
     * - Devuelve los archivos adjuntos a este registro.
     *
     * Paso a paso:
     * - Cruza model_has_file por id_model y model_name (alias del morph map, ej. "task").
     * - Ignora vínculos borrados e incluye id_project del vínculo.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - BelongsToMany<File>.
     *
     * Quién llama a este método y para qué:
     * - attachFile(), Resources de tareas/comentarios y el módulo de Documentos.
     *
     * A quién llama este método y para qué:
     * - Model::belongsToMany() y getMorphClass().
     *
     * @return BelongsToMany<File, $this>
     */
    public function files(): BelongsToMany
    {
        return $this->belongsToMany(File::class, 'model_has_file', 'id_model', 'id_file')
            ->withPivotValue('model_name', $this->getMorphClass())
            ->withPivot('id_project')
            ->withTimestamps()
            ->wherePivotNull('deleted_at')
            ->oldest('files.id');
    }

    /**
     * Qué hace (simple):
     * - Adjunta un archivo ya guardado a este registro, anotando su proyecto.
     *
     * Paso a paso:
     * - Inserta en model_has_file con id_project = projectId() del dueño (model_name lo
     *   pone withPivotValue).
     *
     * Parámetros:
     * - $file: archivo ya creado.
     *
     * Retorna:
     * - void.
     *
     * Quién llama a este método y para qué:
     * - StoreFiles (subidas desde tareas, comentarios, carpetas y formularios).
     *
     * A quién llama este método y para qué:
     * - files()->attach().
     */
    public function attachFile(File $file): void
    {
        $this->files()->attach($file->id, ['id_project' => $this->projectId()]);
    }
}
