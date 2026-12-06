<?php

namespace App\Models\Concerns;

use App\Models\Company;
use App\Models\Project;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Auditoría de un modelo: registra creado, editado (solo lo que cambió, con antes/después),
 * borrado y restaurado, con quién lo hizo y su empresa. Nunca registra contraseñas ni
 * tokens (config('arena.activity.hidden')).
 */
trait RecordsActivity
{
    use LogsActivity;

    /**
     * Qué hace (simple):
     * - Define qué y cómo se registra para este modelo.
     *
     * Paso a paso:
     * - Registra los campos editables (fillable), solo los que cambiaron.
     * - Omite los campos sensibles de config y no guarda ediciones sin cambios.
     * - Usa como "módulo" el alias del modelo (task, project, user...).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - LogOptions de spatie/laravel-activitylog.
     *
     * Quién llama a este método y para qué:
     * - LogsActivity (paquete), en cada evento del modelo.
     *
     * A quién llama este método y para qué:
     * - LogOptions (paquete).
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->logExcept(Config::array('arena.activity.hidden'))
            ->dontLogEmptyChanges()
            ->useLogName($this->getMorphClass());
    }

    /**
     * Qué hace (simple):
     * - Antes de guardar cada registro de auditoría, le pone la empresa del modelo y un
     *   nombre legible (para que el historial se entienda aunque el registro se borre).
     *
     * Paso a paso:
     * - id_company = activityCompanyId().
     * - properties.label = activityLabel().
     *
     * Parámetros:
     * - $activity: registro que se va a guardar.
     * - $event: created, updated, deleted, restored o relation.
     *
     * Retorna:
     * - void.
     *
     * Quién llama a este método y para qué:
     * - LogActivityAction (paquete), justo antes de guardar.
     *
     * A quién llama este método y para qué:
     * - activityCompanyId(), activityLabel().
     */
    public function beforeActivityLogged(Model $activity, string $event): void
    {
        $activity->setAttribute('id_company', $this->activityCompanyId());
        $properties = $activity->getAttribute('properties');
        $properties = $properties instanceof Collection ? $properties : new Collection;
        $activity->setAttribute('properties', $properties->put('label', $this->activityLabel()));
    }

    /**
     * Qué hace (simple):
     * - Averigua a qué empresa pertenece el registro auditado.
     *
     * Paso a paso:
     * - Empresa: su propio id. Con id_company: ese. Con id_project o projectId(): la
     *   empresa del proyecto (sin filtros de empresa del usuario).
     * - Sin proyecto pero con companyId() (carpetas de documentos de la empresa, bloque
     *   W): esa empresa.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - int|null.
     *
     * Quién llama a este método y para qué:
     * - beforeActivityLogged() y logRelationChange().
     *
     * A quién llama este método y para qué:
     * - Project sin global scopes.
     */
    public function activityCompanyId(): ?int
    {
        if ($this instanceof Company) {
            return $this->id;
        }

        if ($this->getAttribute('id_company') !== null) {
            return (int) $this->getAttribute('id_company');
        }

        $projectId = method_exists($this, 'projectId') ? $this->projectId() : $this->getAttribute('id_project');
        if (! $projectId && method_exists($this, 'companyId')) {
            return $this->companyId();
        }

        $companyId = $projectId ? Project::withoutGlobalScopes()->whereKey($projectId)->value('id_company') : null;

        return $companyId !== null ? (int) $companyId : null;
    }

    /**
     * Nombre legible del registro (nombre, nombre completo o inicio del comentario).
     */
    public function activityLabel(): string
    {
        $label = $this->getAttribute('name') ?? $this->getAttribute('full_name') ?? $this->getAttribute('comment') ?? '#'.$this->getKey();

        return Str::limit((string) $label, 80);
    }

    /**
     * Qué hace (simple):
     * - Registra en la auditoría que cambiaron los vínculos de este registro (ej. miembros
     *   de un team, grupos de una tarea), con los ids agregados y quitados.
     *
     * Paso a paso:
     * - Si no hubo cambios, no registra nada.
     * - Guarda evento "relation" con el nombre de la relación y los ids.
     *
     * Parámetros:
     * - $relation: nombre de la relación (ej. "users").
     * - $attached: ids agregados o restaurados.
     * - $detached: ids quitados.
     *
     * Retorna:
     * - void.
     *
     * Quién llama a este método y para qué:
     * - SyncsSoftDeletePivots (un solo punto para todos los vínculos).
     *
     * A quién llama este método y para qué:
     * - activity() (paquete).
     *
     * @param  array<int, int>  $attached
     * @param  array<int, int>  $detached
     */
    public function logRelationChange(string $relation, array $attached, array $detached): void
    {
        if ($attached === [] && $detached === []) {
            return;
        }

        activity($this->getMorphClass())
            ->performedOn($this)
            ->event('relation')
            ->withProperties(['relation' => $relation, 'attached' => array_values($attached), 'detached' => array_values($detached)])
            ->log('relation');
    }
}
