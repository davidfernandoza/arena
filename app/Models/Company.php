<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Searchable;
use Carbon\CarbonImmutable;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $name
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['name'])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory, RecordsActivity, Searchable, SoftDeletes;

    /**
     * Qué hace (simple):
     * - Devuelve los usuarios que pertenecen a esta empresa.
     *
     * Paso a paso:
     * - Busca en users los registros cuyo id_company es el id de esta empresa.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - HasMany<User>: relación con los usuarios de la empresa.
     *
     * Quién llama a este método y para qué:
     * - Aún no tiene callers directos; se usará desde el CRUD de usuarios/empresas para listar miembros.
     *
     * A quién llama este método y para qué:
     * - Model::hasMany(): arma la relación uno a muchos con la llave id_company.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'id_company');
    }

    /**
     * Qué hace (simple):
     * - Devuelve los teams (equipos) creados dentro de esta empresa.
     *
     * Paso a paso:
     * - Busca en teams los registros cuyo id_company es el id de esta empresa.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - HasMany<Team>: relación con los teams de la empresa.
     *
     * Quién llama a este método y para qué:
     * - DatabaseSeeder::run(): crea el team "Desarrollo" de Panthera.
     *
     * A quién llama este método y para qué:
     * - Model::hasMany(): arma la relación uno a muchos con la llave id_company.
     *
     * @return HasMany<Team, $this>
     */
    public function teams(): HasMany
    {
        return $this->hasMany(Team::class, 'id_company');
    }
}
