<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Searchable;
use App\Models\Concerns\SyncsSoftDeletePivots;
use Carbon\CarbonImmutable;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Proyecto de una empresa: tiene teams, estados, áreas (con grupos) y tareas.
 *
 * @property int $id
 * @property int $id_company
 * @property string $name
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['id_company', 'name'])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use BelongsToCompany, HasFactory, RecordsActivity, Searchable, SoftDeletes, SyncsSoftDeletePivots;

    /**
     * Qué hace (simple):
     * - Devuelve los teams que trabajan este proyecto (sus miembros lo pueden ver).
     *
     * Paso a paso:
     * - Cruza project_has_team, ignorando vínculos borrados.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - BelongsToMany<Team>.
     *
     * Quién llama a este método y para qué:
     * - scopeVisibleTo(): decidir quién ve el proyecto.
     * - CreateProject / ProjectController: guardar los teams.
     *
     * A quién llama este método y para qué:
     * - Model::belongsToMany(): relación con project_has_team.
     *
     * @return BelongsToMany<Team, $this>
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'project_has_team', 'id_project', 'id_team')
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }

    /**
     * Qué hace (simple):
     * - Devuelve los estados del proyecto en su orden (position).
     *
     * Paso a paso:
     * - Busca status con id_project y los ordena por position.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - HasMany<Status>.
     *
     * Quién llama a este método y para qué:
     * - ProjectController::show() (configuración) y tablero de tareas (Fase 3).
     *
     * A quién llama este método y para qué:
     * - Model::hasMany().
     *
     * @return HasMany<Status, $this>
     */
    public function statuses(): HasMany
    {
        return $this->hasMany(Status::class, 'id_project')->orderBy('position')->orderBy('id');
    }

    /**
     * Qué hace (simple):
     * - Devuelve las áreas del proyecto (general, sprint, documentos).
     *
     * Paso a paso:
     * - Busca areas con id_project.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - HasMany<Area>.
     *
     * Quién llama a este método y para qué:
     * - ProjectController::show() y CreateProject.
     *
     * A quién llama este método y para qué:
     * - Model::hasMany().
     *
     * @return HasMany<Area, $this>
     */
    public function areas(): HasMany
    {
        return $this->hasMany(Area::class, 'id_project');
    }

    /**
     * Qué hace (simple):
     * - Devuelve todos los grupos del proyecto (a través de sus áreas).
     *
     * Paso a paso:
     * - Cruza areas (id_project) → groups (id_area).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - HasManyThrough<Group>.
     *
     * Quién llama a este método y para qué:
     * - Rutas anidadas /projects/{project}/groups/{group} (scoped binding).
     * - GroupRequest: validar que las dependencias sean del mismo proyecto.
     *
     * A quién llama este método y para qué:
     * - Model::hasManyThrough().
     *
     * @return HasManyThrough<Group, Area, $this>
     */
    public function groups(): HasManyThrough
    {
        return $this->hasManyThrough(Group::class, Area::class, 'id_project', 'id_area');
    }

    /**
     * Qué hace (simple):
     * - Devuelve las tareas del proyecto.
     *
     * Paso a paso:
     * - Busca tasks con id_project.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - HasMany<Task>.
     *
     * Quién llama a este método y para qué:
     * - Fase 3 (listado de tareas) y conteos.
     *
     * A quién llama este método y para qué:
     * - Model::hasMany().
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'id_project');
    }

    /**
     * Qué hace (simple):
     * - Regla única de quién ve un proyecto: misma empresa (lo pone CompanyScope) y además
     *   estar en un team del proyecto, o tener projects.view-all.
     *
     * Paso a paso:
     * - Si el usuario tiene projects.view-all, no agrega filtro extra.
     * - Si no, exige que algún team del proyecto sea un team del usuario.
     *
     * Parámetros:
     * - $query: consulta de proyectos.
     * - $user: usuario que quiere ver.
     *
     * Retorna:
     * - void: modifica la consulta.
     *
     * Quién llama a este método y para qué:
     * - ProjectController::index() (listado) y ProjectPolicy (permiso de un proyecto).
     *
     * A quién llama este método y para qué:
     * - User::teams(): teams del usuario (subconsulta).
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->can('projects.view-all')) {
            return;
        }

        $query->whereHas('teams', fn (Builder $teams) => $teams->whereIn('teams.id', $user->teams()->select('teams.id')));
    }

    /**
     * Qué hace (simple):
     * - Dice si el usuario puede ver este proyecto, usando la misma regla del listado.
     *
     * Paso a paso:
     * - Consulta el proyecto con scopeVisibleTo() y revisa si existe.
     *
     * Parámetros:
     * - $user: usuario a revisar.
     *
     * Retorna:
     * - bool: true si lo ve.
     *
     * Quién llama a este método y para qué:
     * - Policies de Project, Status, Area y Group.
     *
     * A quién llama este método y para qué:
     * - scopeVisibleTo().
     */
    public function isVisibleTo(User $user): bool
    {
        return self::query()->visibleTo($user)->whereKey($this->getKey())->exists();
    }
}
