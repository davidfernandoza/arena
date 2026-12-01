<?php

namespace App\Support;

use App\Models\Company;
use App\Models\Project;
use App\Models\Role;
use App\Models\Status;
use App\Models\Team;
use App\Models\User;

/**
 * Listas de opciones para selects/multiselects del frontend, siempre respetando
 * lo que el usuario puede ver. Formato: { value, label, company_id? }.
 */
class SelectOptions
{
    /**
     * Qué hace (simple):
     * - Lista de empresas para elegir; solo la ve un usuario de plataforma.
     *
     * Paso a paso:
     * - Si no es de plataforma devuelve lista vacía (no puede elegir empresa).
     * - Si lo es, devuelve todas las empresas ordenadas por nombre.
     *
     * Parámetros:
     * - $actor: usuario logueado.
     *
     * Retorna:
     * - array<array{value:int,label:string}>.
     *
     * Quién llama a este método y para qué:
     * - TeamController y UserController::index(): selector de empresa.
     *
     * A quién llama este método y para qué:
     * - User::isPlatformUser() y consulta a Company.
     *
     * @return array<int, array{value: int, label: string}>
     */
    public static function companies(User $actor): array
    {
        if (! $actor->isPlatformUser()) {
            return [];
        }

        return Company::query()->orderBy('name')->get(['id', 'name'])
            ->map(fn (Company $company): array => ['value' => $company->id, 'label' => $company->name])
            ->values()->all();
    }

    /**
     * Qué hace (simple):
     * - Lista de usuarios que el actor puede ver, con su empresa para filtrar en pantalla.
     *
     * Paso a paso:
     * - Usa User::visibleTo() (su empresa, o todas si es de plataforma).
     * - Ordena por nombre.
     *
     * Parámetros:
     * - $actor: usuario logueado.
     *
     * Retorna:
     * - array<array{value:int,label:string,company_id:int}>.
     *
     * Quién llama a este método y para qué:
     * - TeamController::index(): elegir miembros del team.
     *
     * A quién llama este método y para qué:
     * - User::scopeVisibleTo(): filtra por empresa.
     *
     * @return array<int, array{value: int, label: string, company_id: int}>
     */
    public static function users(User $actor): array
    {
        return User::query()->visibleTo($actor)->orderBy('full_name')->get(['id', 'full_name', 'id_company'])
            ->map(fn (User $user): array => ['value' => $user->id, 'label' => $user->full_name, 'company_id' => $user->id_company])
            ->values()->all();
    }

    /**
     * Qué hace (simple):
     * - Lista de teams que el actor puede ver (el filtro por empresa es automático).
     *
     * Paso a paso:
     * - Consulta Team (CompanyScope filtra la empresa).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - array<array{value:int,label:string,company_id:int}>.
     *
     * Quién llama a este método y para qué:
     * - UserController::index(): elegir teams del usuario.
     *
     * A quién llama este método y para qué:
     * - Team (con CompanyScope).
     *
     * @return array<int, array{value: int, label: string, company_id: int}>
     */
    public static function teams(): array
    {
        return Team::query()->orderBy('name')->get(['id', 'name', 'id_company'])
            ->map(fn (Team $team): array => ['value' => $team->id, 'label' => $team->name, 'company_id' => $team->id_company])
            ->values()->all();
    }

    /**
     * Qué hace (simple):
     * - Lista de grupos de los proyectos que el actor puede ver en su empresa (destino de
     *   las tareas de un formulario), con su proyecto y empresa para filtrar estados.
     *
     * Paso a paso:
     * - Recorre proyectos (CompanyScope filtra la empresa) con áreas y grupos.
     * - Arma la etiqueta "Proyecto / Área / Grupo".
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - array de { value, label, project_id, company_id }.
     *
     * Quién llama a este método y para qué:
     * - FormController (formulario de configuración).
     *
     * A quién llama este método y para qué:
     * - Project con areas.groups.
     *
     * @return array<int, array{value: int, label: string, project_id: int, company_id: int}>
     */
    public static function groups(): array
    {
        $options = [];

        foreach (Project::query()->with('areas.groups')->orderBy('name')->get() as $project) {
            foreach ($project->areas as $area) {
                foreach ($area->groups as $group) {
                    $options[] = [
                        'value' => $group->id,
                        'label' => "{$project->name} / {$area->name} / {$group->name}",
                        'project_id' => $project->id,
                        'company_id' => $project->id_company,
                    ];
                }
            }
        }

        return $options;
    }

    /**
     * Estados de los proyectos de la empresa, con su proyecto para filtrarlos en pantalla.
     *
     * @return array<int, array{value: int, label: string, project_id: int}>
     */
    public static function statuses(): array
    {
        return Status::query()
            ->whereIn('id_project', Project::query()->select('id'))
            ->orderBy('position')
            ->get(['id', 'name', 'id_project'])
            ->map(fn (Status $status): array => ['value' => $status->id, 'label' => $status->name, 'project_id' => $status->id_project])
            ->values()
            ->all();
    }

    /**
     * Qué hace (simple):
     * - Lista de roles que el actor puede asignar.
     *
     * Paso a paso:
     * - Si no es de plataforma, quita los roles de plataforma (companies.view-all).
     *
     * Parámetros:
     * - $actor: usuario logueado.
     *
     * Retorna:
     * - array<array{value:int,label:string}>.
     *
     * Quién llama a este método y para qué:
     * - UserController::index(): elegir roles del usuario.
     *
     * A quién llama este método y para qué:
     * - Role::scopePlatform(): identifica roles de plataforma.
     *
     * @return array<int, array{value: int, label: string}>
     */
    public static function roles(User $actor): array
    {
        return Role::query()
            ->when(! $actor->isPlatformUser(), fn ($query) => $query->whereNotIn('id', Role::query()->platform()->select('id')))
            ->orderBy('name')->get(['id', 'name'])
            ->map(fn (Role $role): array => ['value' => (int) $role->getKey(), 'label' => $role->name])
            ->values()->all();
    }
}
