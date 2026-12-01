<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Vínculo archivo ↔ dueño (tabla model_has_file). Se usa para listar los documentos de
 * un proyecto con su origen; para adjuntar se usa el trait HasFiles del dueño.
 *
 * @property int $id
 * @property int $id_file
 * @property int|null $id_project
 * @property int $id_model
 * @property string $model_name
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
class FileLink extends Model
{
    use SoftDeletes;

    protected $table = 'model_has_file';

    /**
     * @return BelongsTo<File, $this>
     */
    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class, 'id_file');
    }

    /**
     * Dueño del archivo (tarea, comentario, carpeta...). morphTo sí permite nombres de
     * columna propios: tipo = model_name, id = id_model.
     *
     * @return MorphTo<Model, $this>
     */
    public function owner(): MorphTo
    {
        return $this->morphTo('owner', 'model_name', 'id_model');
    }

    /**
     * Qué hace (simple):
     * - Filtra los documentos de un proyecto que el usuario puede ver.
     *
     * Paso a paso:
     * - Solo vínculos del proyecto.
     * - Carpetas: visibles si ve el proyecto (lo revisa el controlador antes).
     * - Tareas: solo si ve la tarea (Task::visibleTo).
     * - Comentarios: solo si ve la tarea del comentario.
     *
     * Parámetros:
     * - $query: consulta de vínculos.
     * - $project: proyecto.
     * - $user: quien consulta.
     *
     * Retorna:
     * - void: modifica la consulta.
     *
     * Quién llama a este método y para qué:
     * - DocumentController::index().
     *
     * A quién llama este método y para qué:
     * - Task::visibleTo() como subconsulta.
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisibleInProject(Builder $query, Project $project, User $user): void
    {
        $visibleTasks = Task::query()->visibleTo($user)->where('id_project', $project->id)->select('id');
        $visibleComments = Comment::query()->whereIn('id_task', $visibleTasks)->select('id');

        $query->where('id_project', $project->id)
            ->whereHas('file')
            ->where(function (Builder $query) use ($visibleTasks, $visibleComments): void {
                $query->where('model_name', (new Group)->getMorphClass())
                    ->orWhere(fn (Builder $q) => $q->where('model_name', (new Task)->getMorphClass())->whereIn('id_model', $visibleTasks))
                    ->orWhere(fn (Builder $q) => $q->where('model_name', (new Comment)->getMorphClass())->whereIn('id_model', $visibleComments));
            });
    }
}
