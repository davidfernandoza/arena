<?php

namespace App\Models;

use App\Enums\AreaType;
use App\Models\Concerns\RecordsActivity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Área de un proyecto: general (ej. Backlog), sprint (cada grupo es un sprint)
 * o document (los grupos son carpetas de documentos).
 *
 * @property int $id
 * @property int $id_project
 * @property string $name
 * @property string|null $description
 * @property AreaType $type
 * @property int|null $sprint_days
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['id_project', 'name', 'description', 'type', 'sprint_days'])]
class Area extends Model
{
    use RecordsActivity, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['type' => AreaType::class, 'sprint_days' => 'integer'];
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
     * - Devuelve los grupos del área (sprints, listas o carpetas según el tipo).
     *
     * Paso a paso:
     * - Busca groups con id_area, el más nuevo al final.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - HasMany<Group>.
     *
     * Quién llama a este método y para qué:
     * - ProjectController::show() y CreateProject.
     *
     * A quién llama este método y para qué:
     * - Model::hasMany().
     *
     * @return HasMany<Group, $this>
     */
    public function groups(): HasMany
    {
        return $this->hasMany(Group::class, 'id_area')->orderBy('id');
    }
}
