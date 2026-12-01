<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesCreateOrUpdate;
use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Crear y editar roles. Los roles de sistema (super-administrador y administrador)
 * no se pueden renombrar porque el sistema los busca por su nombre.
 */
class RoleRequest extends FormRequest
{
    use AuthorizesCreateOrUpdate;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $role = $this->route('role');
        $role = $role instanceof Role ? $role : null;

        return [
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique(Role::class)->ignore($role?->id),
                Rule::when($role?->isSystem() ?? false, [Rule::in([$role?->name])]),
            ],
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::in(PermissionCatalog::names())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'nombre', 'permissions' => 'permisos', 'permissions.*' => 'permiso'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['name.in' => 'Este rol es del sistema y no se puede renombrar.'];
    }

    protected function authorizedModel(): string
    {
        return Role::class;
    }
}
