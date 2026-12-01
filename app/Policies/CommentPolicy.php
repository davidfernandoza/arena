<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\Task;
use App\Models\User;

/**
 * Comentarios: solo quien ve la tarea. Editar: solo el autor. Eliminar: el autor o
 * quien tenga comments.delete.
 */
class CommentPolicy
{
    public function create(User $user, Task $task): bool
    {
        return $user->can('comments.create') && $task->isVisibleTo($user);
    }

    public function update(User $user, Comment $comment): bool
    {
        return $user->id === $comment->id_user && $this->taskVisible($user, $comment);
    }

    public function delete(User $user, Comment $comment): bool
    {
        return ($user->id === $comment->id_user || $user->can('comments.delete')) && $this->taskVisible($user, $comment);
    }

    private function taskVisible(User $user, Comment $comment): bool
    {
        $task = $comment->task;

        return $task instanceof Task && $task->isVisibleTo($user);
    }
}
