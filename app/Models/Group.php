<?php

namespace App\Models;

use App\Casts\NameCase;
use App\Models\Concerns\HasFiles;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\SyncsSoftDeletePivots;
use App\Models\Contracts\FileOwner;
use App\Support\DependencyGraph;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Grupo de tareas dentro de un área. En un área sprint, cada grupo es un sprint.
 * Las dependencias (group_dependencies) hacen que las tareas que entran a este
 * grupo ("in") se copien a sus grupos "out" (ej. sprint → backlog).
 *
 * @property int $id
 * @property int $id_area
 * @property string $name
 * @property string|null $description
 * @property CarbonImmutable|null $start_date
 * @property CarbonImmutable|null $end_date
 * @property int|null $sprint_number
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['id_area', 'name', 'description', 'start_date', 'end_date', 'sprint_number'])]
class Group extends Model implements FileOwner
{
    use HasFiles, RecordsActivity, SoftDeletes, SyncsSoftDeletePivots;

    public const DEPENDENCIES_TABLE = 'group_dependencies';

    /**
     * Proyecto del registro (para model_has_file.id_project). Ver FileOwner.
     * Bloque W: null si la carpeta es de un área de documentos de la empresa (antes
     * devolvía 0 con un (int) sobre null).
     */
    public function projectId(): ?int
    {
        $projectId = Area::withTrashed()->whereKey($this->id_area)->value('id_project');

        return $projectId !== null ? (int) $projectId : null;
    }

    /**
     * Qué hace (simple):
     * - Devuelve la empresa de la carpeta/grupo, tenga o no proyecto.
     *
     * Paso a paso:
     * - Lee areas.id_company del área (incluye áreas borradas, para el historial).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - int|null.
     *
     * Quién llama a este método y para qué:
     * - RecordsActivity::activityCompanyId(): empresa de la actividad cuando no hay
     *   proyecto (carpetas de documentos de la empresa).
     *
     * A quién llama este método y para qué:
     * - Consulta a Area::withTrashed().
     */
    public function companyId(): ?int
    {
        $companyId = Area::withTrashed()->whereKey($this->id_area)->value('id_company');

        return $companyId !== null ? (int) $companyId : null;
    }

    /**
     * Nombre visible de dónde viene un archivo. Ver FileOwner.
     */
    public function fileOwnerLabel(): string
    {
        return 'Carpeta: '.$this->name;
    }

    /**
     * Un grupo (carpeta) se ve si se ve su área: la de un proyecto si se ve el proyecto;
     * la de la empresa según su acceso (bloque W). Ver FileOwner.
     */
    public function isVisibleTo(User $user): bool
    {
        $area = Area::query()->find($this->id_area);

        return $area !== null && $area->isVisibleTo($user);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['name' => NameCase::class, 'start_date' => 'datetime', 'end_date' => 'datetime', 'sprint_number' => 'integer'];
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'id_area');
    }

    /**
     * Qué hace (simple):
     * - Devuelve las tareas que están en este grupo.
     *
     * Paso a paso:
     * - Cruza group_has_task ignorando vínculos borrados.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - BelongsToMany<Task>.
     *
     * Quién llama a este método y para qué:
     * - CloseSprint: pasar las tareas abiertas al sprint siguiente.
     *
     * A quién llama este método y para qué:
     * - Model::belongsToMany().
     *
     * @return BelongsToMany<Task, $this>
     */
    public function tasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class, 'group_has_task', 'id_group', 'id_task')
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }

    /**
     * Qué hace (simple):
     * - Devuelve los grupos "out": a donde se copian las tareas que entran a este grupo.
     *
     * Paso a paso:
     * - Cruza group_dependencies (id_group_in = este grupo → id_group_out).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - BelongsToMany<Group>.
     *
     * Quién llama a este método y para qué:
     * - GroupController: guardar dependencias. AddTaskToGroups (Fase 3): copiar tareas.
     *
     * A quién llama este método y para qué:
     * - Model::belongsToMany().
     *
     * @return BelongsToMany<Group, $this>
     */
    public function outGroups(): BelongsToMany
    {
        return $this->belongsToMany(self::class, self::DEPENDENCIES_TABLE, 'id_group_in', 'id_group_out')
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }

    /**
     * Qué hace (simple):
     * - Devuelve los ids de todos los grupos a los que llegaría una tarea que entra a los
     *   grupos dados, siguiendo las dependencias en cadena (A → B → C).
     *
     * Paso a paso:
     * - Empieza con los grupos dados.
     * - Por cada nivel busca sus grupos "out" activos.
     * - Guarda los visitados para no dar vueltas infinitas si hubiera un ciclo.
     *
     * Parámetros:
     * - $groupIds: grupos de inicio.
     *
     * Retorna:
     * - array<int, int>: ids alcanzables (sin incluir los de inicio, salvo que se
     *   vuelva a ellos por un ciclo).
     *
     * Quién llama a este método y para qué:
     * - wouldCreateCycle(): detectar ciclos al guardar dependencias.
     * - AddTaskToGroups (Fase 3): saber a qué grupos copiar una tarea.
     *
     * A quién llama este método y para qué:
     * - DependencyGraph::reachable(): recorrido por niveles con visitados.
     *
     * @param  array<int, int>  $groupIds
     * @return array<int, int>
     */
    public static function reachableFrom(array $groupIds): array
    {
        return DependencyGraph::reachable(self::DEPENDENCIES_TABLE, 'id_group_in', 'id_group_out', $groupIds);
    }

    /**
     * Qué hace (simple):
     * - Dice si poner estos grupos "out" crearía un ciclo (A → B → A), que haría
     *   copiar tareas sin fin.
     *
     * Paso a paso:
     * - Si algún out es el mismo grupo, es ciclo.
     * - Si desde los out se puede volver a este grupo, es ciclo.
     *
     * Parámetros:
     * - $outIds: grupos out propuestos.
     *
     * Retorna:
     * - bool: true si hay ciclo.
     *
     * Quién llama a este método y para qué:
     * - GroupRequest::after(): responder 422.
     *
     * A quién llama este método y para qué:
     * - DependencyGraph::wouldCycle().
     *
     * @param  array<int, int>  $outIds
     */
    public function wouldCreateCycle(array $outIds): bool
    {
        return DependencyGraph::wouldCycle(self::DEPENDENCIES_TABLE, 'id_group_in', 'id_group_out', $this->id, $outIds);
    }
}
