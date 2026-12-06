<?php

namespace App\Actions\Forms;

use App\Models\Attribute;
use App\Models\Form;
use App\Models\Option;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Bloque G: crea una copia de un formulario (configuración, campos, opciones y personas
 * permitidas) con un link nuevo y sin respuestas.
 */
class DuplicateForm
{
    /**
     * Qué hace (simple):
     * - Copia un formulario para no armarlo desde cero. La copia se llama
     *   "Copia de …", tiene su propio link, empieza en 0 respuestas y recibe
     *   respuestas.
     *
     * Paso a paso:
     * - En una transacción:
     *   - Copia la configuración (empresa, grupo, estado, tipo, descripción y nombre
     *     base de la tarea) con un nombre nuevo.
     *   - Copia cada campo vigente con su orden y, si tiene, sus opciones.
     *   - Copia las personas permitidas (solo cuentan en formularios cerrados).
     *
     * Parámetros:
     * - $source: formulario original.
     *
     * Retorna:
     * - Form: la copia.
     *
     * Quién llama a este método y para qué:
     * - FormController::duplicate().
     *
     * A quién llama este método y para qué:
     * - Form::create() (el uuid nuevo lo pone Form::booted()).
     * - Attribute / Option: copiar campos y opciones.
     * - SyncsSoftDeletePivots::syncPivot(): copiar personas permitidas.
     */
    public function handle(Form $source): Form
    {
        $source->loadMissing(['fields.options', 'users:id']);

        return DB::transaction(function () use ($source): Form {
            $copy = Form::create([
                'id_company' => $source->id_company,
                'id_group' => $source->id_group,
                'id_status' => $source->id_status,
                'type' => $source->type,
                'name' => Str::limit('Copia de '.$source->name, 255, ''),
                'description' => $source->description,
                'task_name_base' => $source->task_name_base,
                'is_accepting_responses' => true,
            ]);

            $source->fields->each(fn (Attribute $field) => $this->copyField($field, $copy));
            $copy->syncPivot($copy->users(), $source->users->modelKeys());

            return $copy;
        });
    }

    /**
     * Copia un campo y sus opciones al formulario nuevo.
     */
    private function copyField(Attribute $field, Form $copy): void
    {
        $newField = $copy->fields()->create($field->only([
            'id_model_attribute', 'name', 'description', 'type', 'is_required', 'position',
        ]));

        $field->options->each(fn (Option $option) => $newField->options()->create($option->only(['name', 'description'])));
    }
}
