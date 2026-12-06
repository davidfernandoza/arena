<?php

namespace App\Http\Requests;

use App\Enums\NotificationEvent;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros del módulo Notificaciones (bloque A): solo no leídas, tipo y proyecto.
 */
class NotificationFilterRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'unread' => ['nullable', 'boolean'],
            'type' => ['nullable', Rule::enum(NotificationEvent::class)],
            'project' => ['nullable', 'integer'],
        ];
    }
}
