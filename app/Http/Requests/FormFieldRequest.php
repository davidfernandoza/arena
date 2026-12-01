<?php

namespace App\Http\Requests;

use App\Enums\AttributeType;
use App\Enums\FormType;
use App\Models\Attribute;
use App\Models\Form;
use App\Models\ModelAttribute;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Crear y editar un campo (attribute) de un formulario.
 * - Máximo un campo "nombre de la tarea" por formulario.
 * - "Lista de opciones" exige al menos una opción.
 * - "Lista de registros" exige elegir el catálogo y solo en formularios cerrados (P11).
 */
class FormFieldRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('update', $this->form());
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_required' => $this->boolean('is_required')]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $type = AttributeType::tryFrom($this->string('type')->toString());

        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'type' => ['required', Rule::enum(AttributeType::class)],
            'is_required' => ['boolean'],
            'position' => ['required', 'integer', 'min:0'],
            'id_model_attribute' => $type === AttributeType::ModelAttribute
                ? ['required', 'integer', Rule::exists(ModelAttribute::class, 'id')->withoutTrashed()]
                : ['prohibited'],
            'options' => $type === AttributeType::Options ? ['required', 'array', 'min:1'] : ['prohibited'],
            'options.*.id' => ['nullable', 'integer'],
            'options.*.name' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Qué hace (simple):
     * - Reglas que dependen de otros campos del formulario: un solo "nombre de la tarea"
     *   y "lista de registros" solo en formularios cerrados.
     *
     * Paso a paso:
     * - Cuenta otros campos task_name del formulario (sin contar el que se edita).
     * - Revisa el tipo del formulario si el campo es model_attribute.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - array<callable>.
     *
     * Quién llama a este método y para qué:
     * - FormRequest, automáticamente.
     *
     * A quién llama este método y para qué:
     * - Form::fields().
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $type = $this->input('type');
                $field = $this->route('field');
                $fieldId = $field instanceof Attribute ? $field->id : null;

                if ($type === AttributeType::TaskName->value && $this->form()->fields()
                    ->where('type', AttributeType::TaskName)
                    ->when($fieldId !== null, fn ($query) => $query->whereKeyNot($fieldId))
                    ->exists()) {
                    $validator->errors()->add('type', 'El formulario ya tiene un campo "nombre de la tarea".');
                }

                if ($type === AttributeType::ModelAttribute->value && $this->form()->type !== FormType::Closed) {
                    $validator->errors()->add('type', 'La "lista de registros" solo se permite en formularios cerrados.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'description' => 'descripción',
            'type' => 'tipo',
            'position' => 'orden',
            'id_model_attribute' => 'lista de registros',
            'options' => 'opciones',
            'options.*.name' => 'opción',
        ];
    }

    public function form(): Form
    {
        $form = $this->route('form');

        abort_unless($form instanceof Form, 404);

        return $form;
    }
}
