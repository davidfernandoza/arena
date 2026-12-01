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
            'id_company' => $this->id_company,
            'company' => new CompanyResource($this->whenLoaded('company')),
            'users' => $this->whenLoaded('users', fn () => $this->users->map->only(['id', 'full_name'])),
        ];
    }
}
