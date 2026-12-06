<?php

namespace App\Http\Resources;

use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Role
 */
class RoleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'is_system' => $this->isSystem(),
            // Bloque K: global (plantilla o plataforma) o propio de una empresa.
            'id_company' => $this->id_company,
            'company_name' => $this->whenLoaded('company', fn () => $this->company?->name),
            'is_global' => $this->isGlobal(),
            'can_update' => (bool) $request->user()?->can('update', $this->resource),
            'can_delete' => (bool) $request->user()?->can('delete', $this->resource),
            'permissions' => $this->whenLoaded('permissions', fn () => $this->permissions->pluck('name')),
            'users_count' => $this->whenCounted('users'),
        ];
    }
}
