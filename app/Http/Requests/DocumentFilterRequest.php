<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros del módulo Documentos (vienen en la URL). La autorización la hace el controlador.
 */
class DocumentFilterRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'folder' => ['nullable', 'integer'],
            'origin' => ['nullable', Rule::in(['task', 'comment', 'group'])],
            'search' => ['nullable', 'string', 'max:255'],
            // Módulo Documentos de la empresa (bloque W).
            'company' => ['nullable', 'integer'],
            'project' => ['nullable', 'integer'],
        ];
    }
}
