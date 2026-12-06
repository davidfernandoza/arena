<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\Rule;

/**
 * Guardar una preferencia de pantalla de la persona (bloque 0.3).
 * Solo claves conocidas y con su forma exacta (nunca se guarda lo que llegue).
 */
class PreferenceRequest extends FormRequest
{
    /** Claves permitidas en users.preferences. */
    public const KEYS = ['tasks.columns', 'tasks.collapsed_statuses'];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Qué hace (simple):
     * - Reglas según la clave: columnas = lista de columnas conocidas; estados plegados =
     *   lista de ids.
     *
     * Paso a paso:
     * - key debe ser una de KEYS.
     * - value es una lista (puede venir vacía).
     * - Cada elemento se valida según la clave.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - array: reglas.
     *
     * Quién llama a este método y para qué:
     * - FormRequest (PreferenceController::update).
     *
     * A quién llama este método y para qué:
     * - Config (arena.task_columns).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $item = $this->input('key') === 'tasks.columns'
            ? ['string', 'distinct', Rule::in(Config::array('arena.task_columns'))]
            : ['integer', 'distinct'];

        return [
            'key' => ['required', 'string', Rule::in(self::KEYS)],
            'value' => ['present', 'array', 'max:100'],
            'value.*' => $item,
        ];
    }
}
