<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesProjectChild;
use App\Models\Status;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Crear y editar estados de un proyecto (nombre, color, cerrado, orden).
 */
class StatusRequest extends FormRequest
{
    use AuthorizesProjectChild;

    protected function prepareForValidation(): void
    {
        $this->merge(['is_closed' => $this->boolean('is_closed')]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'color' => ['required', 'hex_color'],
            'is_closed' => ['boolean'],
            'position' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'color' => 'color',
            'is_closed' => 'cerrado',
            'position' => 'orden',
            'description' => 'descripción',
        ];
    }

    protected function authorizedModel(): string
    {
        return Status::class;
    }
}
