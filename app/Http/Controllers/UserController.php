<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Http\Resources\InvitationResource;
use App\Http\Resources\UserResource;
use App\Models\Invitation;
use App\Models\User;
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
 * CRUD de usuarios de la empresa: datos, contraseña inicial, roles y teams.
 * User no usa el filtro global por empresa; se filtra con User::visibleTo().
 */
class UserController extends Controller
{
    /**
     * Qué hace (simple):
     * - Lista los usuarios que el admin puede ver, con buscador, paginación y la opción
     *   de ver los eliminados para restaurarlos.
     *
     * Paso a paso:
     * - Revisa el permiso users.view.
     * - Filtra por empresa con visibleTo(), por texto (nombre/correo) y por eliminados.
     * - Carga empresa, roles y teams; pagina.
     * - Envía opciones de roles, teams y empresas para el formulario.
     *
     * Parámetros:
     * - $request: "search", "page" y "trashed" (1 = solo eliminados).
     * - $actor: usuario logueado.
     *
     * Retorna:
     * - Response: página users/Index.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /users.
     *
     * A quién llama este método y para qué:
     * - User::visibleTo(), SelectOptions (roles, teams, empresas).
     */
    public function index(Request $request, #[CurrentUser] User $actor): Response
    {
        Gate::authorize('viewAny', User::class);

        $users = User::query()
            ->visibleTo($actor)
            ->when($request->boolean('trashed'), fn ($query) => $query->onlyTrashed())
            ->with(['company:id,name', 'roles:id,name', 'teams:id,name,id_avatar_file'])
            ->search($request->string('search')->toString(), ['full_name', 'email'])
            ->latest('id')
            ->paginate(Config::integer('arena.per_page'))
            ->withQueryString();

        return Inertia::render('users/Index', [
            'users' => UserResource::collection($users),
            'roleOptions' => fn () => SelectOptions::roles($actor),
            'inviteRoleOptions' => fn () => SelectOptions::roles($actor, companyOnly: true),
            'teamOptions' => fn () => SelectOptions::teams(),
            'companyOptions' => fn () => SelectOptions::companies($actor),
            'filters' => ['trashed' => $request->boolean('trashed')],
            // Invitaciones pendientes (la empresa la filtra CompanyScope; plataforma ve todas).
            'invitations' => fn () => $actor->can('users.create')
                ? InvitationResource::collection(
                    Invitation::query()->pending()
                        ->with(['role:id,name', 'teams:id,name,id_avatar_file', 'company:id,name'])
                        ->latest('id')->limit(Config::integer('arena.per_page'))->get(),
                )
                : [],
        ]);
    }

    /**
     * Qué hace (simple):
     * - Crea un usuario con su contraseña inicial, roles y teams. Toca contraseñas.
     *
     * Paso a paso:
     * - Revisa el permiso users.create.
     * - En una transacción: crea el usuario con el correo ya verificado (no hay envío
     *   de correos en el MVP), asigna roles y teams.
     *
     * Parámetros:
     * - $request: datos validados por UserRequest.
     *
     * Retorna:
     * - RedirectResponse: vuelve a la lista con aviso.
     *
     * Quién llama a este método y para qué:
     * - Ruta POST /users.
     *
     * A quién llama este método y para qué:
     * - saveRelations(): roles y teams.
     */
    public function store(UserRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $user = new User([
                ...$request->safe()->only(['full_name', 'document_type', 'document_number', 'email', 'password']),
                'id_company' => $request->companyId(),
            ]);
            $user->email_verified_at = now();
            $user->save();

            $this->saveRelations($user, $request);
        });

        return $this->backWithSuccess('Usuario creado.');
    }

    /**
     * Qué hace (simple):
     * - Edita un usuario. La contraseña solo cambia si se escribe una nueva. Toca contraseñas.
     *
     * Paso a paso:
     * - Revisa UserPolicy::update (misma empresa y protección de usuarios de plataforma).
     * - En una transacción: actualiza datos, contraseña opcional, roles y teams.
     *
     * Parámetros:
     * - $request: datos validados por UserRequest.
     * - $user: usuario a editar.
     *
     * Retorna:
     * - RedirectResponse: vuelve a la lista con aviso.
     *
     * Quién llama a este método y para qué:
     * - Ruta PUT /users/{user}.
     *
     * A quién llama este método y para qué:
     * - saveRelations(): roles y teams.
     */
    public function update(UserRequest $request, User $user): RedirectResponse
    {
        DB::transaction(function () use ($request, $user): void {
            $user->fill([
                ...$request->safe()->only(['full_name', 'document_type', 'document_number', 'email']),
                'id_company' => $request->companyId(),
            ]);

            if ($request->filled('password')) {
                $user->password = $request->string('password')->toString();
            }

            $user->save();

            $this->saveRelations($user, $request);
        });

        return $this->backWithSuccess('Usuario actualizado.');
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $user->delete();

        return $this->backWithSuccess('Usuario eliminado.');
    }

    public function restore(User $user): RedirectResponse
    {
        Gate::authorize('restore', $user);

        $user->restore();

        return $this->backWithSuccess('Usuario restaurado.');
    }

    /**
     * Qué hace (simple):
     * - Guarda los roles y teams del usuario.
     *
     * Paso a paso:
     * - Reemplaza los roles por los enviados (Spatie syncRoles).
     * - Sincroniza los teams sin duplicar vínculos (soft delete en user_in_team).
     *
     * Parámetros:
     * - $user: usuario ya guardado.
     * - $request: roles y teams validados.
     *
     * Retorna:
     * - void: actualiza model_has_roles y user_in_team.
     *
     * Quién llama a este método y para qué:
     * - store() y update().
     *
     * A quién llama este método y para qué:
     * - User::syncRoles() y User::syncPivot().
     */
    private function saveRelations(User $user, UserRequest $request): void
    {
        $user->syncRoles(array_map('intval', $request->validated('roles', [])));
        $user->syncPivot($user->teams(), $request->validated('teams', []));
    }
}
