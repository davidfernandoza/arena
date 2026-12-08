<?php

namespace App\Http\Requests;

use App\Enums\AreaType;
use App\Http\Requests\Concerns\AuthorizesProjectChild;
use App\Models\Area;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\Rule;

/**
 * Crear y editar áreas de un proyecto.
 * - El tipo se elige al crear y no se cambia después (cambiarlo rompería sprints/carpetas).
 * - Tipo sprint exige sprint_days y solo puede haber una área sprint por proyecto (P5).
 */
class AreaRequest extends FormRequest
{
    use AuthorizesProjectChild;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $area = $this->area();
        $type = $area !== null ? $area->type : AreaType::tryFrom($this->string('type')->toString());
        $isSprint = $type === AreaType::Sprint;

        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'type' => $area !== null
                ? ['prohibited']
                : [
                    'required', Rule::enum(AreaType::class),
                    Rule::when($isSprint, [
                        Rule::unique(Area::class, 'type')->where('id_project', $this->project()->id)->withoutTrashed(),
                    ]),
                ],
            'sprint_days' => $isSprint
                ? ['required', 'integer', 'min:1', 'max:'.Config::integer('arena.sprint_days_max')]
                : ['prohibited'],
            // Día de inicio del primer sprint (al crear el área); sin fecha = hoy.
            'sprint_start' => $isSprint && $area === null ? ['nullable', 'date'] : ['prohibited'],
            // Grupo de copia por defecto de los sprints: una sección del proyecto que no es sprint.
            'id_copy_group' => $isSprint
                ? ['nullable', 'integer', Rule::in($this->project()->groups()->whereNull('sprint_number')->pluck('groups.id')->all())]
                : ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'nombre', 'description' => 'descripción', 'type' => 'tipo', 'sprint_days' => 'días del sprint', 'sprint_start' => 'inicio del primer sprint', 'id_copy_group' => 'grupo de copia por defecto'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.unique' => 'Este proyecto ya tiene un área de sprints.',
            'type.prohibited' => 'El tipo de un área no se puede cambiar.',
        ];
    }

    private function area(): ?Area
    {
        $area = $this->route('area');

        return $area instanceof Area ? $area : null;
    }

    protected function authorizedModel(): string
    {
        return Area::class;
    }
}
