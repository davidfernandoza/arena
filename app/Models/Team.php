<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Searchable;
use App\Models\Concerns\SyncsSoftDeletePivots;
use Carbon\CarbonImmutable;
use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $id_company
 * @property string $name
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['id_company', 'name'])]
class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use BelongsToCompany, HasFactory, RecordsActivity, Searchable, SoftDeletes, SyncsSoftDeletePivots;

    /**
     * Qué hace (simple):
     * - Devuelve los usuarios que son miembros de este team.
     *
     * Paso a paso:
     * - Cruza la tabla pivote user_in_team (id_team -> id_user).
     * - Incluye created_at/updated_at del pivote.
     * - Ignora las filas del pivote borradas con soft delete.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - BelongsToMany<User>: relación muchos a muchos con los miembros.
     *
     * Quién llama a este método y para qué:
     * - TeamController: listar y sincronizar miembros del team.
     *
     * A quién llama este método y para qué:
     * - Model::belongsToMany(): arma la relación con la tabla user_in_team.
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_in_team', 'id_team', 'id_user')
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }
}
