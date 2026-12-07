<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesCreateOrUpdate;
use App\Http\Requests\Concerns\ResolvesCompany;
use App\Models\Team;
use App\Models\User;
use App\Rules\SameCompany;
use App\Support\FileRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Crear y editar teams. Los miembros deben ser de la misma empresa del team.
 */
class TeamRequest extends FormRequest
{
    use AuthorizesCreateOrUpdate, ResolvesCompany;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id_company' => $this->companyRules(),
            'name' => ['required', 'string', 'max:255'],
            'users' => ['array'],
            'users.*' => ['integer', 'distinct', SameCompany::exists(User::class, $this->companyId())],
            // Un solo líder y debe ser uno de los miembros elegidos.
            'id_leader' => ['nullable', 'integer', Rule::in(array_map('intval', (array) $this->input('users', [])))],
            // Avatar opcional del team (ya viene recortado en cuadrado desde el navegador).
            ...FileRules::image('avatar'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['id_company' => 'empresa', 'name' => 'nombre', 'users' => 'miembros', 'users.*' => 'miembro', 'id_leader' => 'líder', 'avatar' => 'imagen del team'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['id_leader.in' => 'El líder debe ser uno de los miembros del team.'];
    }

    protected function currentCompanyId(): ?int
    {
        $team = $this->route('team');

        return $team instanceof Team ? $team->id_company : null;
    }

    protected function authorizedModel(): string
    {
        return Team::class;
    }
}
