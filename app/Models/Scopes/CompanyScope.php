<?php

namespace App\Models\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * @template TModel of Model
 *
 * @implements Scope<TModel>
 */
class CompanyScope implements Scope
{
    /**
     * Qué hace (simple):
     * - Hace que cada consulta solo traiga registros de la empresa del usuario logueado.
     *   Es la regla de seguridad principal del sistema multi empresa.
     *
     * Paso a paso:
     * - Lee el usuario logueado.
     * - Si no hay usuario (comandos, seeders, colas) no filtra nada.
     * - Si el usuario tiene el permiso companies.view-all tampoco filtra (ve todas las empresas).
     * - Si no, agrega "where id_company = empresa del usuario".
     *
     * Parámetros:
     * - $builder: la consulta que se está armando.
     * - $model: el modelo consultado (para saber el nombre real de la columna id_company).
     *
     * Retorna:
     * - void: modifica la consulta recibida.
     *
     * Quién llama a este método y para qué:
     * - Eloquent, automáticamente, en cada consulta de un modelo con BelongsToCompany.
     *
     * A quién llama este método y para qué:
     * - Auth::user(): saber quién está consultando.
     * - User::isPlatformUser(): revisar si puede ver otras empresas.
     *
     * @param  Builder<covariant TModel>  $builder
     * @param  TModel  $model
     */
    public function apply(Builder $builder, Model $model): void
    {
        $user = Auth::user();

        if (! $user instanceof User || $user->isPlatformUser()) {
            return;
        }

        $builder->where($model->qualifyColumn('id_company'), $user->id_company);
    }
}
