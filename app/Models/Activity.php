<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Activity as SpatieActivity;

/**
 * Registro de auditoría (spatie/laravel-activitylog) con la empresa a la que pertenece.
 *
 * @property int|null $id_company
 */
class Activity extends SpatieActivity
{
    use SoftDeletes;

    /**
     * Qué hace (simple):
     * - Filtra los registros que el usuario puede ver: los de su empresa, o todos si es
     *   de plataforma.
     *
     * Paso a paso:
     * - Si no es de plataforma, agrega where id_company = su empresa.
     *
     * Parámetros:
     * - $query: consulta de actividad.
     * - $user: quien consulta.
     *
     * Retorna:
     * - void.
     *
     * Quién llama a este método y para qué:
     * - ActivityController::index().
     *
     * A quién llama este método y para qué:
     * - User::isPlatformUser().
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->when(! $user->isPlatformUser(), fn (Builder $query) => $query->where('id_company', $user->id_company));
    }
}
