<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

/**
 * Base para lo que vive dentro de un proyecto (estados, áreas, grupos): exige el
 * permiso del módulo y que el usuario vea el proyecto. Se usa así:
 * Gate::authorize('update', [Status::class, $project]).
 */
abstract class ProjectChildPolicy
{
    /**
     * Módulo de permisos de Spatie (ej. "status" → status.create).
     */
    abstract protected function module(): string;

    public function create(User $user, Project $project): bool
    {
        return $this->allows($user, 'create', $project);
    }

    public function update(User $user, Project $project): bool
    {
        return $this->allows($user, 'update', $project);
    }

    public function delete(User $user, Project $project): bool
    {
        return $this->allows($user, 'delete', $project);
    }

    /**
     * Qué hace (simple):
     * - Revisa el permiso "<módulo>.<acción>" y que el proyecto sea visible para el usuario.
     *
     * Paso a paso:
     * - Pregunta a Spatie por el permiso.
     * - Revisa la visibilidad con Project::isVisibleTo() (misma regla del listado).
     *
     * Parámetros:
     * - $user: quien hace la acción.
     * - $action: create, update o delete.
     * - $project: proyecto dueño del registro.
     *
     * Retorna:
     * - bool: true si puede.
     *
     * Quién llama a este método y para qué:
     * - create(), update(), delete().
     *
     * A quién llama este método y para qué:
     * - User::can() y Project::isVisibleTo().
     */
    private function allows(User $user, string $action, Project $project): bool
    {
        return $user->can("{$this->module()}.{$action}") && $project->isVisibleTo($user);
    }
}
