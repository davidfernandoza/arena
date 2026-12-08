<?php

namespace App\Models;

use App\Casts\NameCase;
use App\Models\Concerns\RecordsActivity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Estado de las tareas de un proyecto. is_closed = la tarea cuenta como cerrada.
 *
 * @property int $id
 * @property int $id_project
 * @property string $name
 * @property string $color
 * @property bool $is_closed
 * @property int $position
 * @property string|null $description
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['id_project', 'name', 'color', 'is_closed', 'position', 'description'])]
class Status extends Model
{
    use RecordsActivity, SoftDeletes;

    protected $table = 'status';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['name' => NameCase::class, 'is_closed' => 'boolean', 'position' => 'integer'];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'id_project');
    }

    /**
     * Qué hace (simple):
     * - Devuelve las tareas que están en este estado.
     *
     * Paso a paso:
     * - Busca tasks con id_status.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - HasMany<Task>.
     *
     * Quién llama a este método y para qué:
     * - StatusController::destroy(): no borrar un estado con tareas (422).
     *
     * A quién llama este método y para qué:
     * - Model::hasMany().
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'id_status');
    }
}
