<?php

namespace App\Models\Concerns;

use App\Models\Company;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Aísla un modelo por empresa (columna id_company).
 * Se usa en Team, Project y Form. User no lo lleva porque el login busca por email.
 *
 * @property int $id_company
 */
trait BelongsToCompany
{
    /**
     * Qué hace (simple):
     * - Activa el filtro por empresa y llena la empresa al crear.
     *
     * Paso a paso:
     * - Registra CompanyScope para que toda consulta filtre por empresa.
     * - Al crear, si no viene id_company, pone la empresa del usuario logueado.
     * - Si viene id_company se respeta (el Form Request decide si el usuario puede mandarlo).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - void: registra el scope y el evento "creating".
     *
     * Quién llama a este método y para qué:
     * - Eloquent, automáticamente, al arrancar el modelo que usa el trait.
     *
     * A quién llama este método y para qué:
     * - static::addGlobalScope(): agrega el filtro por empresa.
     * - static::creating(): llena id_company antes de guardar.
     */
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope(new CompanyScope);

        static::creating(function (self $model): void {
            $user = Auth::user();

            if (blank($model->id_company) && $user instanceof User) {
                $model->id_company = $user->id_company;
            }
        });
    }

    /**
     * Qué hace (simple):
     * - Devuelve la empresa dueña del registro.
     *
     * Paso a paso:
     * - Usa la columna id_company para buscar la empresa.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - BelongsTo<Company>: relación con la empresa.
     *
     * Quién llama a este método y para qué:
     * - Controladores y vistas que muestran o validan la empresa del registro.
     *
     * A quién llama este método y para qué:
     * - Model::belongsTo(): arma la relación con la llave id_company.
     *
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'id_company');
    }
}
