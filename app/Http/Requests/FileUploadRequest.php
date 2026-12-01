<?php

namespace App\Http\Requests;

use App\Enums\AreaType;
use App\Models\Comment;
use App\Models\Contracts\FileOwner;
use App\Models\Group;
use App\Models\Project;
use App\Models\Task;
use App\Support\FileRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Subir archivos a una tarea, a un comentario (solo su autor) o a una carpeta
 * (grupo de un área de documentos) de un proyecto.
 */
class FileUploadRequest extends FormRequest
{
    private const OWNER_TYPES = ['task', 'comment', 'group'];

    private (FileOwner&Model)|null $resolvedOwner = null;

    /**
     * Qué hace (simple):
     * - Permite subir si tiene files.create y puede ver al dueño; en comentarios, además
     *   debe ser el autor.
     *
     * Paso a paso:
     * - Busca el dueño dentro del proyecto de la ruta (si no existe → 404).
     * - Revisa permiso y visibilidad.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - bool: false = 403.
     *
     * Quién llama a este método y para qué:
     * - FormRequest, antes de validar.
     *
     * A quién llama este método y para qué:
     * - owner() y FileOwner::isVisibleTo().
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null || ! $user->can('files.create')) {
            return false;
        }

        $owner = $this->owner();

        return $owner->isVisibleTo($user) && (! $owner instanceof Comment || $owner->id_user === $user->id);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'owner_type' => ['required', Rule::in(self::OWNER_TYPES)],
            'owner_id' => ['required', 'integer'],
            ...FileRules::many(required: true),
        ];
    }

    /**
     * Qué hace (simple):
     * - Busca el dueño de los archivos dentro del proyecto de la ruta.
     *
     * Paso a paso:
     * - task: tarea del proyecto.
     * - comment: comentario de una tarea del proyecto.
     * - group: carpeta de un área de documentos del proyecto.
     * - Si no existe (o es de otro proyecto) responde 404.
     *
     * Parámetros:
     * - Ninguno (lee owner_type y owner_id).
     *
     * Retorna:
     * - FileOwner&Model.
     *
     * Quién llama a este método y para qué:
     * - authorize() y FileController::store().
     *
     * A quién llama este método y para qué:
     * - Consultas a Task, Comment y Group.
     */
    public function owner(): FileOwner&Model
    {
        if ($this->resolvedOwner !== null) {
            return $this->resolvedOwner;
        }

        $project = $this->route('project');
        abort_unless($project instanceof Project, 404);
        $id = $this->integer('owner_id');

        $owner = match ($this->string('owner_type')->toString()) {
            'task' => Task::query()->where('id_project', $project->id)->find($id),
            'comment' => Comment::query()->whereHas('task', fn (Builder $tasks) => $tasks->where('id_project', $project->id))->find($id),
            'group' => Group::query()->whereHas('area', fn (Builder $areas) => $areas->where('id_project', $project->id)->where('type', AreaType::Document))->find($id),
            default => null,
        };

        abort_unless($owner instanceof FileOwner, 404);

        return $this->resolvedOwner = $owner;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['files' => 'archivos', 'files.*' => 'archivo'];
    }
}
