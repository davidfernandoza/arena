<?php

namespace App\Http\Requests;

use App\Enums\NotificationEvent;
use App\Enums\NotificationRecipient;
use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Guardar la matriz "evento × destinatario" de avisos de un proyecto (bloque A).
 * Formato: rules[evento][] = destinatario. Un evento que no viene = no avisar.
 */
class ProjectNotificationRulesRequest extends FormRequest
{
    /**
     * Solo quien puede editar el proyecto (ProjectPolicy::update).
     */
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && (bool) $this->user()?->can('update', $project);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $events = array_map(fn (NotificationEvent $event): string => $event->value, NotificationEvent::projectEvents());

        return [
            'rules' => ['array'],
            'rules.*' => ['array'],
            'rules.*.*' => ['string', 'distinct', Rule::enum(NotificationRecipient::class)],
            // Las claves (eventos) se validan aquí porque Rule::enum no revisa claves.
            'rules_keys' => ['array'],
            'rules_keys.*' => [Rule::in($events)],
        ];
    }

    /**
     * Copia las claves de "rules" a "rules_keys" para poder validarlas.
     */
    protected function prepareForValidation(): void
    {
        $rules = $this->input('rules', []);
        $this->merge(['rules_keys' => is_array($rules) ? array_keys($rules) : []]);
    }

    /**
     * Qué hace (simple):
     * - Devuelve las combinaciones elegidas como pares (evento, destinatario).
     *
     * Paso a paso:
     * - Recorre rules[evento][] ya validado y arma la lista plana.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - list<array{0: NotificationEvent, 1: NotificationRecipient}>.
     *
     * Quién llama a este método y para qué:
     * - ProjectNotificationRuleController::update().
     *
     * A quién llama este método y para qué:
     * - NotificationEvent::from(), NotificationRecipient::from().
     *
     * @return list<array{0: NotificationEvent, 1: NotificationRecipient}>
     */
    public function pairs(): array
    {
        $pairs = [];

        foreach ((array) $this->validated('rules', []) as $event => $recipients) {
            foreach ((array) $recipients as $recipient) {
                $pairs[] = [NotificationEvent::from((string) $event), NotificationRecipient::from((string) $recipient)];
            }
        }

        return $pairs;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['rules_keys.*.in' => 'Ese tipo de aviso no se configura por proyecto.'];
    }
}
