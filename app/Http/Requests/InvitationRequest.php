<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesCreateOrUpdate;
use App\Http\Requests\Concerns\ResolvesCompany;
use App\Models\Invitation;
use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use App\Rules\SameCompany;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Invitar a una persona a una empresa (desde Usuarios o desde el paso 3 del asistente).
 * - Solo se puede invitar con un rol de compañía (nunca de plataforma): una plantilla
 *   global o un rol propio de esa empresa (bloque K).
 * - El correo no puede tener cuenta ni una invitación pendiente en la misma empresa.
 * - Los teams deben ser de esa empresa.
 */
class InvitationRequest extends FormRequest
{
    use AuthorizesCreateOrUpdate, ResolvesCompany;

    /**
     * El correo se guarda en minúsculas: al aceptar se busca por correo + código.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id_company' => $this->companyRules(),
            'full_name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique(User::class, 'email'),
                Rule::unique(Invitation::class, 'email')
                    ->where('id_company', $this->companyId())
                    ->whereNull('accepted_at')
                    ->withoutTrashed(),
            ],
            // Bloque K: plantillas globales de compañía o roles propios de esa empresa.
            'id_role' => ['required', 'integer', Rule::in(Role::query()->availableTo($this->companyId())->company()->pluck('id')->all())],
            'teams' => ['array'],
            'teams.*' => ['integer', 'distinct', SameCompany::exists(Team::class, $this->companyId())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'id_company' => 'empresa', 'full_name' => 'nombre completo', 'email' => 'correo',
            'id_role' => 'rol', 'teams' => 'teams', 'teams.*' => 'team',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Este correo ya tiene una cuenta o una invitación pendiente.',
            'id_role.in' => 'Solo se puede invitar con un rol de compañía de esta empresa.',
        ];
    }

    protected function currentCompanyId(): ?int
    {
        return null;
    }

    protected function authorizedModel(): string
    {
        return Invitation::class;
    }
}
