<?php

namespace App\Http\Resources;

use App\Models\Comment;
use App\Models\User;
use App\Support\RichText;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Comment
 */
class CommentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return [
            'id' => $this->id,
            // HTML limpio; los comentarios viejos en texto plano se pasan a párrafos.
            'comment' => RichText::fromStored($this->comment),
            'author' => $this->whenLoaded('author', fn () => $this->author?->toRef()),
            'created_at' => $this->created_at?->toIso8601String(),
            'created_at_diff' => $this->created_at?->diffForHumans(),
            'edited' => $this->updated_at !== null && $this->created_at !== null && $this->updated_at->greaterThan($this->created_at),
            'mentions' => $this->whenLoaded('mentions', fn () => $this->mentions->map->only(['id', 'full_name'])),
            'seen_by' => $this->whenLoaded('viewers', fn () => $this->viewers
                ->reject(fn (User $viewer): bool => $viewer->id === $this->id_user)
                ->map->only(['id', 'full_name'])
                ->values()),
            // La tarea ya se validó como visible al abrirla; aquí solo autor/permiso
            // (las rutas de editar/borrar vuelven a validar todo con CommentPolicy).
            'can_update' => $user instanceof User && $user->id === $this->id_user,
            'can_delete' => $user instanceof User && ($user->id === $this->id_user || $user->can('comments.delete')),
            'files' => FileResource::collection($this->whenLoaded('files')),
            'replies' => self::collection($this->whenLoaded('replies')),
        ];
    }
}
