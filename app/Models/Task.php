<?php

namespace App\Models;

use App\Actions\Notifications\NotifyProjectEvent;
use App\Casts\NameCase;
use App\Enums\NotificationEvent;
use App\Enums\TaskPriority;
use App\Models\Concerns\HasFiles;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Searchable;
use App\Models\Concerns\SyncsSoftDeletePivots;
use App\Models\Contracts\FileOwner;
use App\Support\DependencyGraph;
use Carbon\CarbonImmutable;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Config;

/**
 * Tarea de un proyecto.
 *
 * @property int $id
 * @property int $id_status
 * @property int $id_project
 * @property int|null $id_parent tarea padre (subtarea; un solo nivel).
 * @property string $name
 * @property string|null $description
 * @property TaskPriority $priority
 * @property CarbonImmutable|null $start_date
 * @property CarbonImmutable|null $end_date
 * @property int|null $hours
 * @property int $position
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['id_status', 'id_project', 'id_parent', 'name', 'description', 'priority', 'start_date', 'end_date', 'hours', 'position'])]
class Task extends Model implements FileOwner
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory, HasFiles, RecordsActivity, Searchable, SoftDeletes, SyncsSoftDeletePivots;

    public const DEPENDENCIES_TABLE = 'task_dependencies';

    /**
     * Proyecto del registro (para model_has_file.id_project). Ver FileOwner.
     */
    public function projectId(): int
    {
        return $this->id_project;
    }

    /**
     * Nombre visible de dónde viene un archivo. Ver FileOwner.
     */
    public function fileOwnerLabel(): string
    {
        return 'Tarea: '.$this->name;
    }

    /**
     * Valor por defecto igual al de la migración.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['priority' => 'normal'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => NameCase::class,
            'priority' => TaskPriority::class,
            'start_date' => 'datetime',
            'end_date' => 'datetime',
            'hours' => 'integer',
            'position' => 'integer',
        ];
    }

    /**
     * Qué hace (simple):
     * - Cuando una tarea cambia de estado, avisa (bloque A): "tarea cerrada" si pasó a un
     *   estado cerrado, o "cambio de estado" en los demás casos.
     *
     * Paso a paso:
     * - Evento "updated": solo si cambió id_status.
     * - Compara el estado viejo y el nuevo (is_closed).
     * - Llama a NotifyProjectEvent (sirve igual desde el detalle, la edición en línea y
     *   el tablero kanban, porque todos guardan la tarea).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - void.
     *
     * Quién llama a este método y para qué:
     * - Eloquent, al arrancar el modelo.
     *
     * A quién llama este método y para qué:
     * - NotifyProjectEvent::forTask().
     */
    protected static function booted(): void
    {
        static::updated(function (self $task): void {
            if (! $task->wasChanged('id_status')) {
                return;
            }

            $new = Status::withoutGlobalScopes()->find($task->id_status);
            $oldClosed = (bool) Status::withoutGlobalScopes()->whereKey($task->getOriginal('id_status'))->value('is_closed');

            if ($new === null) {
                return;
            }

            $closing = $new->is_closed && ! $oldClosed;
            app(NotifyProjectEvent::class)->forTask(
                $closing ? NotificationEvent::TaskClosed : NotificationEvent::StatusChanged,
                $task,
                ['status' => $new->name],
            );
        });
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'id_project');
    }

    /**
     * @return BelongsTo<Status, $this>
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class, 'id_status');
    }

    /**
     * Qué hace (simple):
     * - Devuelve las personas vinculadas a la tarea (responsables, creador y otros),
     *   con las banderas is_responsible e is_creator.
     *
     * Paso a paso:
     * - Cruza task_has_user ignorando vínculos borrados.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - BelongsToMany<User> con pivot is_responsible / is_creator.
     *
     * Quién llama a este método y para qué:
     * - scopeVisibleTo(): quien está vinculado ve la tarea.
     * - syncLinkedUsers() y TaskResource.
     *
     * A quién llama este método y para qué:
     * - Model::belongsToMany().
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'task_has_user', 'id_task', 'id_user')
            ->withPivot(['is_responsible', 'is_creator'])
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }

    /**
     * Comentarios principales de la tarea (las respuestas cuelgan de cada uno).
     *
     * @return HasMany<Comment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'id_task')->whereNull('id_comment_response')->oldest('id');
    }

    /**
     * Respuestas del formulario que creó esta tarea (si vino de un formulario).
     *
     * @return HasMany<Response, $this>
     */
    public function responses(): HasMany
    {
        return $this->hasMany(Response::class, 'id_task')->orderBy('id');
    }

    /**
     * @return BelongsToMany<Team, $this>
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'task_has_team', 'id_task', 'id_team')
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }

    /**
     * @return BelongsToMany<Group, $this>
     */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'group_has_task', 'id_task', 'id_group')
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }

    /**
     * Qué hace (simple):
     * - Devuelve las tareas de las que esta depende (deben terminarse antes).
     *
     * Paso a paso:
     * - Cruza task_dependencies: id_task_out = esta tarea, id_task_in = la que bloquea.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - BelongsToMany<Task>.
     *
     * Quién llama a este método y para qué:
     * - SaveTaskRelations y TaskResource.
     *
     * A quién llama este método y para qué:
     * - Model::belongsToMany().
     *
     * @return BelongsToMany<Task, $this>
     */
    public function dependencies(): BelongsToMany
    {
        return $this->belongsToMany(self::class, self::DEPENDENCIES_TABLE, 'id_task_out', 'id_task_in')
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }

    /**
     * Qué hace (simple):
     * - Tarea padre de esta subtarea (null si es una tarea normal).
     *
     * Paso a paso:
     * - Relación por tasks.id_parent.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - BelongsTo: la tarea padre.
     *
     * Quién llama a este método y para qué:
     * - TaskRequest (validar que el padre no sea a su vez una subtarea).
     *
     * A quién llama este método y para qué:
     * - Model::belongsTo().
     *
     * @return BelongsTo<Task, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'id_parent');
    }

    /**
     * Qué hace (simple):
     * - Subtareas de esta tarea.
     *
     * Paso a paso:
     * - Relación por tasks.id_parent.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - HasMany: las subtareas.
     *
     * Quién llama a este método y para qué:
     * - TaskController::destroy(): al borrar la tarea, también se borran sus subtareas.
     *
     * A quién llama este método y para qué:
     * - Model::hasMany().
     *
     * @return HasMany<Task, $this>
     */
    public function subtasks(): HasMany
    {
        return $this->hasMany(self::class, 'id_parent');
    }

    /**
     * Qué hace (simple):
     * - Dice en qué nivel está la tarea: 0 = tarea principal, 1 = subtarea, 2 = subtarea de
     *   subtarea, etc.
     *
     * Paso a paso:
     * - Sube de padre en padre contando (con tope, por si hubiera datos en ciclo).
     *
     * Parámetros:
     * - (ninguno).
     *
     * Retorna:
     * - int: el nivel.
     *
     * Quién llama a este método y para qué:
     * - TaskRequest: no crear subtareas más allá de arena.max_subtask_depth.
     *
     * A quién llama este método y para qué:
     * - Consulta directa a tasks (solo la columna id_parent).
     */
    public function depth(): int
    {
        $depth = 0;
        $parentId = $this->id_parent;
        $limit = Config::integer('arena.max_subtask_depth') + 5;

        while ($parentId !== null && $depth < $limit) {
            $depth++;
            $parentId = self::withTrashed()->whereKey($parentId)->value('id_parent');
        }

        return $depth;
    }

    /**
     * Qué hace (simple):
     * - Devuelve los ids de todas las subtareas de la tarea, de todos los niveles.
     *
     * Paso a paso:
     * - Baja nivel por nivel buscando las hijas de las encontradas (con tope de niveles).
     *
     * Parámetros:
     * - (ninguno).
     *
     * Retorna:
     * - array<int, int>: ids de las subtareas (sin la tarea misma).
     *
     * Quién llama a este método y para qué:
     * - TaskController::destroy(): borrar la tarea con todas sus subtareas.
     *
     * A quién llama este método y para qué:
     * - Consultas a tasks por id_parent.
     *
     * @return array<int, int>
     */
    public function descendantIds(): array
    {
        $ids = [];
        $level = [$this->id];

        for ($i = 0; $i <= Config::integer('arena.max_subtask_depth') && $level !== []; $i++) {
            $level = self::query()->whereIn('id_parent', $level)->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
            $ids = [...$ids, ...$level];
        }

        return $ids;
    }

    /**
     * Qué hace (simple):
     * - Regla única de quién ve una tarea: debe ser de un proyecto de su empresa y además
     *   estar vinculado a la tarea, estar en un team de la tarea o del proyecto, o tener
     *   tasks.view-all.
     *
     * Paso a paso:
     * - Exige que el proyecto exista para el usuario (CompanyScope filtra la empresa).
     * - Si no tiene tasks.view-all, agrega los tres caminos con OR dentro de un where().
     *
     * Parámetros:
     * - $query: consulta de tareas.
     * - $user: quien quiere ver.
     *
     * Retorna:
     * - void: modifica la consulta.
     *
     * Quién llama a este método y para qué:
     * - TaskController::index() (listado) e isVisibleTo() (Policy).
     *
     * A quién llama este método y para qué:
     * - User::teams(): teams del usuario como subconsulta.
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereHas('project');

        if ($user->can('tasks.view-all')) {
            return;
        }

        $teamIds = $user->teams()->select('teams.id');

        $query->where(function (Builder $query) use ($user, $teamIds): void {
            $query->whereHas('users', fn (Builder $users) => $users->whereKey($user->id))
                ->orWhereHas('teams', fn (Builder $teams) => $teams->whereIn('teams.id', $teamIds))
                ->orWhereHas('project.teams', fn (Builder $teams) => $teams->whereIn('teams.id', $teamIds));
        });
    }

    /**
     * Qué hace (simple):
     * - Aplica los filtros de la pantalla de tareas: grupo, estado, abiertas/cerradas,
     *   prioridad y responsable. Un filtro vacío no filtra.
     *
     * Paso a paso:
     * - group: tareas que están en ese grupo.
     * - status: tareas con ese estado.
     * - closed: "open" = estado no cerrado, "closed" = estado cerrado.
     * - priority: valor de TaskPriority.
     * - responsible: id de un usuario responsable.
     *
     * Parámetros:
     * - $query: consulta de tareas.
     * - $filters: valores leídos de la URL (ya limpios).
     *
     * Retorna:
     * - void: modifica la consulta.
     *
     * Quién llama a este método y para qué:
     * - TaskController::index(). En Fase 8, el dashboard.
     *
     * A quién llama este método y para qué:
     * - Relaciones groups, status y users.
     *
     * @param  Builder<self>  $query
     * @param  array{group?: int|null, status?: int|null, closed?: string|null, priority?: string|null, responsible?: int|null}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['group'] ?? null, fn (Builder $query, int $group) => $query->whereHas('groups', fn (Builder $groups) => $groups->whereKey($group)))
            // Sprint: una sección de un área de sprints (se combina con el filtro de sección).
            ->when($filters['sprint'] ?? null, fn (Builder $query, int $sprint) => $query->whereHas('groups', fn (Builder $groups) => $groups->whereKey($sprint)))
            ->when($filters['status'] ?? null, fn (Builder $query, int $status) => $query->where('id_status', $status))
            ->when($filters['closed'] ?? null, fn (Builder $query, string $closed) => $query->whereHas('status', fn (Builder $status) => $status->where('is_closed', $closed === 'closed')))
            ->when($filters['priority'] ?? null, fn (Builder $query, string $priority) => $query->where('priority', $priority))
            ->when($filters['responsible'] ?? null, fn (Builder $query, int $user) => $query->whereHas('users', fn (Builder $users) => $users->whereKey($user)->where('task_has_user.is_responsible', true)));
    }

    /**
     * Qué hace (simple):
     * - Dice si el usuario ve esta tarea, con la misma regla del listado, y que además
     *   pueda trabajar con la empresa del proyecto (sirve también para revisar a OTRO
     *   usuario, ej. a quién se menciona, no solo al logueado).
     *
     * Paso a paso:
     * - Revisa que el usuario sea de la empresa del proyecto (o de plataforma).
     * - Consulta la tarea con scopeVisibleTo() y revisa si existe.
     *
     * Parámetros:
     * - $user: usuario a revisar.
     *
     * Retorna:
     * - bool.
     *
     * Quién llama a este método y para qué:
     * - TaskPolicy y CommentPolicy.
     *
     * A quién llama este método y para qué:
     * - User::canAccessCompany() y scopeVisibleTo().
     */
    public function isVisibleTo(User $user): bool
    {
        $companyId = Project::withoutGlobalScopes()->whereKey($this->id_project)->value('id_company');

        return $companyId !== null
            && $user->canAccessCompany((int) $companyId)
            && self::query()->visibleTo($user)->whereKey($this->getKey())->exists();
    }

    /**
     * Qué hace (simple):
     * - Devuelve, en una sola consulta, las personas de la empresa del proyecto que pueden
     *   ver esta tarea (para elegir a quién mencionar en un comentario).
     *
     * Paso a paso:
     * - Filtra usuarios de la empresa del proyecto.
     * - Incluye: vinculados a la tarea, miembros de teams de la tarea o del proyecto, y
     *   quienes tienen tasks.view-all.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - Builder<User>: consulta lista para pluck/get.
     *
     * Quién llama a este método y para qué:
     * - CommentRequest (validar menciones) y TaskController (opciones de mención).
     *
     * A quién llama este método y para qué:
     * - Relaciones users/teams de la tarea y del proyecto; scope permission() de Spatie.
     *
     * @return Builder<User>
     */
    public function visibleUsers(): Builder
    {
        $project = Project::withoutGlobalScopes()->findOrFail($this->id_project);
        $teamIds = $this->teams()->pluck('teams.id')->merge($project->teams()->withoutGlobalScopes()->pluck('teams.id'))->unique()->all();
        $linkedIds = $this->users()->pluck('users.id')->all();

        return User::query()
            ->where('id_company', $project->id_company)
            ->where(function (Builder $query) use ($teamIds, $linkedIds): void {
                $query->whereIn('users.id', $linkedIds)
                    ->orWhereHas('teams', fn (Builder $teams) => $teams->withoutGlobalScopes()->whereIn('teams.id', $teamIds))
                    ->orWhere(fn (Builder $query) => $query->permission('tasks.view-all'));
            });
    }

    /**
     * Qué hace (simple):
     * - Dice si depender de estas tareas formaría un ciclo (A espera a B y B espera a A).
     *
     * Paso a paso:
     * - Usa DependencyGraph sobre task_dependencies (in → out).
     *
     * Parámetros:
     * - $dependencyIds: tareas de las que dependería esta.
     *
     * Retorna:
     * - bool: true si hay ciclo.
     *
     * Quién llama a este método y para qué:
     * - TaskRequest::after(): responder 422.
     *
     * A quién llama este método y para qué:
     * - DependencyGraph::wouldCycle().
     *
     * @param  array<int, int>  $dependencyIds
     */
    public function wouldCreateCycle(array $dependencyIds): bool
    {
        // Esta tarea es "out" de sus dependencias; hay ciclo si desde ella (como "in")
        // se llega a alguna de las tareas que pasarían a ser sus dependencias.
        $downstream = DependencyGraph::reachable(self::DEPENDENCIES_TABLE, 'id_task_in', 'id_task_out', [$this->id]);

        return in_array($this->id, $dependencyIds, true) || array_intersect($dependencyIds, $downstream) !== [];
    }

    /**
     * Qué hace (simple):
     * - Guarda quiénes están vinculados a la tarea: responsables y otros vinculados.
     *   El creador nunca se quita (es el registro de quién la creó).
     *
     * Paso a paso:
     * - Junta responsables + vinculados + creador actual.
     * - Marca como borrados (soft delete) los vínculos que ya no vienen.
     * - Agrega o restaura los que faltan sin duplicar.
     * - Actualiza la bandera is_responsible de todos.
     *
     * Parámetros:
     * - $responsibleIds: personas responsables.
     * - $watcherIds: otras personas vinculadas (no responsables).
     * - $creatorId: opcional; se marca is_creator solo al crear la tarea.
     *
     * Retorna:
     * - void: actualiza task_has_user.
     *
     * Quién llama a este método y para qué:
     * - SaveTaskRelations (crear y editar tareas).
     *
     * A quién llama este método y para qué:
     * - pivotQuery() y attachWithoutDuplicating() del trait SyncsSoftDeletePivots.
     *
     * @param  array<int, int>  $responsibleIds
     * @param  array<int, int>  $watcherIds
     */
    public function syncLinkedUsers(array $responsibleIds, array $watcherIds, ?int $creatorId = null): void
    {
        $relation = $this->users();

        if ($creatorId !== null) {
            $this->attachWithoutDuplicating($relation, [$creatorId], ['is_creator' => true]);
        }

        $creators = $this->pivotQuery($relation)->whereNull('deleted_at')->where('is_creator', true)->pluck('id_user')
            ->map(fn (mixed $id): int => (int) $id)->all();

        $keep = array_values(array_unique([...$responsibleIds, ...$watcherIds, ...$creators]));

        $this->softDetach($relation, $this->pivotQuery($relation)->whereNull('deleted_at')->whereNotIn('id_user', $keep)->pluck('id_user')->all());
        $this->attachWithoutDuplicating($relation, $keep);

        $this->pivotQuery($relation)->whereIn('id_user', $keep)->update(['is_responsible' => false]);
        $this->pivotQuery($relation)->whereIn('id_user', $responsibleIds)->update(['is_responsible' => true]);
    }
}
