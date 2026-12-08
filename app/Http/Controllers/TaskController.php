<?php

namespace App\Http\Controllers;

use App\Actions\Comments\RecordCommentViews;
use App\Actions\Tasks\CreateTask;
use App\Actions\Tasks\MoveTask;
use App\Actions\Tasks\SaveTaskRelations;
use App\Enums\TaskPriority;
use App\Http\Requests\TaskFilterRequest;
use App\Http\Requests\TaskMoveRequest;
use App\Http\Requests\TaskRequest;
use App\Http\Resources\ActivityResource;
use App\Http\Resources\AreaResource;
use App\Http\Resources\CommentResource;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\StatusResource;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Status;
use App\Models\Task;
use App\Models\User;
use App\Support\SelectOptions;
use Closure;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tareas de un proyecto: vista lista/tablero con filtros, crear, editar, cambiar estado y eliminar.
 */
class TaskController extends Controller
{
    /**
     * Qué hace (simple):
     * - Muestra las tareas del proyecto que el usuario puede ver, con filtros, en lista o
     *   tablero, y los datos para crear/editar.
     *
     * Paso a paso:
     * - Revisa TaskPolicy::viewAny (ve el proyecto o alguna tarea suya).
     * - Lee los filtros validados por TaskFilterRequest.
     * - Busca tareas con Task::visibleTo() + filtros + búsqueda.
     * - Las más nuevas (hasta config arena.tasks_view_limit) van a lista/tablero en su orden.
     * - Las más antiguas que ese límite van a la vista "antiguas" (view=old), paginada.
     * - Si viene ?task=ID (tarea abierta en el panel), la carga si es visible, envía sus
     *   comentarios, su actividad (auditoría), personas mencionables, y registra el "visto"
     *   de sus comentarios.
     * - Envía estados, áreas/grupos (con tareas sin cerrar por grupo, para la bombita de
     *   sprints), opciones de personas/teams/prioridades y tareas para dependencias.
     * - memberOptions: solo personas de los teams del proyecto (responsable/vinculados).
     * - preferences: columnas visibles y estados plegados de la persona (bloque 0.3).
     *
     * Parámetros:
     * - $request: filtros (group, status, closed, priority, responsible, search, view).
     * - $project: proyecto de la ruta.
     * - $actor: usuario logueado.
     *
     * Retorna:
     * - Response: página tasks/Index.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /projects/{project}/tasks.
     *
     * A quién llama este método y para qué:
     * - Task::visibleTo(), Task::filter(), SelectOptions, Resources.
     */
    public function index(TaskFilterRequest $request, Project $project, #[CurrentUser] User $actor, RecordCommentViews $recordCommentViews): Response
    {
        Gate::authorize('viewAny', [Task::class, $project]);

        $limit = Config::integer('arena.tasks_view_limit');
        $visible = fn () => Task::query()->visibleTo($actor)->where('id_project', $project->id);
        $filtered = fn () => $visible()
            ->filter($request->filters())
            ->search($request->string('search')->toString(), ['name']);
        $relations = ['users:id,full_name,id_avatar_file', 'teams:id', 'groups:id', 'dependencies:id'];

        // Las N más nuevas van a la lista/tablero; de la N+1 hacia atrás son "antiguas".
        $oldestRecentId = $filtered()->latest('id')->skip($limit)->value('id');
        $showOld = $request->input('view') === 'old';

        $tasks = $showOld ? collect() : $filtered()
            ->when($oldestRecentId !== null, fn ($query) => $query->where('id', '>', $oldestRecentId))
            ->with($relations)
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        $oldTasks = $showOld && $oldestRecentId !== null
            ? TaskResource::collection($filtered()->where('id', '<=', $oldestRecentId)->with($relations)->latest('id')
                ->paginate(Config::integer('arena.per_page'))->withQueryString())
            : null;

        $openTask = $request->filled('task')
            ? $visible()->with([...$relations, 'files', 'responses.attribute.modelAttribute', 'responses.option', 'responses.files'])->find($request->integer('task'))
            : null;

        if ($openTask !== null) {
            $recordCommentViews->handle($openTask, $actor);
        }

        $project->load(['areas.groups' => fn ($groups) => $groups->withCount([
            'tasks as open_tasks_count' => fn ($tasks) => $tasks->whereHas('status', fn ($status) => $status->where('is_closed', false)),
        ])]);

        return Inertia::render('tasks/Index', [
            'project' => new ProjectResource($project),
            'tasks' => TaskResource::collection($tasks),
            'oldTasks' => $oldTasks,
            'openTask' => $openTask ? new TaskResource($openTask) : null,
            'comments' => fn () => $openTask === null ? [] : CommentResource::collection(
                $openTask->comments()->with(['author:id,full_name,id_avatar_file', 'mentions:id,full_name', 'viewers:id,full_name',
                    'files', 'replies.author:id,full_name,id_avatar_file', 'replies.mentions:id,full_name', 'replies.viewers:id,full_name', 'replies.files'])->get(),
            ),
            'activity' => fn () => $openTask === null ? [] : ActivityResource::collection(
                $openTask->activitiesAsSubject()->with('causer')->latest('id')->limit(Config::integer('arena.activity.task_limit'))->get(),
            ),
            // Familia de la tarea abierta: su tarea padre (si es subtarea) y sus subtareas
            // directas, para enlazarlas desde el detalle.
            'taskFamily' => fn (): ?array => $openTask === null ? null : $this->taskFamily($openTask, $visible),
            'mentionOptions' => fn () => $openTask === null ? [] : $openTask->visibleUsers()->orderBy('full_name')->get(['users.id', 'full_name', 'id_avatar_file'])
                ->map(fn (User $user): array => ['value' => $user->id, 'label' => $user->full_name, 'avatar' => $user->avatarUrl()])->all(),
            'oldCount' => fn () => $oldestRecentId === null ? 0 : $filtered()->where('id', '<=', $oldestRecentId)->count(),
            'filters' => $request->validated(),
            'statuses' => StatusResource::collection($project->statuses),
            'areas' => AreaResource::collection($project->areas),
            'priorities' => TaskPriority::options(),
            'maxSubtaskDepth' => Config::integer('arena.max_subtask_depth'),
            'memberOptions' => fn () => $project->members()->orderBy('full_name')->get(['users.id', 'full_name', 'id_avatar_file'])
                ->map(fn (User $user): array => ['value' => $user->id, 'label' => $user->full_name, 'avatar' => $user->avatarUrl()])->all(),
            'preferences' => [
                // Columnas guardadas que ya no existen (ej. watchers, groups) se ignoran.
                'columns' => array_values(array_intersect(
                    (array) ($actor->preferences['tasks.columns'] ?? Config::array('arena.task_columns')),
                    Config::array('arena.task_columns'),
                )),
                'collapsed_statuses' => $actor->preferences['tasks.collapsed_statuses'] ?? null,
            ],
            'allColumns' => Config::array('arena.task_columns'),
            'userOptions' => fn () => array_values(array_filter(SelectOptions::users($actor), fn (array $option): bool => $option['company_id'] === $project->id_company)),
            'teamOptions' => fn () => array_values(array_filter(SelectOptions::teams(), fn (array $option): bool => $option['company_id'] === $project->id_company)),
            'taskOptions' => fn () => $visible()->orderBy('name')->limit($limit)->get(['id', 'name'])
                ->map(fn (Task $task): array => ['value' => $task->id, 'label' => $task->name])->all(),
        ]);
    }

    public function store(TaskRequest $request, Project $project, CreateTask $createTask, #[CurrentUser] User $actor): RedirectResponse
    {
        $createTask->handle(
            $project,
            Status::findOrFail($request->integer('id_status')),
            $request->attributesForTask(),
            $request->relations(),
            $actor,
        );

        return $this->backWithSuccess('Tarea creada.');
    }

    public function update(TaskRequest $request, Project $project, Task $task, SaveTaskRelations $saveTaskRelations): RedirectResponse
    {
        DB::transaction(function () use ($request, $task, $saveTaskRelations): void {
            $task->fill($request->attributesForTask());

            if ($task->isDirty('id_status')) {
                $task->position = MoveTask::nextPosition($task->id_project, $task->id_status);
            }

            $task->save();
            $saveTaskRelations->handle($task, $request->relations());
        });

        // Edición en el lugar (detalle de la tarea): guarda sin aviso por cada campo.
        if ($request->boolean('inline')) {
            return back();
        }

        return $this->backWithSuccess('Tarea actualizada.');
    }

    /**
     * Qué hace (simple):
     * - Mueve una tarea en el tablero: cambia su columna (estado) y su lugar en ella.
     *
     * Paso a paso:
     * - TaskMoveRequest valida permiso, estado y tarea de referencia del mismo proyecto.
     * - MoveTask guarda estado y orden.
     *
     * Parámetros:
     * - $request: id_status y before_id (null = al final).
     * - $project: proyecto de la ruta.
     * - $task: tarea (del proyecto, por scoped binding).
     * - $moveTask: acción que reordena.
     *
     * Retorna:
     * - RedirectResponse: vuelve al tablero.
     *
     * Quién llama a este método y para qué:
     * - Ruta PATCH /projects/{project}/tasks/{task}/move (tablero kanban).
     *
     * A quién llama este método y para qué:
     * - MoveTask::handle().
     */
    public function move(TaskMoveRequest $request, Project $project, Task $task, MoveTask $moveTask): RedirectResponse
    {
        $moveTask->handle(
            $task,
            $request->integer('id_status'),
            $request->filled('before_id') ? $request->integer('before_id') : null,
        );

        return back();
    }

    public function destroy(Project $project, Task $task): RedirectResponse
    {
        Gate::authorize('delete', $task);

        // Las subtareas (de todos los niveles) se van con su tarea.
        DB::transaction(function () use ($task): void {
            Task::query()->whereKey($task->descendantIds())->get()->each->delete();
            $task->delete();
        });

        return $this->backWithSuccess('Tarea eliminada.');
    }

    /**
     * Qué hace (simple):
     * - Arma la "familia" de una tarea: su tarea padre y sus subtareas directas (cada tarea
     *   solo lista las suyas; las de sus subtareas se ven al abrir cada una).
     *
     * Paso a paso:
     * - Busca el padre (si es subtarea).
     * - Lista las subtareas visibles cuyo padre es esta tarea, en el orden del proyecto, con
     *   su estado y cuántas subtareas tiene cada una.
     *
     * Parámetros:
     * - $task: tarea abierta en el detalle.
     * - $visible: consulta base de tareas que la persona puede ver en el proyecto.
     *
     * Retorna:
     * - array: parent (id, name) solo si $task es subtarea; subtasks (id, name, status: name
     *   y color, is_closed, subtasks_count).
     *
     * Quién llama a este método y para qué:
     * - index(): prop "taskFamily" del detalle de la tarea.
     *
     * A quién llama este método y para qué:
     * - Task::query() con la visibilidad de $visible.
     *
     * @param  Closure(): Builder<Task>  $visible
     * @return array<string, mixed>
     */
    private function taskFamily(Task $task, Closure $visible): array
    {
        $parent = $task->id_parent === null ? null : $visible()->find($task->id_parent, ['id', 'name']);
        $subtasks = $visible()
            ->where('id_parent', $task->id)
            ->with('status:id,name,color,is_closed')
            ->withCount('subtasks')
            ->orderBy('position')
            ->orderBy('id')
            ->get(['id', 'name', 'id_status']);

        return [
            'parent' => $parent === null ? null : ['id' => $parent->id, 'name' => $parent->name],
            'subtasks' => $subtasks->map(fn (Task $subtask): array => [
                'id' => $subtask->id,
                'name' => $subtask->name,
                'status' => $subtask->status?->only(['name', 'color']),
                'is_closed' => (bool) $subtask->status?->is_closed,
                'subtasks_count' => (int) $subtask->getAttribute('subtasks_count'),
            ])->all(),
        ];
    }
}
