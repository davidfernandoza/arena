<?php

namespace App\Http\Resources;

use App\Models\Invitation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Invitación pendiente para las listas (Usuarios y asistente). Nunca incluye el código.
 *
 * @mixin Invitation
 */
class InvitationResource extends JsonResource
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
            // Para editar rol y teams en la lista (InvitationList).
            'id_role' => $this->id_role,
            'id_company' => $this->id_company,
            'role' => $this->whenLoaded('role', fn () => $this->role->name),
            'teams' => $this->whenLoaded('teams', fn () => $this->teams->map->toAvatarRef()),
            'company' => $this->whenLoaded('company', fn () => $this->company->name),
            'is_expired' => $this->expires_at->isPast(),
            'expires_at' => $this->expires_at->toIso8601String(),
            'expires_at_diff' => $this->expires_at->diffForHumans(),
        ];
    }
}
