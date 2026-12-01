<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;

/**
 * Tareas: permiso de Spatie + la regla única de visibilidad (Task::visibleTo).
 */
class TaskPolicy
{
    /**
     * Ver la pantalla de tareas de un proyecto: si ve el proyecto o al menos una tarea
     * suya (ej. está vinculado a una tarea sin estar en el team del proyecto).
     */
    public function viewAny(User $user, Project $project): bool
    {
        return $user->can('tasks.view')
            && ($project->isVisibleTo($user) || Task::query()->visibleTo($user)->where('id_project', $project->id)->exists());
    }

    public function create(User $user, Project $project): bool
    {
        return $user->can('tasks.create') && $project->isVisibleTo($user);
    }

    public function update(User $user, Task $task): bool
    {
        return $user->can('tasks.update') && $task->isVisibleTo($user);
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->can('tasks.delete') && $task->isVisibleTo($user);
    }
}
