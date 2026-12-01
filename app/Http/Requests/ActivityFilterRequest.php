<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Filtros de la pantalla Actividad. Autoriza con el permiso activity.view.
 */
class ActivityFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('activity.view');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'module' => ['nullable', 'string', 'max:50'],
            'causer' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:255'],
        ];
    }
}
