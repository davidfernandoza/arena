<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Catálogo (lista blanca) de columnas de modelos que un formulario puede usar como
 * lista de opciones (campo tipo model_attribute). model = alias del morph map.
 *
 * @property int $id
 * @property string $model
 * @property string $attribute_name_db
 * @property string|null $description
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['model', 'attribute_name_db', 'description'])]
class ModelAttribute extends Model
{
    use SoftDeletes;

    /**
     * Qué hace (simple):
     * - Lista los registros de ese modelo en una empresa, mostrando la columna elegida
     *   (ej. usuarios por full_name), para usarlos como opciones del formulario.
     *
     * Paso a paso:
     * - Convierte el alias (user, team, project) en su clase.
     * - Filtra por la empresa del formulario sin depender de quién está logueado.
     * - Ordena por la columna y devuelve { value: id, label: columna }.
     *
     * Parámetros:
     * - $companyId: empresa del formulario.
     *
     * Retorna:
     * - array<int, array{value:int,label:string}>.
     *
     * Quién llama a este método y para qué:
     * - PublicFormController (opciones al llenar) y SubmitFormRequest (validar el id elegido).
     *
     * A quién llama este método y para qué:
     * - Relation::getMorphedModel().
     *
     * @return array<int, array{value: int, label: string}>
     */
    public function optionsFor(int $companyId): array
    {
        $class = Relation::getMorphedModel($this->model);

        if ($class === null) {
            return [];
        }

        $column = $this->attribute_name_db;

        return $class::withoutGlobalScopes()
            ->where('id_company', $companyId)
            ->whereNull('deleted_at')
            ->orderBy($column)
            ->get(['id', $column])
            ->map(fn (Model $record): array => ['value' => (int) $record->getKey(), 'label' => (string) $record->getAttribute($column)])
            ->values()
            ->all();
    }

    /**
     * Texto visible para un id elegido (ej. el nombre del usuario), o el id si ya no existe.
     */
    public function labelFor(int $id): string
    {
        $class = Relation::getMorphedModel($this->model);
        $label = $class !== null ? $class::withoutGlobalScopes()->whereKey($id)->value($this->attribute_name_db) : null;

        return $label !== null ? (string) $label : (string) $id;
    }
}
