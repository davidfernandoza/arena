<?php

namespace App\Http\Controllers;

use App\Actions\Files\StoreFiles;
use App\Actions\Notifications\NotifyProjectEvent;
use App\Enums\NotificationEvent;
use App\Http\Requests\CommentRequest;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Comentarios de una tarea (rutas /projects/{project}/tasks/{task}/comments).
 * Se muestran dentro del panel de la tarea (TaskController::index con ?task=ID).
 */
class CommentController extends Controller
{
    /**
     * Qué hace (simple):
     * - Publica un comentario (o una respuesta) con sus menciones.
     *
     * Paso a paso:
     * - CommentRequest valida permiso, un solo nivel de respuesta y menciones permitidas.
     * - En una transacción crea el comentario con el autor logueado y guarda menciones.
     * - Guarda los archivos adjuntos (si vienen) con StoreFiles.
     *
     * Parámetros:
     * - $request, $project, $task: de la ruta (la tarea es del proyecto).
     * - $actor: autor.
     *
     * Retorna:
     * - RedirectResponse: vuelve a la tarea abierta.
     *
     * Quién llama a este método y para qué:
     * - Ruta POST /projects/{project}/tasks/{task}/comments.
     *
     * A quién llama este método y para qué:
     * - Comment::syncPivot(): menciones sin duplicar.
     * - StoreFiles::handle(): adjuntos del comentario.
     */
    public function store(CommentRequest $request, Project $project, Task $task, #[CurrentUser] User $actor, StoreFiles $storeFiles, NotifyProjectEvent $notify): RedirectResponse
    {
        $comment = DB::transaction(function () use ($request, $task, $actor): Comment {
            $comment = Comment::create([
                'id_user' => $actor->id,
                'id_task' => $task->id,
                'id_comment_response' => $request->validated('id_comment_response'),
                'comment' => $request->validated('comment'),
            ]);

            $comment->syncPivot($comment->mentions(), $request->validated('mentions', []));

            return $comment;
        });

        $storeFiles->handle($comment, $request->file('files', []));

        // Bloque A: a los mencionados "te mencionaron"; al resto "comentario nuevo".
        $mentioned = array_map('intval', $request->validated('mentions', []));
        $notify->forTask(NotificationEvent::Mentioned, $task, [], $mentioned);
        $notify->forTask(NotificationEvent::CommentCreated, $task, [], [], $mentioned);

        return $this->backWithSuccess('Comentario publicado.');
    }

    public function update(CommentRequest $request, Project $project, Task $task, Comment $comment): RedirectResponse
    {
        DB::transaction(function () use ($request, $comment): void {
            $comment->update(['comment' => $request->validated('comment')]);
            $comment->syncPivot($comment->mentions(), $request->validated('mentions', []));
        });

        return $this->backWithSuccess('Comentario actualizado.');
    }

    public function destroy(Project $project, Task $task, Comment $comment): RedirectResponse
    {
        Gate::authorize('delete', $comment);

        $comment->delete();

        return $this->backWithSuccess('Comentario eliminado.');
    }
}
