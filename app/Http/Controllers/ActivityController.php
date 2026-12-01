<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActivityFilterRequest;
use App\Http\Resources\ActivityResource;
use App\Models\Activity;
use App\Models\User;
use App\Support\SelectOptions;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Config;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pantalla "Actividad": historial de cambios (auditoría) de la empresa.
 */
class ActivityController extends Controller
{
    /**
     * Qué hace (simple):
     * - Lista quién creó, editó, borró o restauró qué en la empresa, con filtros.
     *
     * Paso a paso:
     * - ActivityFilterRequest exige el permiso activity.view.
     * - Filtra por empresa (Activity::visibleTo), módulo, persona y texto.
     * - Pagina, del más reciente al más antiguo.
     *
     * Parámetros:
     * - $request: filtros module, causer, search.
     * - $actor: usuario logueado.
     *
     * Retorna:
     * - Response: página activity/Index.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /activity.
     *
     * A quién llama este método y para qué:
     * - Activity::visibleTo(), ActivityResource, SelectOptions::users().
     */
    public function index(ActivityFilterRequest $request, #[CurrentUser] User $actor): Response
    {
        $filters = $request->validated();

        $activities = Activity::query()
            ->visibleTo($actor)
            ->when($filters['module'] ?? null, fn (Builder $query, string $module) => $query->where('log_name', $module))
            ->when($filters['causer'] ?? null, fn (Builder $query, string $causer) => $query->where('causer_type', (new User)->getMorphClass())->where('causer_id', (int) $causer))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->whereLike('properties->label', "%{$search}%"))
            ->with('causer')
            ->latest('id')
            ->paginate(Config::integer('arena.per_page'))
            ->withQueryString();

        $modules = __('activity.module_names');

        return Inertia::render('activity/Index', [
            'activities' => ActivityResource::collection($activities),
            'filters' => $filters,
            'moduleOptions' => is_array($modules) ? collect($modules)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values()->all() : [],
            'userOptions' => fn () => SelectOptions::users($actor),
        ]);
    }
}
