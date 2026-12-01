<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesCreateOrUpdate;
use App\Models\Company;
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
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'nombre'];
    }

    protected function authorizedModel(): string
    {
        return Company::class;
    }
}
