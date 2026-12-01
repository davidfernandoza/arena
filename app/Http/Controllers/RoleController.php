<?php

namespace App\Http\Controllers;

use App\Http\Requests\RoleRequest;
use App\Http\Resources\RoleResource;
use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * CRUD de roles y sus permisos. Solo usuarios de plataforma (los roles son globales).
 */
class RoleController extends Controller
{
    /**
     * Qué hace (simple):
     * - Lista los roles con sus permisos y cuántos usuarios los tienen.
     *
     * Paso a paso:
     * - Revisa RolePolicy::viewAny (plataforma + roles.view).
     * - Busca por nombre, carga permisos y cuenta usuarios, pagina.
     * - Envía el catálogo de permisos agrupado para los checkboxes.
     *
     * Parámetros:
     * - $request: "search" y "page".
     *
     * Retorna:
     * - Response: página roles/Index.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /roles.
     *
     * A quién llama este método y para qué:
     * - PermissionCatalog::groups(): permisos con etiquetas en español.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Role::class);

        $roles = Role::query()
            ->with('permissions:id,name')
            ->withCount('users')
            ->search($request->string('search')->toString(), ['name'])
            ->orderBy('name')
            ->paginate(Config::integer('arena.per_page'))
            ->withQueryString();

        return Inertia::render('roles/Index', [
            'roles' => RoleResource::collection($roles),
            'permissionGroups' => fn () => PermissionCatalog::groups(),
        ]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            Role::create(['name' => $request->validated('name'), 'guard_name' => 'web'])
                ->syncPermissions($request->validated('permissions', []));
        });

        return $this->backWithSuccess('Rol creado.');
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        DB::transaction(function () use ($request, $role): void {
            $role->update(['name' => $request->validated('name')]);
            $role->syncPermissions($request->validated('permissions', []));
        });

        return $this->backWithSuccess('Rol actualizado.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        Gate::authorize('delete', $role);

        $role->delete();

        return $this->backWithSuccess('Rol eliminado.');
    }
}
