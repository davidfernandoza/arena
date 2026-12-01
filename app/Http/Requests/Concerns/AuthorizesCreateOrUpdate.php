<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Autoriza un Form Request de crear/editar con la Policy del modelo, ANTES de validar
 * (así quien no tiene permiso recibe 403 y no mensajes de validación).
 * El parámetro de ruta se deduce del modelo: Team → {team}, User → {user}.
 */
trait AuthorizesCreateOrUpdate
{
    /**
     * Qué hace (simple):
     * - Decide si el usuario puede crear (POST) o editar (PUT) el registro.
     *
     * Paso a paso:
     * - Busca el registro en la ruta ({team}, {user}...).
     * - Si existe, pregunta a la Policy "update"; si no, "create".
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - bool: false = Laravel responde 403.
     *
     * Quién llama a este método y para qué:
     * - FormRequest, automáticamente, antes de las reglas.
     *
     * A quién llama este método y para qué:
     * - authorizedModel(): clase del modelo.
     * - User::can(): Policy del modelo.
     */
    public function authorize(): bool
    {
        $model = $this->authorizedModel();
        $record = $this->route(Str::camel(class_basename($model)));

        return $record instanceof Model
            ? (bool) $this->user()?->can('update', $record)
            : (bool) $this->user()?->can('create', $model);
    }

    /**
     * Clase del modelo que protege este request.
     *
     * @return class-string<Model>
     */
    abstract protected function authorizedModel(): string;
}
