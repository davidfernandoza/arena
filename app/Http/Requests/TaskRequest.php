<?php

namespace App\Http\Requests;

use App\Enums\TaskPriority;
use App\Models\Group;
use App\Models\Project;
use App\Models\Status;
use App\Models\Task;
use App\Models\Team;
use App\Rules\SameCompany;
use App\Support\RichText;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Config;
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
            // Subtarea: solo al crear; el padre es una tarea del mismo proyecto y como máximo
            // hay arena.max_subtask_depth niveles de subtareas debajo de la tarea principal.
            'id_parent' => $editing ? ['prohibited'] : [
                'nullable', 'integer',
                Rule::exists(Task::class, 'id')->where('id_project', $project->id)->withoutTrashed(),
                function (string $attribute, mixed $value, Closure $fail): void {
                    $max = Config::integer('arena.max_subtask_depth');
                    $parent = Task::query()->find($value);

                    if ($parent !== null && $parent->depth() >= $max) {
                        $fail("Solo se permiten {$max} niveles de subtareas.");
                    }
                },
            ],
            // Respuesta del modal "fecha de cierre después del fin del sprint": ajustar o quitar.
            'sprint_dates' => ['nullable', Rule::in(['adjust', 'clear'])],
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

                // En un sprint, la fecha de cierre no puede pasar el fin del sprint. Si el
                // choque viene de asignar el sprint (groups), el error "sprint_dates" abre el
                // modal (ajustar la fecha o quitar las fechas).
                $sprint = $this->sprintLimit();

                if ($sprint !== null && is_string($end) && strtotime($end) !== false && $end > $sprint->end_date->toDateString()) {
                    $limit = $sprint->end_date->format('d/m/Y');
                    // Modal solo si la tarea ya tenía la fecha y se le asigna el sprint.
                    $askUser = $task !== null && $this->has('groups') && ! $this->has('end_date');
                    $validator->errors()->add(
                        $askUser ? 'sprint_dates' : 'end_date',
                        $askUser
                            ? 'La fecha de cierre ('.date('d/m/Y', (int) strtotime($end)).") pasa el fin de {$sprint->name} ({$limit})."
                            : "La fecha de cierre no puede pasar el fin de {$sprint->name} ({$limit}).",
                    );
                }
            },
        ];
    }

    /**
     * Qué hace (simple):
     * - Aplica la respuesta del modal de sprint antes de validar: "adjust" pone la fecha de
     *   cierre en el fin del sprint; "clear" quita las fechas de inicio y cierre.
     *
     * Paso a paso:
     * - Sin respuesta, no hace nada.
     * - clear: start_date y end_date en null.
     * - adjust: end_date = fin del sprint; si el inicio quedaba después, inicio = inicio del sprint.
     *
     * Quién llama a este método y para qué:
     * - FormRequest (antes de validar).
     *
     * A quién llama este método y para qué:
     * - sprintLimit(): el sprint que pone el tope.
     */
    protected function prepareForValidation(): void
    {
        $choice = $this->input('sprint_dates');

        if ($choice === 'clear') {
            $this->merge(['start_date' => null, 'end_date' => null]);

            return;
        }

        $sprint = $choice === 'adjust' ? $this->sprintLimit() : null;

        if ($sprint === null) {
            return;
        }

        $end = $sprint->end_date->toDateString();
        $start = $this->has('start_date') ? $this->input('start_date') : $this->task()?->start_date?->toDateString();
        $this->merge([
            'end_date' => $end,
            ...(is_string($start) && $start > $end ? ['start_date' => $sprint->start_date?->toDateString()] : []),
        ]);
    }

    /**
     * Qué hace (simple):
     * - Devuelve el sprint que pone el tope de la fecha de cierre de la tarea: entre sus
     *   secciones que son sprints, el que termina primero.
     *
     * Paso a paso:
     * - Toma las secciones enviadas (groups) o, si no se envían, las que ya tiene la tarea.
     * - Busca entre ellas los sprints con fecha de fin y toma el de fin más temprano.
     *
     * Retorna:
     * - Group|null: el sprint, o null si la tarea no está en ningún sprint.
     *
     * Quién llama a este método y para qué:
     * - after() y prepareForValidation().
     *
     * A quién llama este método y para qué:
     * - Group::query().
     */
    private function sprintLimit(): ?Group
    {
        $ids = $this->has('groups')
            ? array_map('intval', array_filter((array) $this->input('groups', []), 'is_numeric'))
            : ($this->task()?->groups()->pluck('groups.id')->map(fn (mixed $id): int => (int) $id)->all() ?? []);

        if ($ids === []) {
            return null;
        }

        return Group::query()
            ->whereKey($ids)
            ->whereNotNull('sprint_number')
            ->whereNotNull('end_date')
            ->orderBy('end_date')
            ->first();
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
        $attributes = $this->safe()->only(['name', 'description', 'priority', 'start_date', 'end_date', 'hours', 'id_status', 'id_parent']);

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
            'hours' => 'tiempo para terminar (horas)',
            'groups' => 'secciones del proyecto',
            'groups.*' => 'sección del proyecto',
            'id_parent' => 'tarea padre',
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
