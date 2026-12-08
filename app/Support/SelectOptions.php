<?php

namespace App\Support;

use App\Models\Company;
use App\Models\Project;
use App\Models\Role;
use App\Models\Status;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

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
     * - $companyOnly: true = solo roles de compañía aunque sea de plataforma (invitaciones).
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
     * - Ordena por nombre y marca al actor con "(Yo)" en su etiqueta.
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
     * @return array<int, array{value: int, label: string, company_id: int, avatar: string|null}>
     */
    public static function users(User $actor): array
    {
        return User::query()->visibleTo($actor)->orderBy('full_name')->get(['id', 'full_name', 'id_company', 'id_avatar_file'])
            // El usuario con sesión se marca con "(Yo)" en las listas de personas.
            ->map(fn (User $user): array => [
                'value' => $user->id,
                'label' => $user->id === $actor->id ? $user->full_name.' (Yo)' : $user->full_name,
                'company_id' => $user->id_company,
                // Foto para los selectores con avatar (filtro de responsable, etc.).
                'avatar' => $user->avatarUrl(),
            ])
            ->values()->all();
    }

    /**
     * Qué hace (simple):
     * - Lista de teams que el actor puede ver (el filtro por empresa es automático).
     *
     * Paso a paso:
     * - Consulta Team (CompanyScope filtra la empresa) con su líder.
     * - Agrega el nombre del líder (o null) para mostrarlo al asignar teams a un proyecto.
     * - Agrega los nombres de miembros e invitados pendientes (Team::memberNames()) para
     *   mostrar cuántos son al elegir el team.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - array<array{value:int,label:string,avatar:string|null,company_id:int,leader:string|null,members:list<string>}>.
     *
     * Quién llama a este método y para qué:
     * - UserController::index(): elegir teams del usuario.
     * - ProjectController::index()/show(): elegir teams y ver sus líderes.
     *
     * A quién llama este método y para qué:
     * - Team (con CompanyScope) y Team::leaders().
     *
     * @return array<int, array{value: int, label: string, avatar: string|null, company_id: int, leader: string|null, members: list<string>}>
     */
    public static function teams(): array
    {
        return Team::query()->with(['leaders:id,full_name', ...Team::MEMBER_RELATIONS])->orderBy('name')->get(['id', 'name', 'id_company', 'id_avatar_file'])
            ->map(fn (Team $team): array => [
                'value' => $team->id,
                'label' => $team->name,
                // Miniatura del team en selects múltiples y listas (EntityName).
                'avatar' => $team->avatarUrl(),
                'company_id' => $team->id_company,
                'leader' => $team->leaders->first()?->full_name,
                // Miembros e invitados sin aceptar: "N miembros" con sus primeros nombres en el title (MemberCount).
                'members' => $team->memberNames(Auth::id()),
            ])
            ->values()->all();
    }

    /**
     * Qué hace (simple):
     * - Lista de proyectos que el actor puede usar en "Copiar configuración de…" al crear
     *   un proyecto (bloque U), con sus teams para precargarlos en pantalla.
     *
     * Paso a paso:
     * - Usa Project::visibleTo() (por sus teams, o todos con projects.view-all); el
     *   CompanyScope limita la empresa.
     * - Devuelve id, nombre, empresa e ids de sus teams.
     *
     * Parámetros:
     * - $actor: usuario logueado.
     *
     * Retorna:
     * - array<array{value:int,label:string,company_id:int,teams:array<int,int>}>.
     *
     * Quién llama a este método y para qué:
     * - ProjectController::index(): desplegable del formulario "Nuevo proyecto".
     *
     * A quién llama este método y para qué:
     * - Project::scopeVisibleTo() y relación teams().
     *
     * @return array<int, array{value: int, label: string, company_id: int, teams: array<int, int>}>
     */
    public static function projectsToCopy(User $actor): array
    {
        return Project::query()->visibleTo($actor)->with('teams:id')->orderBy('name')->get(['id', 'name', 'id_company'])
            ->map(fn (Project $project): array => [
                'value' => $project->id,
                'label' => $project->name,
                'company_id' => $project->id_company,
                'teams' => $project->teams->map(fn (Team $team): int => $team->id)->values()->all(),
            ])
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
     * - $projectId: si viene, solo los grupos de ese proyecto (pestaña Formularios del
     *   proyecto, bloque U).
     *
     * Retorna:
     * - array de { value, label, project_id, company_id }.
     *
     * Quién llama a este método y para qué:
     * - FormController (formulario de configuración y pestaña del proyecto).
     *
     * A quién llama este método y para qué:
     * - Project con areas.groups.
     *
     * @return array<int, array{value: int, label: string, project_id: int, company_id: int}>
     */
    public static function groups(?int $projectId = null): array
    {
        $options = [];
        $projects = Project::query()->with('areas.groups')->when($projectId !== null, fn ($query) => $query->whereKey($projectId));

        foreach ($projects->orderBy('name')->get() as $project) {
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
     * Estados de los proyectos de la empresa (o de uno solo si viene $projectId), con su
     * proyecto para filtrarlos en pantalla.
     *
     * @return array<int, array{value: int, label: string, project_id: int}>
     */
    public static function statuses(?int $projectId = null): array
    {
        return Status::query()
            ->whereIn('id_project', Project::query()->select('id'))
            ->when($projectId !== null, fn ($query) => $query->where('id_project', $projectId))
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
     * - Si no es de plataforma: solo roles globales y los de su empresa (bloque K), y
     *   solo de compañía (type = company).
     * - Plataforma: todos (o solo de compañía con $companyOnly). Cada opción trae
     *   company_id para que la pantalla muestre solo los de la empresa elegida.
     *
     * Parámetros:
     * - $actor: usuario logueado.
     * - $companyOnly: true = solo roles de compañía (invitar).
     *
     * Retorna:
     * - array<array{value:int,label:string,company_id:int|null}>.
     *
     * Quién llama a este método y para qué:
     * - UserController::index() y OnboardingController: elegir roles del usuario o de
     *   la invitación.
     *
     * A quién llama este método y para qué:
     * - Role::scopeAvailableTo() y Role::scopeCompany().
     *
     * @return array<int, array{value: int, label: string, company_id: int|null}>
     */
    public static function roles(User $actor, bool $companyOnly = false): array
    {
        return Role::query()
            ->unless($actor->isPlatformUser(), fn ($query) => $query->availableTo($actor->id_company))
            ->when($companyOnly || ! $actor->isPlatformUser(), fn ($query) => $query->company())
            ->orderBy('name')->get(['id', 'name', 'id_company'])
            ->map(fn (Role $role): array => ['value' => (int) $role->getKey(), 'label' => $role->name, 'company_id' => $role->id_company])
            ->values()->all();
    }
}
