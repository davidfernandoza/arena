<?php

namespace App\Http\Requests;

use App\Enums\RoleType;
use App\Http\Requests\Concerns\AuthorizesCreateOrUpdate;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Crear y editar roles (ver RolePolicy).
 * - Los roles de sistema (super-administrador, administrador, product manager y cliente)
 *   no se pueden renombrar ni cambiar de tipo porque el sistema los busca por su nombre.
 * - Un rol de compañía nunca puede tener el permiso de plataforma (companies.view-all).
 * - Bloque K:
 *   - Un admin de empresa crea roles solo para su empresa; plataforma elige empresa o
 *     lo deja global. La empresa de un rol no cambia después de crearlo.
 *   - Un rol de empresa siempre es de compañía.
 *   - El nombre es único dentro de la empresa y no puede repetir el de un rol global.
 *   - Quien no es de plataforma solo puede dar permisos que él mismo tiene.
 */
class RoleRequest extends FormRequest
{
    use AuthorizesCreateOrUpdate;

    /**
     * Qué hace (simple):
     * - Arma las reglas del formulario de roles según quién lo usa y si se crea o edita.
     *
     * Paso a paso:
     * - id_company: solo plataforma y solo al crear (vacío = rol global).
     * - name: único donde aplica (ver nameIsUnique()); los de sistema no cambian.
     * - type: de sistema no cambia; de empresa, siempre "company".
     * - permissions: del catálogo; sin el de plataforma salvo rol de plataforma; si no
     *   es plataforma, solo los permisos que la persona tiene.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - array de reglas.
     *
     * Quién llama a este método y para qué:
     * - FormRequest, automáticamente (RoleController::store/update).
     *
     * A quién llama este método y para qué:
     * - editedRole(), roleCompanyId(), PermissionCatalog::names(), User::getAllPermissions().
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $role = $this->editedRole();
        $isSystem = $role?->isSystem() ?? false;
        $companyId = $this->roleCompanyId();
        $isPlatform = $this->actor()->isPlatformUser();

        return [
            'id_company' => $role === null && $isPlatform
                ? ['nullable', 'integer', Rule::exists(Company::class, 'id')->withoutTrashed()]
                : ['prohibited'],
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique(Role::class)->ignore($role?->id)->where(function (Builder $query) use ($companyId): void {
                    // Global: único en todo el sistema. De empresa: único entre los globales y los suyos.
                    if ($companyId !== null) {
                        $query->where(fn (Builder $query) => $query->whereNull('id_company')->orWhere('id_company', $companyId));
                    }
                }),
                Rule::when($isSystem, [Rule::in([$role?->name])]),
            ],
            'type' => [
                'required', Rule::enum(RoleType::class),
                Rule::when($isSystem, [Rule::in([$role?->type->value])]),
                Rule::when($companyId !== null, [Rule::in([RoleType::Company->value])]),
            ],
            'permissions' => ['array'],
            'permissions.*' => [
                'string', Rule::in(PermissionCatalog::names()),
                Rule::when($this->input('type') !== RoleType::Platform->value, [Rule::notIn([Role::PLATFORM_PERMISSION])]),
                Rule::when(! $isPlatform, fn (): array => [Rule::in($this->actor()->getAllPermissions()->pluck('name')->all())]),
            ],
        ];
    }

    /**
     * Qué hace (simple):
     * - Dice de qué empresa es (o será) el rol. null = rol global.
     *
     * Paso a paso:
     * - Editando: la empresa que ya tiene el rol (no cambia).
     * - Creando y es plataforma: la que eligió, o null si la dejó vacía.
     * - Creando y no es plataforma: su propia empresa.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - int|null.
     *
     * Quién llama a este método y para qué:
     * - rules() y RoleController::store().
     *
     * A quién llama este método y para qué:
     * - editedRole(), actor().
     */
    public function roleCompanyId(): ?int
    {
        $role = $this->editedRole();

        if ($role !== null) {
            return $role->id_company;
        }

        if ($this->actor()->isPlatformUser()) {
            return $this->filled('id_company') ? $this->integer('id_company') : null;
        }

        return $this->actor()->id_company;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['id_company' => 'empresa', 'name' => 'nombre', 'type' => 'tipo', 'permissions' => 'permisos', 'permissions.*' => 'permiso'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'Ya existe un rol con ese nombre (en la empresa o como rol general).',
            'name.in' => 'Este rol es del sistema y no se puede renombrar.',
            'type.in' => 'Este rol no puede cambiar de tipo (los de sistema no cambian y los de una empresa son de compañía).',
            'permissions.*.not_in' => 'Un rol de compañía no puede ver ni administrar otras empresas.',
            'permissions.*.in' => 'No puedes dar un permiso que tú no tienes.',
            'id_company.prohibited' => 'La empresa del rol no se puede elegir aquí.',
        ];
    }

    protected function authorizedModel(): string
    {
        return Role::class;
    }

    private function editedRole(): ?Role
    {
        $role = $this->route('role');

        return $role instanceof Role ? $role : null;
    }

    private function actor(): User
    {
        $user = $this->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
