<?php

namespace App\Http\Resources;

use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Group
 */
class GroupResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'id_area' => $this->id_area,
            'name' => $this->name,
            'description' => $this->description,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'sprint_number' => $this->sprint_number,
            // Tareas sin cerrar del grupo (bombita roja en sprints ya cerrados, bloque 0.4).
            'open_tasks_count' => $this->whenCounted('open_tasks'),
            'out_groups' => $this->whenLoaded('outGroups', fn () => $this->outGroups->modelKeys()),
        ];
    }
}
