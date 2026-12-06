<?php

namespace App\Http\Controllers;

use App\Enums\RoleType;
use App\Http\Requests\RoleRequest;
use App\Http\Resources\RoleResource;
use App\Models\Role;
use App\Models\User;
use App\Support\PermissionCatalog;
use App\Support\SelectOptions;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * CRUD de roles y sus permisos (bloque K):
 * - Plataforma ve y administra todos.
 * - Una empresa ve las plantillas globales de compañía (solo lectura) y sus roles propios,
 *   que puede crear, editar y borrar.
 */
class RoleController extends Controller
{
    /**
     * Qué hace (simple):
     * - Lista los roles con su tipo, su empresa, sus permisos y cuántos usuarios los
     *   tienen.
     *
     * Paso a paso:
     * - Revisa RolePolicy::viewAny (roles.view).
     * - Plataforma: todos los roles. Empresa: plantillas globales de compañía + los de
     *   su empresa (nunca roles de plataforma ni de otras empresas).
     * - Busca por nombre y, si viene, filtra por tipo (company/platform).
     * - Cuenta usuarios: plataforma, todos; empresa, solo los de su empresa (no ve
     *   cuántos usuarios de otras empresas usan una plantilla).
     * - Envía el catálogo de permisos (empresa: solo los que la persona tiene), las
     *   opciones de tipo y, a plataforma, las empresas.
     *
     * Parámetros:
     * - $request: "search", "type" y "page".
     * - $actor: usuario logueado.
     *
     * Retorna:
     * - Response: página roles/Index.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /roles.
     *
     * A quién llama este método y para qué:
     * - Role::availableTo() / company(): roles que ve una empresa.
     * - PermissionCatalog::groups(): permisos con etiquetas en español.
     * - RoleType::options(), SelectOptions::companies().
     */
    public function index(Request $request, #[CurrentUser] User $actor): Response
    {
        Gate::authorize('viewAny', Role::class);

        $type = RoleType::tryFrom($request->string('type')->toString());
        $isPlatform = $actor->isPlatformUser();

        $roles = Role::query()
            ->unless($isPlatform, fn ($query) => $query->availableTo($actor->id_company)->company())
            ->when($type, fn ($query, RoleType $type) => $query->where('type', $type->value))
            ->with(['permissions:id,name', 'company:id,name'])
            ->withCount(['users' => fn ($query) => $query->unless($isPlatform, fn ($query) => $query->where('id_company', $actor->id_company))])
            ->search($request->string('search')->toString(), ['name'])
            ->orderByRaw('id_company is not null')
            ->orderBy('name')
            ->paginate(Config::integer('arena.per_page'))
            ->withQueryString();

        return Inertia::render('roles/Index', [
            'roles' => RoleResource::collection($roles),
            'permissionGroups' => fn () => PermissionCatalog::groups($isPlatform ? null : $actor->getAllPermissions()->pluck('name')->all()),
            'typeOptions' => fn () => RoleType::options(),
            'companyOptions' => fn () => $isPlatform ? SelectOptions::companies($actor) : [],
            'filters' => ['type' => $type?->value],
        ]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            Role::create([
                'name' => $request->validated('name'),
                'type' => $request->validated('type'),
                'guard_name' => 'web',
                'id_company' => $request->roleCompanyId(),
            ])->syncPermissions($request->validated('permissions', []));
        });

        return $this->backWithSuccess('Rol creado.');
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        DB::transaction(function () use ($request, $role): void {
            $role->update(['name' => $request->validated('name'), 'type' => $request->validated('type')]);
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
