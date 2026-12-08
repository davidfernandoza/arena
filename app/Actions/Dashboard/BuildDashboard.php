<?php

namespace App\Actions\Dashboard;

use App\Enums\AreaType;
use App\Models\Area;
use App\Models\Group;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;

class BuildDashboard
{
    /**
     * Qué hace (simple):
     * - Arma los datos de la pantalla de inicio: cuántas tareas tengo abiertas, vencidas y
     *   por vencer, la lista de mis tareas y el sprint actual de mis proyectos.
     *
     * Paso a paso:
     * - "Mis tareas" = tareas visibles donde soy responsable y su estado no es cerrado
     *   (misma regla de visibilidad y filtros de la pantalla de tareas).
     * - Cuenta abiertas (en proceso, sin cerrar), vencidas (entrega antes de hoy), próximas a
     *   vencer (falta N día, por defecto 1) y sin fecha de cierre.
     * - Lista mis tareas ordenadas por fecha de entrega (sin fecha al final), con tope; si llega
     *   un filtro (las tarjetas del inicio son botones) solo las de ese grupo.
     * - Busca el sprint actual de cada área de sprints de los proyectos que veo, con
     *   cuántas tareas tiene abiertas y cerradas.
     *
     * Parámetros:
     * - $user: usuario logueado.
     * - $filter: 'overdue', 'due_soon', 'no_date' o null/otro (todas las abiertas).
     *
     * Retorna:
     * - array con:
     *   - stats: open, overdue, due_soon, no_date (números).
     *   - filter: el filtro aplicado (o null).
     *   - tasks: mis tareas (id, nombre, proyecto, estado, prioridad, entrega, vencida/pronto).
     *   - sprints: sprint actual por proyecto (nombre, fechas, días restantes, abiertas, cerradas).
     *   - due_soon_days: los días que cuentan como "por vencer".
     *
     * Quién llama a este método y para qué:
     * - DashboardController::__invoke().
     *
     * A quién llama este método y para qué:
     * - Task::visibleTo()/filter(), Project::visibleTo(), Group::tasks().
     *
     * @return array<string, mixed>
     */
    public function handle(User $user, ?string $filter = null): array
    {
        $today = Date::today();
        $soonDays = Config::integer('arena.dashboard.due_soon_days');
        $soonEnd = $today->addDays($soonDays)->endOfDay();
        $mine = fn (): Builder => Task::query()->visibleTo($user)->filter(['responsible' => $user->id, 'closed' => 'open']);
        // Cada tarjeta del inicio es un filtro de "Mis tareas".
        $filters = [
            'overdue' => fn (Builder $query): Builder => $query->where('end_date', '<', $today),
            'due_soon' => fn (Builder $query): Builder => $query->whereBetween('end_date', [$today, $soonEnd]),
            'no_date' => fn (Builder $query): Builder => $query->whereNull('end_date'),
        ];
        $filter = array_key_exists((string) $filter, $filters) ? $filter : null;

        return [
            'stats' => [
                'open' => $mine()->count(),
                'overdue' => $filters['overdue']($mine())->count(),
                'due_soon' => $filters['due_soon']($mine())->count(),
                'no_date' => $filters['no_date']($mine())->count(),
            ],
            'filter' => $filter,
            'tasks' => ($filter === null ? $mine() : $filters[$filter]($mine()))
                ->with(['project:id,name,id_avatar_file', 'status:id,name,color'])
                ->orderByRaw('end_date is null')
                ->orderBy('end_date')
                ->latest('id')
                ->limit(Config::integer('arena.dashboard.tasks_limit'))
                ->get()
                ->map(fn (Task $task): array => [
                    'id' => $task->id,
                    'name' => $task->name,
                    'priority' => $task->priority->value,
                    'priority_label' => $task->priority->label(),
                    'end_date' => $task->end_date?->toDateString(),
                    'is_overdue' => $task->end_date !== null && $task->end_date->lessThan($today),
                    'is_due_soon' => $task->end_date !== null && $task->end_date->betweenIncluded($today, $soonEnd),
                    'project' => $task->project?->toAvatarRef(),
                    'status' => $task->status?->only(['name', 'color']),
                ])
                ->all(),
            'sprints' => $this->currentSprints($user),
            'due_soon_days' => $soonDays,
        ];
    }

    /**
     * Qué hace (simple):
     * - Devuelve el sprint actual (el de mayor número) de cada área de sprints de los
     *   proyectos que el usuario ve, con su avance.
     *
     * Paso a paso:
     * - Busca áreas tipo sprint de proyectos visibles.
     * - Toma su último sprint y cuenta tareas abiertas y cerradas en él.
     *
     * Parámetros:
     * - $user: usuario logueado.
     *
     * Retorna:
     * - array de sprints con proyecto, nombre, fechas, días restantes y conteos.
     *
     * Quién llama a este método y para qué:
     * - handle().
     *
     * A quién llama este método y para qué:
     * - Project::visibleTo() y Group::tasks() con withCount.
     *
     * @return array<int, array<string, mixed>>
     */
    private function currentSprints(User $user): array
    {
        $areas = Area::query()
            ->where('type', AreaType::Sprint)
            ->whereIn('id_project', Project::query()->visibleTo($user)->select('id'))
            ->with('project:id,name,id_avatar_file')
            ->get();

        $closed = fn (Builder $tasks) => $tasks->whereHas('status', fn (Builder $status) => $status->where('is_closed', true));
        $open = fn (Builder $tasks) => $tasks->whereHas('status', fn (Builder $status) => $status->where('is_closed', false));

        return $areas->map(function (Area $area) use ($open, $closed): ?array {
            $sprint = Group::query()
                ->where('id_area', $area->id)
                ->whereNotNull('sprint_number')
                ->withCount(['tasks as open_count' => $open, 'tasks as closed_count' => $closed])
                ->orderByDesc('sprint_number')
                ->first();

            if ($sprint === null) {
                return null;
            }

            return [
                'id' => $sprint->id,
                'name' => $sprint->name,
                'project' => $area->project?->toAvatarRef(),
                'start_date' => $sprint->start_date?->toDateString(),
                'end_date' => $sprint->end_date?->toDateString(),
                'days_left' => $sprint->end_date !== null ? max(0, (int) ceil(Date::now()->diffInDays($sprint->end_date, false))) : null,
                'open_count' => (int) $sprint->getAttribute('open_count'),
                'closed_count' => (int) $sprint->getAttribute('closed_count'),
            ];
        })->filter()->values()->all();
    }
}
