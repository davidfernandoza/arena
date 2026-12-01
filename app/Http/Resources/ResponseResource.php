<?php

namespace App\Http\Resources;

use App\Models\Response;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Respuesta de formulario mostrada en el detalle de la tarea.
 *
 * @mixin Response
 */
class ResponseResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'field' => $this->attribute?->name,
            'value' => $this->displayValue(),
            'files' => FileResource::collection($this->whenLoaded('files')),
        ];
    }
}
