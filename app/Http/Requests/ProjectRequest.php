<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesCreateOrUpdate;
use App\Http\Requests\Concerns\ResolvesCompany;
use App\Models\Project;
use App\Models\Team;
use App\Rules\SameCompany;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Crear y editar proyectos. Los teams deben ser de la misma empresa del proyecto.
 */
class ProjectRequest extends FormRequest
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
            'teams' => ['array'],
            'teams.*' => ['integer', 'distinct', SameCompany::exists(Team::class, $this->companyId())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['id_company' => 'empresa', 'name' => 'nombre', 'teams' => 'teams', 'teams.*' => 'team'];
    }

    protected function currentCompanyId(): ?int
    {
        $project = $this->route('project');

        return $project instanceof Project ? $project->id_company : null;
    }

    protected function authorizedModel(): string
    {
        return Project::class;
    }
}
