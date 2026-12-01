<?php

namespace App\Http\Resources;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Project
 */
class ProjectResource extends JsonResource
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
            'teams' => $this->whenLoaded('teams', fn () => $this->teams->map->only(['id', 'name'])),
            'tasks_count' => $this->whenCounted('tasks'),
        ];
    }
}
