<?php

namespace App\Http\Middleware;

use App\Enums\DocumentType;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                // Usuario con su foto y la empresa con su logo (bloque V).
                // withoutRelations(): no enviar modelos cargados por Spatie (roles, permissions
                // con pivots); solo columnas del usuario + los campos armados aquí abajo.
                'user' => $user === null ? null : [
                    ...$user->withoutRelations()->toArray(),
                    'avatar' => $user->avatarUrl(),
                    // Nombres de sus roles (menú de usuario e inicio).
                    'roles' => $user->getRoleNames()->values()->all(),
                    'company' => $user->company === null ? null : [
                        'id' => $user->company->id,
                        'name' => $user->company->name,
                        'logo' => $user->company->logoUrl(),
                    ],
                ],
                'permissions' => fn (): array => $user?->getAllPermissions()->pluck('name')->all() ?? [],
            ],
            'fileRules' => fn (): array => [
                'extensions' => config('arena.files.extensions'),
                'max_kb' => config('arena.files.max_kb'),
                'max_per_upload' => config('arena.files.max_per_upload'),
                'preview_max_kb' => config('arena.files.preview_max_kb'),
                'preview_max_rows' => config('arena.files.preview_max_rows'),
            ],
            'imageRules' => fn (): array => ['size' => config('arena.images.size')],
            // Submenú "Proyectos" del menú lateral: los N "más trabajados" que la persona
            // puede ver (misma regla que el listado). Más trabajado = tarea creada o
            // actualizada más recientemente; sin tareas, cuenta la fecha del proyecto.
            // El resto está en "Ver todos".
            'navProjects' => fn (): array => $user !== null && $user->can('projects.view')
                ? Project::query()->visibleTo($user)
                    ->withMax('tasks', 'updated_at')
                    ->orderByRaw('tasks_max_updated_at IS NULL')
                    ->orderByDesc('tasks_max_updated_at')
                    ->orderByDesc('updated_at')
                    ->limit(Config::integer('arena.nav_projects_limit'))
                    ->get(['id', 'name', 'id_avatar_file', 'updated_at'])
                    ->map(fn (Project $project): array => ['id' => $project->id, 'name' => $project->name, 'avatar' => $project->avatarUrl()])
                    ->all()
                : [],
            // Tipos de documento para registro, invitación, usuarios y perfil.
            'documentTypes' => fn (): array => DocumentType::options(),
            // Campanita (bloque A): avisos sin leer de la persona.
            'unreadNotifications' => fn (): int => $user?->unreadNotifications()->count() ?? 0,
            // Modal de bienvenida: una sola vez por persona, cuando ya terminó el registro
            // (asistente de empresa o invitación) y ya cambió la contraseña si se le pedía.
            'showWelcome' => fn (): bool => $user !== null
                && $user->welcomed_at === null
                && ! $user->must_change_password
                && ! $user->needsOnboarding(),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
