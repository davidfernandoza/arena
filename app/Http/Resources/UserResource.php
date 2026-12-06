<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'avatar' => $this->avatarUrl(),
            'id_company' => $this->id_company,
            'company' => new CompanyResource($this->whenLoaded('company')),
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->map->only(['id', 'name'])),
            'teams' => $this->whenLoaded('teams', fn () => $this->teams->map->only(['id', 'name'])),
            'deleted_at' => $this->deleted_at,
        ];
    }
}
