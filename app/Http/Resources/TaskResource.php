<?php

namespace App\Http\Resources;

use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Task
 */
class TaskResource extends JsonResource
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
            'priority' => $this->priority->value,
            'id_status' => $this->id_status,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'hours' => $this->hours,
            'groups' => $this->whenLoaded('groups', fn () => $this->groups->modelKeys()),
            'teams' => $this->whenLoaded('teams', fn () => $this->teams->modelKeys()),
            'dependencies' => $this->whenLoaded('dependencies', fn () => $this->dependencies->modelKeys()),
            'files' => FileResource::collection($this->whenLoaded('files')),
            'responses' => ResponseResource::collection($this->whenLoaded('responses')),
            'responsibles' => $this->whenLoaded('users', fn () => $this->linkedUsers(responsible: true)),
            'watchers' => $this->whenLoaded('users', fn () => $this->linkedUsers(responsible: false)),
            'creator' => $this->whenLoaded('users', fn () => $this->users->first(fn (User $user): bool => (bool) data_get($user, 'pivot.is_creator'))?->only(['id', 'full_name'])),
        ];
    }

    /**
     * Personas vinculadas: responsables (true) u otras (false), sin contar al creador
     * cuando no es responsable.
     *
     * @return array<int, array<string, mixed>>
     */
    private function linkedUsers(bool $responsible): array
    {
        return $this->users
            ->filter(fn (User $user): bool => (bool) data_get($user, 'pivot.is_responsible') === $responsible
                && ($responsible || ! data_get($user, 'pivot.is_creator')))
            ->map->only(['id', 'full_name'])
            ->values()
            ->all();
    }
}
