<?php

namespace App\Http\Requests\Settings;

use App\Enums\NotificationEvent;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Casillas de Configuración → Notificaciones: channels[evento][app|mail] = 1.
 */
class NotificationPreferenceRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = ['channels' => ['array']];

        foreach (NotificationEvent::cases() as $event) {
            $rules["channels.{$event->value}"] = ['array'];
            $rules["channels.{$event->value}.app"] = ['boolean'];
            $rules["channels.{$event->value}.mail"] = ['boolean'];
        }

        return $rules;
    }
}
