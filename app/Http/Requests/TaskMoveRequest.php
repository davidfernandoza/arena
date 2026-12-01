<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\Status;
use App\Models\Task;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Mover una tarea en el tablero: estado (columna) y lugar (antes de otra tarea o al final).
 */
class TaskMoveRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task instanceof Task && (bool) $this->user()?->can('update', $task);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $project = $this->route('project');
        $projectId = $project instanceof Project ? $project->id : 0;

        return [
            'id_status' => ['required', 'integer', Rule::exists(Status::class, 'id')->where('id_project', $projectId)->withoutTrashed()],
            'before_id' => ['nullable', 'integer', Rule::exists(Task::class, 'id')->where('id_project', $projectId)->withoutTrashed()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['id_status' => 'estado', 'before_id' => 'posición'];
    }
}
