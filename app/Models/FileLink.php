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

    /**
     * Qué hace (simple):
     * - Filtra TODOS los documentos que una persona puede ver (módulo Documentos del menú
     *   principal, bloque W): los de sus proyectos y los de las áreas de la empresa.
     *
     * Paso a paso:
     * - Proyectos: los de Project::visibleTo() (opcionalmente de una empresa).
     *   - Carpetas del proyecto: si ve el proyecto.
     *   - Tareas y comentarios: solo si ve la tarea (misma regla que visibleInProject).
     * - Empresa: carpetas de áreas que pasan Area::scopeCompanyAreasVisibleTo().
     * - Solo vínculos cuyo archivo existe (no borrado).
     *
     * Parámetros:
     * - $query: consulta de vínculos.
     * - $user: quien consulta.
     * - $companyId: si viene, solo documentos de esa empresa (filtro del super-administrador).
     *
     * Retorna:
     * - void: modifica la consulta.
     *
     * Quién llama a este método y para qué:
     * - CompanyDocumentController::index().
     *
     * A quién llama este método y para qué:
     * - Project::visibleTo(), Task::visibleTo(), Area::companyAreasVisibleTo() como subconsultas.
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user, ?int $companyId = null): void
    {
        $projects = Project::query()->visibleTo($user)
            ->when($companyId !== null, fn (Builder $projects) => $projects->where('id_company', $companyId))
            ->select('id');
        $visibleTasks = Task::query()->visibleTo($user)->whereIn('id_project', $projects)->select('id');
        $visibleComments = Comment::query()->whereIn('id_task', $visibleTasks)->select('id');
        $companyFolders = Group::query()
            ->whereIn('id_area', Area::query()->companyAreasVisibleTo($user)
                ->when($companyId !== null, fn (Builder $areas) => $areas->where('id_company', $companyId))
                ->select('id'))
            ->select('id');
        $groupAlias = (new Group)->getMorphClass();

        $query->whereHas('file')
            ->where(function (Builder $query) use ($projects, $visibleTasks, $visibleComments, $companyFolders, $groupAlias): void {
                $query->where(fn (Builder $q) => $q->where('model_name', $groupAlias)->whereIn('id_project', $projects))
                    ->orWhere(fn (Builder $q) => $q->where('model_name', $groupAlias)->whereNull('id_project')->whereIn('id_model', $companyFolders))
                    ->orWhere(fn (Builder $q) => $q->where('model_name', (new Task)->getMorphClass())->whereIn('id_model', $visibleTasks))
                    ->orWhere(fn (Builder $q) => $q->where('model_name', (new Comment)->getMorphClass())->whereIn('id_model', $visibleComments));
            });
    }
}
