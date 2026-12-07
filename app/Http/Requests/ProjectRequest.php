<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesCreateOrUpdate;
use App\Http\Requests\Concerns\ResolvesCompany;
use App\Models\Project;
use App\Models\Team;
use App\Rules\SameCompany;
use App\Support\FileRules;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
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
            // Avatar opcional del proyecto (ya viene recortado en cuadrado desde el navegador).
            ...FileRules::image('avatar'),
            // Solo al crear (bloque U): proyecto visible para quien crea y de la misma empresa.
            'copy_from' => $this->route('project') instanceof Project
                ? ['prohibited']
                : ['nullable', 'integer', function (string $attribute, mixed $value, Closure $fail): void {
                    if ($this->visibleSourceQuery()->whereKey((int) $value)->doesntExist()) {
                        $fail('Elige un proyecto que puedas ver y que sea de la misma empresa.');
                    }
                }],
        ];
    }

    /**
     * Qué hace (simple):
     * - Devuelve el proyecto del que se va a copiar la configuración, o null si no se eligió.
     *
     * Paso a paso:
     * - Si "copy_from" viene vacío, devuelve null.
     * - Si no, lo busca con la misma consulta de la validación (visible y misma empresa).
     *
     * Parámetros:
     * - (ninguno; usa los datos ya validados de la petición).
     *
     * Retorna:
     * - ?Project.
     *
     * Quién llama a este método y para qué:
     * - ProjectController::store(): pasárselo a CreateProject.
     *
     * A quién llama este método y para qué:
     * - visibleSourceQuery(): la regla única de qué proyectos se pueden copiar.
     */
    public function copySource(): ?Project
    {
        $id = $this->validated('copy_from');

        return $id === null ? null : $this->visibleSourceQuery()->findOrFail((int) $id);
    }

    /**
     * Qué hace (simple):
     * - Consulta de proyectos que se pueden usar como origen al copiar configuración.
     *
     * Paso a paso:
     * - Proyectos visibles para el usuario (Project::visibleTo) de la empresa del proyecto nuevo.
     *
     * Parámetros:
     * - (ninguno).
     *
     * Retorna:
     * - Builder<Project>.
     *
     * Quién llama a este método y para qué:
     * - rules() (validar copy_from) y copySource() (cargarlo).
     *
     * A quién llama este método y para qué:
     * - Project::visibleTo(), companyId().
     *
     * @return Builder<Project>
     */
    private function visibleSourceQuery(): Builder
    {
        return Project::query()->visibleTo($this->actor())->where('id_company', $this->companyId());
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['id_company' => 'empresa', 'name' => 'nombre', 'teams' => 'teams', 'teams.*' => 'team', 'copy_from' => 'proyecto a copiar', 'avatar' => 'imagen del proyecto'];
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
