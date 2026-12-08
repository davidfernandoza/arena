<?php

namespace App\Models;

use App\Casts\NameCase;
use App\Enums\NotificationEvent;
use App\Enums\NotificationRecipient;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasAvatar;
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
use Illuminate\Support\Facades\Config;

/**
 * Proyecto de una empresa: tiene teams, estados, áreas (con grupos) y tareas.
 *
 * @property int $id
 * @property int $id_company
 * @property string $name
 * @property int|null $id_avatar_file
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['id_company', 'name'])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use BelongsToCompany, HasAvatar, HasFactory, RecordsActivity, Searchable, SoftDeletes, SyncsSoftDeletePivots;

    /**
     * Nombres normalizados al guardar (ver App\Casts\NameCase).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => NameCase::class.':person',
        ];
    }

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
     * - Consulta de las personas que están en los teams asociados al proyecto
     *   (los únicos que pueden ser responsable o vinculados de sus tareas, bloque 0.2).
     *
     * Paso a paso:
     * - Usuarios con un vínculo activo en user_in_team hacia algún team activo del proyecto.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - Builder<User>: consulta (se puede ordenar o pedir solo ids).
     *
     * Quién llama a este método y para qué:
     * - TaskRequest: validar responsable y vinculados.
     * - TaskController::index(): opciones de personas para la tarea.
     *
     * A quién llama este método y para qué:
     * - User::teams() (whereHas) y teams() del proyecto.
     *
     * @return Builder<User>
     */
    public function members(): Builder
    {
        $teamIds = $this->teams()->pluck('teams.id')->all();

        return User::query()->whereHas('teams', fn (Builder $teams) => $teams->whereIn('teams.id', $teamIds));
    }

    /**
     * Reglas de avisos del proyecto (bloque A), solo las activas.
     *
     * @return HasMany<ProjectNotificationRule, $this>
     */
    public function notificationRules(): HasMany
    {
        return $this->hasMany(ProjectNotificationRule::class, 'id_project');
    }

    /**
     * Qué hace (simple):
     * - Dice si el proyecto ya guardó alguna vez sus propias reglas de avisos.
     *
     * Paso a paso:
     * - Busca cualquier regla, incluso desmarcada (soft delete). Así un proyecto que
     *   desmarcó todo no vuelve a los valores por defecto.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - bool.
     *
     * Quién llama a este método y para qué:
     * - notificationRecipients() y ProjectController::show() (aviso "usa valores por defecto").
     *
     * A quién llama este método y para qué:
     * - notificationRules()->withTrashed().
     */
    public function hasCustomNotificationRules(): bool
    {
        return $this->notificationRules()->withTrashed()->exists();
    }

    /**
     * Qué hace (simple):
     * - Devuelve a quién se avisa en este proyecto por cada evento.
     *
     * Paso a paso:
     * - Si el proyecto guardó reglas: las activas, agrupadas por evento.
     * - Si nunca guardó: config('arena.notifications.default_rules').
     * - Siempre devuelve todos los eventos de proyecto (lista vacía = no se avisa).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - array<string, list<NotificationRecipient>>: clave = valor del evento.
     *
     * Quién llama a este método y para qué:
     * - NotifyProjectEvent (a quién avisar) y ProjectController::show() (matriz).
     *
     * A quién llama este método y para qué:
     * - hasCustomNotificationRules(), notificationRules().
     *
     * @return array<string, list<NotificationRecipient>>
     */
    public function notificationRecipients(): array
    {
        $map = [];

        foreach (NotificationEvent::projectEvents() as $event) {
            $map[$event->value] = [];
        }

        if ($this->hasCustomNotificationRules()) {
            foreach ($this->notificationRules()->get() as $rule) {
                $map[$rule->event->value][] = $rule->recipient;
            }

            return $map;
        }

        foreach (Config::array('arena.notifications.default_rules') as $event => $recipients) {
            if (array_key_exists((string) $event, $map)) {
                $map[(string) $event] = array_values(array_filter(array_map(
                    fn (mixed $value): ?NotificationRecipient => NotificationRecipient::tryFrom((string) $value),
                    (array) $recipients,
                )));
            }
        }

        return $map;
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
