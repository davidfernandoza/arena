<?php

namespace App\Actions\Comments;

use App\Models\Comment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Date;

class RecordCommentViews
{
    /**
     * Qué hace (simple):
     * - Registra que el usuario vio los comentarios de una tarea (log de "visto"), sin
     *   repetir los que ya había visto. Los comentarios propios no se registran.
     *
     * Paso a paso:
     * - Busca los comentarios de la tarea que no son del usuario.
     * - Busca cuáles ya tienen registro de visto de ese usuario.
     * - Inserta de una vez solo los que faltan (created_at = cuándo los vio).
     *
     * Parámetros:
     * - $task: tarea abierta.
     * - $user: quien la abrió.
     *
     * Retorna:
     * - void: inserta en comment_views.
     *
     * Quién llama a este método y para qué:
     * - TaskController::index() cuando se abre una tarea (?task=ID).
     *
     * A quién llama este método y para qué:
     * - Comment::viewers() (tabla comment_views) con una inserción masiva.
     */
    public function handle(Task $task, User $user): void
    {
        $commentIds = Comment::query()
            ->where('id_task', $task->id)
            ->where('id_user', '!=', $user->id)
            ->pluck('id')
            ->all();

        if ($commentIds === []) {
            return;
        }

        $views = (new Comment)->viewers()->newPivotStatement();

        $seen = (clone $views)
            ->where('id_user', $user->id)
            ->whereIn('id_comment', $commentIds)
            ->whereNull('deleted_at')
            ->pluck('id_comment')
            ->all();

        $now = Date::now();
        $rows = array_map(fn (int $id): array => [
            'id_comment' => $id,
            'id_user' => $user->id,
            'created_at' => $now,
            'updated_at' => $now,
        ], array_values(array_diff($commentIds, $seen)));

        if ($rows !== []) {
            $views->insert($rows);
        }
    }
}
