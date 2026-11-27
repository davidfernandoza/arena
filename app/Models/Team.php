<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $id_company
 * @property string $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['id_company', 'name'])]
class Team extends Model
{
    use SoftDeletes;

    /**
     * Qué hace (simple):
     * - Devuelve la empresa dueña de este team.
     *
     * Paso a paso:
     * - Usa la columna id_company para buscar la empresa.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - BelongsTo<Company>: relación con la empresa del team.
     *
     * Quién llama a este método y para qué:
     * - Aún no tiene callers directos; se usará en el CRUD de teams para validar la empresa.
     *
     * A quién llama este método y para qué:
     * - Model::belongsTo(): arma la relación inversa con la llave id_company.
     *
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'id_company');
    }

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
     * - Aún no tiene callers directos; se usará para saber quién ve los proyectos/tareas del team.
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
