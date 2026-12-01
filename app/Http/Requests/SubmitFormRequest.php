<?php

namespace App\Http\Requests;

use App\Enums\AttributeType;
use App\Models\Attribute;
use App\Models\Form;
use App\Support\FileRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\Rule;

/**
 * Envío de un formulario dinámico (público o cerrado). Las reglas se arman según los
 * campos del formulario. "website" es una trampa para robots: debe llegar vacío.
 */
class SubmitFormRequest extends FormRequest
{
    private ?Form $resolvedForm = null;

    public function authorize(): bool
    {
        return $this->form()->canBeFilledBy($this->user());
    }

    /**
     * Qué hace (simple):
     * - Arma las reglas de validación de cada respuesta según el tipo del campo.
     *
     * Paso a paso:
     * - Por cada campo: obligatorio u opcional.
     * - Sí/No: "0" o "1". Texto: máximo 255 (largo: 10.000). Número y fecha: su formato.
     * - Opciones: una de las opciones del campo. Lista de registros: un registro de la
     *   empresa del formulario. Archivo: reglas de FileRules.
     * - Agrega la trampa "website" (debe venir vacía).
     *
     * Parámetros:
     * - Ninguno (lee el formulario de la ruta).
     *
     * Retorna:
     * - array de reglas por "answers.{id}".
     *
     * Quién llama a este método y para qué:
     * - FormRequest, automáticamente.
     *
     * A quién llama este método y para qué:
     * - FileRules y ModelAttribute::optionsFor().
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $form = $this->form();
        $rules = ['website' => ['nullable', 'max:0']];

        foreach ($form->fields as $field) {
            $key = "answers.{$field->id}";
            $presence = $field->is_required ? 'required' : 'nullable';

            if ($field->type === AttributeType::Bin) {
                $rules[$key] = [$presence, 'array', 'max:'.Config::integer('arena.files.max_per_upload')];
                $rules["{$key}.*"] = FileRules::single();

                continue;
            }

            $rules[$key] = [$presence, ...$this->typeRules($field, $form)];
        }

        return $rules;
    }

    /**
     * @return array<int, mixed>
     */
    private function typeRules(Attribute $field, Form $form): array
    {
        return match ($field->type) {
            AttributeType::Boolean => [Rule::in(['0', '1'])],
            AttributeType::Text, AttributeType::TaskName => ['string', 'max:255'],
            AttributeType::LongText => ['string', 'max:10000'],
            AttributeType::Number => ['numeric', 'between:-999999999999,999999999999'],
            AttributeType::Date => ['date'],
            AttributeType::Options => ['integer', Rule::in($field->options->modelKeys())],
            AttributeType::ModelAttribute => ['integer', Rule::in(array_column($field->modelAttribute?->optionsFor($form->id_company) ?? [], 'value'))],
            AttributeType::Bin => [],
        };
    }

    /**
     * Nombres visibles en los errores: el nombre de cada campo.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $names = [];

        foreach ($this->form()->fields as $field) {
            $names["answers.{$field->id}"] = $field->name;
            $names["answers.{$field->id}.*"] = $field->name;
        }

        return $names;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['website.max' => 'No se pudo enviar el formulario.'];
    }

    /**
     * Formulario de la URL (por uuid), sin filtro de empresa: lo puede llenar alguien sin
     * sesión o de otra empresa si es público.
     */
    public function form(): Form
    {
        return $this->resolvedForm ??= Form::findForFilling((string) $this->route('uuid'));
    }
}
