<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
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
                'user' => $user === null ? null : [
                    ...$user->loadMissing('company:id,name,id_logo_file')->toArray(),
                    'avatar' => $user->avatarUrl(),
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
            // Campanita (bloque A): avisos sin leer de la persona.
            'unreadNotifications' => fn (): int => $user?->unreadNotifications()->count() ?? 0,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
