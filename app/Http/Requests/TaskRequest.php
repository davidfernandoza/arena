<?php

namespace App\Http\Requests;

use App\Enums\TaskPriority;
use App\Models\Project;
use App\Models\Status;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use App\Rules\SameCompany;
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $project = $this->project();
        $companyId = $project->id_company;

        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'],
            'id_status' => ['required', 'integer', Rule::exists(Status::class, 'id')->where('id_project', $project->id)->withoutTrashed()],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'hours' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'groups' => $this->task() === null ? ['required', 'array', 'min:1'] : ['array'],
            'groups.*' => ['integer', 'distinct', Rule::in($project->groups()->pluck('groups.id')->all())],
            'responsibles' => ['array'],
            'responsibles.*' => ['integer', 'distinct', SameCompany::exists(User::class, $companyId)],
            'watchers' => ['array'],
            'watchers.*' => ['integer', 'distinct', SameCompany::exists(User::class, $companyId)],
            'teams' => ['array'],
            'teams.*' => ['integer', 'distinct', SameCompany::exists(Team::class, $companyId)],
            'dependencies' => ['array'],
            'dependencies.*' => [
                'integer', 'distinct',
                Rule::exists(Task::class, 'id')->where('id_project', $project->id)->withoutTrashed(),
            ],
        ];
    }

    /**
     * Qué hace (simple):
     * - Rechaza dependencias en círculo (A espera a B y B espera a A).
     *
     * Paso a paso:
     * - Solo al editar (una tarea nueva no tiene tareas que dependan de ella).
     * - Usa Task::wouldCreateCycle().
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
                $ids = array_map('intval', (array) $this->input('dependencies', []));

                if ($task !== null && $task->wouldCreateCycle($ids)) {
                    $validator->errors()->add('dependencies', 'Estas dependencias forman un ciclo.');
                }
            },
        ];
    }

    /**
     * Datos propios de la tarea (sin vínculos).
     *
     * @return array<string, mixed>
     */
    public function attributesForTask(): array
    {
        return $this->safe()->only(['name', 'description', 'priority', 'start_date', 'end_date', 'hours', 'id_status']);
    }

    /**
     * Vínculos enviados (solo las claves presentes en el formulario).
     *
     * @return array<string, array<int, int>>
     */
    public function relations(): array
    {
        $relations = [];

        foreach (['groups', 'responsibles', 'watchers', 'teams', 'dependencies'] as $key) {
            $relations[$key] = array_map('intval', (array) $this->validated($key, []));
        }

        return $relations;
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
            'responsibles.*' => 'responsable',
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
