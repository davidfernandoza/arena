<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

/**
 * Proyectos: permiso de Spatie + la regla única de visibilidad (Project::visibleTo).
 */
class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('projects.view');
    }

    public function view(User $user, Project $project): bool
    {
        return $user->can('projects.view') && $project->isVisibleTo($user);
    }

    public function create(User $user): bool
    {
        return $user->can('projects.create');
    }

    public function update(User $user, Project $project): bool
    {
        return $user->can('projects.update') && $project->isVisibleTo($user);
    }

    public function delete(User $user, Project $project): bool
    {
        return $user->can('projects.delete') && $project->isVisibleTo($user);
    }
}
