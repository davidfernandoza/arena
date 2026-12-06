<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesCreateOrUpdate;
use App\Models\Company;
use App\Support\FileRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Crear y editar empresas. Autoriza con CompanyPolicy antes de validar.
 */
class CompanyRequest extends FormRequest
{
    use AuthorizesCreateOrUpdate;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $company = $this->route('company');

        return [
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique(Company::class)->ignore($company instanceof Company ? $company->id : null),
            ],
            // Desactivar = sus usuarios no pueden entrar. No se puede desactivar la empresa propia.
            'is_active' => [
                'sometimes', 'boolean',
                Rule::when(
                    $company instanceof Company && $company->id === $this->user()?->id_company,
                    ['accepted'],
                ),
            ],
            // Logo opcional (bloque V).
            ...FileRules::image('logo'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'nombre', 'is_active' => 'activa', 'logo' => 'logo'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['is_active.accepted' => 'No puedes desactivar tu propia empresa.'];
    }

    protected function authorizedModel(): string
    {
        return Company::class;
    }
}
