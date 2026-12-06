<?php

namespace App\Http\Resources;

use App\Models\Form;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Form
 */
class FormResource extends JsonResource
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
            'uuid' => $this->uuid,
            'public_url' => route('forms.fill', $this->uuid),
            'id_company' => $this->id_company,
            'company' => new CompanyResource($this->whenLoaded('company')),
            'id_group' => $this->id_group,
            'id_status' => $this->id_status,
            'task_name_base' => $this->task_name_base,
            'task_counter' => $this->task_counter,
            'is_accepting_responses' => $this->is_accepting_responses,
            'users' => $this->whenLoaded('users', fn () => $this->users->modelKeys()),
            'fields' => FormFieldResource::collection($this->whenLoaded('fields')),
        ];
    }
}
