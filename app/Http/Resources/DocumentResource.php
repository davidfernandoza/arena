<?php

namespace App\Http\Resources;

use App\Models\Comment;
use App\Models\Contracts\FileOwner;
use App\Models\FileLink;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Fila del módulo Documentos: el archivo y de dónde viene (tarea, comentario o carpeta).
 *
 * @mixin FileLink
 */
class DocumentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $owner = $this->owner;

        return [
            'id' => $this->id,
            'file' => new FileResource($this->file),
            'origin' => $this->model_name,
            // Proyecto del documento; null = área de documentos de la empresa (bloque W).
            'project_id' => $this->id_project,
            // Carpeta (para filtrar/mostrar), solo si el documento está en una carpeta.
            'folder_id' => $this->model_name === 'group' ? $this->id_model : null,
            'origin_label' => $owner instanceof FileOwner ? $owner->fileOwnerLabel() : '',
            'task_id' => match (true) {
                $owner instanceof Task => $owner->id,
                $owner instanceof Comment => $owner->id_task,
                default => null,
            },
            'created_at' => $this->created_at?->toDateString(),
        ];
    }
}
