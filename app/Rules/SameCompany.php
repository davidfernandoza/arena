<?php

namespace App\Rules;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Regla reutilizable para vincular registros: el id debe existir, no estar borrado
 * y pertenecer a la misma empresa. Evita que se crucen datos entre empresas.
 */
class SameCompany
{
    /**
     * Qué hace (simple):
     * - Arma la regla "existe en la tabla del modelo, no está borrado y es de la empresa X".
     *
     * Paso a paso:
     * - Usa la tabla real del modelo (sin escribir nombres de tablas a mano).
     * - Filtra por id_company = $companyId y deleted_at nulo.
     *
     * Parámetros:
     * - $model: clase del modelo a validar (ej. User::class, Team::class).
     * - $companyId: empresa a la que deben pertenecer los ids.
     *
     * Retorna:
     * - Exists: regla de validación lista para usar en un Form Request.
     *
     * Quién llama a este método y para qué:
     * - UserRequest (teams del usuario), TeamRequest (miembros del team) y, en
     *   fases siguientes, proyectos/tareas/formularios.
     *
     * A quién llama este método y para qué:
     * - Rule::exists(): regla nativa de Laravel.
     *
     * @param  class-string<Model>  $model
     */
    public static function exists(string $model, int $companyId): Exists
    {
        return Rule::exists($model, 'id')
            ->where('id_company', $companyId)
            ->withoutTrashed();
    }
}
