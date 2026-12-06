<?php

namespace App\Http\Requests;

use App\Enums\TaskPriority;
use App\Models\Project;
use App\Models\Status;
use App\Models\Task;
use App\Models\Team;
use App\Rules\SameCompany;
use App\Support\RichText;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Crear y editar tareas. Todo vínculo debe ser del mismo proyecto o de la misma
 * empresa del proyecto (las tareas no tienen id_company propio).
 */
class TaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->task();

        return $task !== null
            ? (bool) $this->user()?->can('update', $task)
            : (bool) $this->user()?->can('create', [Task::class, $this->project()]);
    }

    /**
     * Qué hace (simple):
     * - Reglas para crear una tarea (todo el formulario) o editarla (bloque 0.1: se edita
     *   campo por campo en el detalle, así que al editar cada regla es "sometimes": solo se
     *   valida lo que llegó y lo que no llegó no se toca).
     *
     * Paso a paso:
     * - Al crear: nombre, estado, prioridad y al menos un grupo son obligatorios.
     * - Al editar: los mismos campos son obligatorios solo si vienen.
     * - Responsable (uno solo) y personas vinculadas deben estar en los teams del proyecto.
     * - Descripción: HTML del editor (se limpia en attributesForTask()).
     *
     * Parámetros:
     * - Ninguno (usa la ruta y el cuerpo de la petición).
     *
     * Retorna:
     * - array: reglas de validación.
     *
     * Quién llama a este método y para qué:
     * - FormRequest, automáticamente (TaskController::store/update).
     *
     * A quién llama este método y para qué:
     * - Project::groups(), Project::members(), SameCompany.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $project = $this->project();
        $companyId = $project->id_company;
        $editing = $this->task() !== null;
        $required = $editing ? ['sometimes', 'required'] : ['required'];
        $optional = $editing ? ['sometimes', 'nullable'] : ['nullable'];
        $members = Rule::in($project->members()->pluck('users.id')->map(fn (mixed $id): int => (int) $id)->all());

        return [
            'name' => [...$required, 'string', 'max:255'],
            'description' => [...$optional, 'string', 'max:'.RichText::MAX_LENGTH],
            'id_status' => [...$required, 'integer', Rule::exists(Status::class, 'id')->where('id_project', $project->id)->withoutTrashed()],
            'priority' => [...$required, Rule::enum(TaskPriority::class)],
            'start_date' => [...$optional, 'date'],
            'end_date' => [...$optional, 'date'],
            'hours' => [...$optional, 'integer', 'min:0', 'max:100000'],
            'groups' => $editing ? ['sometimes', 'array'] : ['required', 'array', 'min:1'],
            'groups.*' => ['integer', 'distinct', Rule::in($project->groups()->pluck('groups.id')->all())],
            'id_responsible' => [...$optional, 'integer', $members],
            'watchers' => [...($editing ? ['sometimes'] : []), 'array'],
            'watchers.*' => ['integer', 'distinct', $members],
            'teams' => [...($editing ? ['sometimes'] : []), 'array'],
            'teams.*' => ['integer', 'distinct', SameCompany::exists(Team::class, $companyId)],
            'dependencies' => [...($editing ? ['sometimes'] : []), 'array'],
            'dependencies.*' => [
                'integer', 'distinct',
                Rule::exists(Task::class, 'id')->where('id_project', $project->id)->withoutTrashed(),
            ],
        ];
    }

    /**
     * Qué hace (simple):
     * - Validaciones que miran varios campos: dependencias en círculo y fechas al revés.
     *
     * Paso a paso:
     * - Dependencias: solo al editar (una tarea nueva no tiene tareas que dependan de ella),
     *   con Task::wouldCreateCycle().
     * - Fechas: compara inicio y entrega usando lo que llegó o, si no llegó, lo que ya tiene
     *   la tarea (al editar solo la fecha de entrega, igual se compara con el inicio guardado).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - array<callable>: validación extra.
     *
     * Quién llama a este método y para qué:
     * - FormRequest, automáticamente.
     *
     * A quién llama este método y para qué:
     * - Task::wouldCreateCycle().
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $task = $this->task();

                if ($task !== null && $this->has('dependencies') && $task->wouldCreateCycle(array_map('intval', (array) $this->input('dependencies', [])))) {
                    $validator->errors()->add('dependencies', 'Estas dependencias forman un ciclo.');
                }

                $start = $this->has('start_date') ? $this->input('start_date') : $task?->start_date?->toDateString();
                $end = $this->has('end_date') ? $this->input('end_date') : $task?->end_date?->toDateString();

                if (is_string($start) && is_string($end) && strtotime($end) !== false && strtotime($start) !== false && strtotime($end) < strtotime($start)) {
                    $validator->errors()->add($this->has('end_date') ? 'end_date' : 'start_date', 'La fecha de entrega no puede ser antes del inicio.');
                }
            },
        ];
    }

    /**
     * Qué hace (simple):
     * - Datos propios de la tarea que llegaron en la petición (sin vínculos), con la
     *   descripción ya limpia.
     *
     * Paso a paso:
     * - Toma solo los campos validados presentes (lo que no llegó no se toca).
     * - Si llegó la descripción, la pasa por RichText::sanitize() permitiendo como imagen
     *   solo archivos de esta tarea (al crear, ninguno).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - array<string, mixed>: atributos para fill().
     *
     * Quién llama a este método y para qué:
     * - TaskController::store() y update().
     *
     * A quién llama este método y para qué:
     * - RichText::sanitize(), Task::files().
     *
     * @return array<string, mixed>
     */
    public function attributesForTask(): array
    {
        $attributes = $this->safe()->only(['name', 'description', 'priority', 'start_date', 'end_date', 'hours', 'id_status']);

        if (array_key_exists('description', $attributes)) {
            $fileIds = $this->task()?->files()->pluck('files.id')->map(fn (mixed $id): int => (int) $id)->all() ?? [];
            $attributes['description'] = RichText::sanitize(is_string($attributes['description']) ? $attributes['description'] : null, $fileIds);
        }

        return $attributes;
    }

    /**
     * Qué hace (simple):
     * - Vínculos que llegaron en la petición (solo las claves presentes).
     *
     * Paso a paso:
     * - groups, watchers, teams, dependencies: listas de ids.
     * - id_responsible → "responsible" (un id o null). Si no llegó, no se incluye.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - array: claves presentes para SaveTaskRelations.
     *
     * Quién llama a este método y para qué:
     * - TaskController::store() y update().
     *
     * A quién llama este método y para qué:
     * - FormRequest::validated().
     *
     * @return array{groups?: array<int, int>, watchers?: array<int, int>, teams?: array<int, int>, dependencies?: array<int, int>, responsible?: int|null}
     */
    public function relations(): array
    {
        $relations = [];
        $validated = $this->validated();

        foreach (['groups', 'watchers', 'teams', 'dependencies'] as $key) {
            if (array_key_exists($key, $validated)) {
                $relations[$key] = array_values(array_map('intval', (array) $validated[$key]));
            }
        }

        if (array_key_exists('id_responsible', $validated)) {
            $relations['responsible'] = $validated['id_responsible'] === null ? null : (int) $validated['id_responsible'];
        }

        return $relations;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_responsible.in' => 'El responsable debe estar en un team del proyecto.',
            'watchers.*.in' => 'Las personas vinculadas deben estar en un team del proyecto.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'description' => 'descripción',
            'id_status' => 'estado',
            'priority' => 'prioridad',
            'start_date' => 'fecha de inicio',
            'end_date' => 'fecha de entrega',
            'hours' => 'horas',
            'groups' => 'grupos',
            'groups.*' => 'grupo',
            'id_responsible' => 'responsable',
            'watchers.*' => 'persona vinculada',
            'teams.*' => 'team',
            'dependencies' => 'dependencias',
            'dependencies.*' => 'dependencia',
        ];
    }

    public function project(): Project
    {
        $project = $this->route('project');

        abort_unless($project instanceof Project, 404);

        return $project;
    }

    private function task(): ?Task
    {
        $task = $this->route('task');

        return $task instanceof Task ? $task : null;
    }
}
