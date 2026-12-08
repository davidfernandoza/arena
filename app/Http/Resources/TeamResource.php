<?php

namespace App\Http\Resources;

use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Team
 */
class TeamResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'avatar' => $this->avatarUrl(),
            // Team por defecto ("Administrativo"): no se puede borrar.
            'is_default' => (bool) $this->is_default,
            'id_company' => $this->id_company,
            'company' => new CompanyResource($this->whenLoaded('company')),
            'users' => $this->whenLoaded('users', fn () => $this->users->map->only(['id', 'full_name'])),
            // Líder del team (bloque T): id del miembro con is_leader en user_in_team, o null.
            'id_leader' => $this->whenLoaded('leaders', fn () => $this->leaders->first()?->id),
        ];
    }
}
