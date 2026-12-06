<?php

namespace App\Http\Requests;

use App\Models\Company;
use App\Models\User;
use App\Support\FileRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Paso 1 del asistente: cambiar el nombre temporal de la empresa y, si se quiere, subir el logo.
 * Solo lo puede hacer el dueño mientras el asistente está pendiente.
 */
class OnboardingCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->needsOnboarding();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $companyId = $user instanceof User ? $user->id_company : null;

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique(Company::class)->ignore($companyId)],
            // Logo opcional (bloque V).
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
