<?php

namespace App\Http\Requests;

use App\Models\Company;
use App\Models\User;
use App\Support\FileRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Módulo "Mi empresa": el administrador (rol de compañía con companies.update) cambia
 * el nombre y el logo de su propia empresa. No puede desactivarla.
 */
class MyCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('updateOwn', Company::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique(Company::class)->ignore($user instanceof User ? $user->id_company : null)],
            ...FileRules::image('logo'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'nombre de la empresa', 'logo' => 'logo'];
    }
}
