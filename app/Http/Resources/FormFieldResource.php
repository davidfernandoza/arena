<?php

namespace App\Http\Resources;

use App\Models\Attribute;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Campo de un formulario (para el constructor).
 *
 * @mixin Attribute
 */
class FormFieldResource extends JsonResource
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
            'type_label' => $this->type->label(),
            'is_required' => $this->is_required,
            'position' => $this->position,
            'id_model_attribute' => $this->id_model_attribute,
            'options' => $this->whenLoaded('options', fn () => $this->options->map->only(['id', 'name'])),
        ];
    }
}
