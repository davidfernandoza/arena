<?php

namespace App\Http\Requests;

use App\Enums\AreaType;
use App\Http\Requests\Concerns\AuthorizesProjectChild;
use App\Models\Area;
use App\Models\Group;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Crear y editar grupos de un proyecto.
 * - Al crear se elige el área (del mismo proyecto y que no sea de sprints: esos grupos
 *   los crea el sistema). Al editar no se mueve de área.
 * - out_groups: grupos a donde se copian las tareas; mismo proyecto y sin ciclos.
 */
class GroupRequest extends FormRequest
{
    use AuthorizesProjectChild;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $projectAreas = Rule::exists(Area::class, 'id')->where('id_project', $this->project()->id)->withoutTrashed();

        return [
            'id_area' => $this->group() !== null
                ? ['prohibited']
                : ['required', 'integer', $projectAreas->whereNot('type', AreaType::Sprint->value)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'out_groups' => ['array'],
            'out_groups.*' => ['integer', 'distinct', Rule::in($this->project()->groups()->pluck('groups.id')->all())],
        ];
    }

    /**
     * Qué hace (simple):
     * - Rechaza dependencias que formen un ciclo (A copia a B y B copia a A), porque
     *   las tareas se copiarían sin fin.
     *
     * Paso a paso:
     * - Solo aplica al editar (un grupo nuevo no tiene dependencias que lleguen a él).
     * - Usa Group::wouldCreateCycle() con los out_groups enviados.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - array<callable>: validación extra después de rules().
     *
     * Quién llama a este método y para qué:
     * - FormRequest, automáticamente.
     *
     * A quién llama este método y para qué:
     * - Group::wouldCreateCycle().
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $group = $this->group();
                $outIds = array_map('intval', (array) $this->input('out_groups', []));

                if ($group !== null && $group->wouldCreateCycle($outIds)) {
                    $validator->errors()->add('out_groups', 'Estas dependencias forman un ciclo: las tareas se copiarían sin fin.');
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
            'id_area' => 'área',
            'name' => 'nombre',
            'description' => 'descripción',
            'out_groups' => 'grupos dependientes',
            'out_groups.*' => 'grupo dependiente',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['id_area.exists' => 'El área no existe en este proyecto o es de sprints (sus grupos los crea el sistema).'];
    }

    private function group(): ?Group
    {
        $group = $this->route('group');

        return $group instanceof Group ? $group : null;
    }

    protected function authorizedModel(): string
    {
        return Group::class;
    }
}
