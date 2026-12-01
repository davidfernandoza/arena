<?php

namespace App\Models;

use App\Models\Concerns\HasFiles;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\SyncsSoftDeletePivots;
use App\Models\Contracts\FileOwner;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Comentario de una tarea. id_user = autor. id_comment_response = comentario al que
 * responde (un solo nivel, como ClickUp).
 *
 * @property int $id
 * @property int $id_user
 * @property int $id_task
 * @property int|null $id_comment_response
 * @property string $comment
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['id_user', 'id_task', 'id_comment_response', 'comment'])]
class Comment extends Model implements FileOwner
{
    use HasFiles, RecordsActivity, SoftDeletes, SyncsSoftDeletePivots;

    /**
     * Proyecto del registro (para model_has_file.id_project). Ver FileOwner.
     */
    public function projectId(): int
    {
        return (int) Task::withTrashed()->whereKey($this->id_task)->value('id_project');
    }

    /**
     * Nombre visible de dónde viene un archivo. Ver FileOwner.
     */
    public function fileOwnerLabel(): string
    {
        return 'Comentario en: '.(Task::withTrashed()->whereKey($this->id_task)->value('name') ?? '');
    }

    /**
     * Un comentario se ve si se ve su tarea. Ver FileOwner.
     */
    public function isVisibleTo(User $user): bool
    {
        $task = Task::query()->find($this->id_task);

        return $task !== null && $task->isVisibleTo($user);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'id_task');
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'id_comment_response')->oldest('id');
    }

    /**
     * Qué hace (simple):
     * - Devuelve las personas etiquetadas (@) en el comentario.
     *
     * Paso a paso:
     * - Cruza comment_has_user ignorando vínculos borrados.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - BelongsToMany<User>.
     *
     * Quién llama a este método y para qué:
     * - CommentController (guardar menciones) y CommentResource (mostrarlas).
     *
     * A quién llama este método y para qué:
     * - Model::belongsToMany().
     *
     * @return BelongsToMany<User, $this>
     */
    public function mentions(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'comment_has_user', 'id_comment', 'id_user')
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }

    /**
     * Qué hace (simple):
     * - Devuelve quiénes ya vieron el comentario (log de visto) y cuándo (created_at del pivote).
     *
     * Paso a paso:
     * - Cruza comment_views ignorando registros borrados.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - BelongsToMany<User> con timestamps del pivote.
     *
     * Quién llama a este método y para qué:
     * - RecordCommentViews (registrar) y CommentResource ("visto por").
     *
     * A quién llama este método y para qué:
     * - Model::belongsToMany().
     *
     * @return BelongsToMany<User, $this>
     */
    public function viewers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'comment_views', 'id_comment', 'id_user')
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }
}
