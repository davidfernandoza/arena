<?php

namespace App\Http\Requests\Settings;

use App\Concerns\DocumentValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Support\FileRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class ProfileUpdateRequest extends FormRequest
{
    use DocumentValidationRules, ProfileValidationRules;

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if (config('fortify.lowercase_usernames') && is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Foto de perfil opcional (bloque V): ya viene recortada en cuadrado desde el navegador.
        return [
            ...$this->profileRules($this->user()->id),
            ...$this->documentRules($this->input('document_type'), $this->user()->id),
            ...FileRules::image('avatar'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['avatar' => 'foto de perfil', ...$this->documentAttributes()];
    }
}
