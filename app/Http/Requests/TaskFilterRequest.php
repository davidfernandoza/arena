<?php

namespace App\Http\Requests;

use App\Enums\TaskPriority;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros de la pantalla de tareas (vienen en la URL). La autorización la hace
 * TaskController::index() con TaskPolicy::viewAny.
 */
class TaskFilterRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'group' => ['nullable', 'integer'],
            'sprint' => ['nullable', 'integer'],
            'status' => ['nullable', 'integer'],
            'closed' => ['nullable', Rule::in(['open', 'closed'])],
            'priority' => ['nullable', Rule::enum(TaskPriority::class)],
            'responsible' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:255'],
            'view' => ['nullable', Rule::in(['list', 'board', 'old'])],
            'task' => ['nullable', 'integer'],
        ];
    }

    /**
     * Filtros con su tipo correcto para Task::scopeFilter().
     *
     * @return array{group: int|null, status: int|null, closed: string|null, priority: string|null, responsible: int|null}
     */
    public function filters(): array
    {
        return [
            'group' => $this->filled('group') ? $this->integer('group') : null,
            'sprint' => $this->filled('sprint') ? $this->integer('sprint') : null,
            'status' => $this->filled('status') ? $this->integer('status') : null,
            'closed' => $this->filled('closed') ? $this->string('closed')->toString() : null,
            'priority' => $this->filled('priority') ? $this->string('priority')->toString() : null,
            'responsible' => $this->filled('responsible') ? $this->integer('responsible') : null,
        ];
    }
}
