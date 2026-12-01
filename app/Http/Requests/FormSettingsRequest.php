<?php

namespace App\Http\Requests;

use App\Enums\AttributeType;
use App\Enums\FormType;
use App\Http\Requests\Concerns\AuthorizesCreateOrUpdate;
use App\Http\Requests\Concerns\ResolvesCompany;
use App\Models\Area;
use App\Models\Form;
use App\Models\Group;
use App\Models\Project;
use App\Models\Status;
use App\Models\User;
use App\Rules\SameCompany;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Crear y editar la configuración de un formulario (no sus campos).
 * - Grupo y estado destino: del mismo proyecto y de la empresa del formulario.
 * - Cerrado: lista de usuarios de la misma empresa.
 * - No se puede volver público si tiene campos "lista de registros" (P11).
 */
class FormSettingsRequest extends FormRequest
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
            'description' => ['nullable', 'string', 'max:5000'],
            'type' => ['required', Rule::enum(FormType::class)],
            'task_name_base' => ['required', 'string', 'max:120'],
            'id_group' => ['required', 'integer'],
            'id_status' => ['required', 'integer'],
            'users' => ['array'],
            'users.*' => ['integer', 'distinct', SameCompany::exists(User::class, $this->companyId())],
        ];
    }

    /**
     * Qué hace (simple):
     * - Revisa reglas que cruzan varias tablas: grupo/estado del mismo proyecto y de la
     *   empresa, y que un formulario con "lista de registros" siga cerrado.
     *
     * Paso a paso:
     * - Busca el proyecto del grupo (sin filtros de empresa) y compara su empresa.
     * - Exige que el estado sea de ese proyecto.
     * - Si se pide público y el formulario tiene campos model_attribute → error.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - array<callable>.
     *
     * Quién llama a este método y para qué:
     * - FormRequest, automáticamente.
     *
     * A quién llama este método y para qué:
     * - Consultas a Group, Area, Project y Status.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $areaId = Group::withoutGlobalScopes()->whereKey($this->integer('id_group'))->whereNull('deleted_at')->value('id_area');
                $projectId = $areaId ? Area::withoutGlobalScopes()->whereKey($areaId)->whereNull('deleted_at')->value('id_project') : null;
                $companyId = $projectId ? Project::withoutGlobalScopes()->whereKey($projectId)->whereNull('deleted_at')->value('id_company') : null;

                if ($companyId === null || (int) $companyId !== $this->companyId()) {
                    $validator->errors()->add('id_group', 'El grupo no existe en esta empresa.');

                    return;
                }

                if (! Status::query()->whereKey($this->integer('id_status'))->where('id_project', $projectId)->exists()) {
                    $validator->errors()->add('id_status', 'El estado debe ser del mismo proyecto del grupo.');
                }

                $form = $this->route('form');

                if ($form instanceof Form && $this->input('type') === FormType::Public->value
                    && $form->fields()->where('type', AttributeType::ModelAttribute)->exists()) {
                    $validator->errors()->add('type', 'Un formulario con campos de "lista de registros" debe ser cerrado.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'id_company' => 'empresa',
            'name' => 'nombre',
            'description' => 'descripción',
            'type' => 'tipo',
            'task_name_base' => 'nombre base de la tarea',
            'id_group' => 'grupo',
            'id_status' => 'estado',
            'users.*' => 'usuario',
        ];
    }

    protected function currentCompanyId(): ?int
    {
        $form = $this->route('form');

        return $form instanceof Form ? $form->id_company : null;
    }

    protected function authorizedModel(): string
    {
        return Form::class;
    }
}
