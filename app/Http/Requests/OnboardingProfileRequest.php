<?php

namespace App\Http\Requests;

use App\Concerns\DocumentValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use App\Support\FileRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Paso "Tus datos" del asistente: nombre, documento (tipo + número, sin repetir) y
 * foto de perfil opcional de quien registró la empresa.
 */
class OnboardingProfileRequest extends FormRequest
{
    use DocumentValidationRules, ProfileValidationRules;

    /**
     * Solo quien está haciendo el asistente de su empresa.
     */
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
        return [
            'full_name' => $this->nameRules(),
            ...$this->documentRules($this->input('document_type'), $this->user()->id),
            ...FileRules::image('avatar'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['full_name' => 'nombre completo', 'avatar' => 'foto de perfil', ...$this->documentAttributes()];
    }
}
