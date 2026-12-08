<?php

namespace App\Http\Resources;

use App\Models\Area;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Area
 */
class AreaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'type' => $this->type->value,
            'sprint_days' => $this->sprint_days,
            'id_copy_group' => $this->id_copy_group,
            // Áreas de documentos de la empresa (bloque W).
            'id_company' => $this->id_company,
            'is_company_wide' => $this->is_company_wide,
            'teams' => $this->whenLoaded('teams', fn () => $this->teams->modelKeys()),
            'users' => $this->whenLoaded('users', fn () => $this->users->modelKeys()),
            'groups' => GroupResource::collection($this->whenLoaded('groups')),
        ];
    }
}
