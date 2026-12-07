<?php

namespace App\Http\Resources;

use App\Models\Project;
use App\Models\Team;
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
            'avatar' => $this->avatarUrl(),
            'id_company' => $this->id_company,
            'company' => new CompanyResource($this->whenLoaded('company')),
            // Cada team con su líder si se cargó (bloque T: los líderes del proyecto son los de sus teams).
            'teams' => $this->whenLoaded('teams', fn () => $this->teams->map(fn (Team $team): array => [
                ...$team->toAvatarRef(),
                'leader' => $team->relationLoaded('leaders') ? $team->leaders->first()?->full_name : null,
            ])),
            'tasks_count' => $this->whenCounted('tasks'),
        ];
    }
}
