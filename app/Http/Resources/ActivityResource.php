<?php

namespace App\Http\Resources;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Registro de auditoría con textos en español: quién, qué hizo, sobre qué y qué cambió.
 *
 * @mixin Activity
 */
class ActivityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $causer = $this->causer;

        return [
            'id' => $this->id,
            'event' => $this->event,
            'who' => $causer instanceof User ? $causer->full_name : 'Sistema o invitado',
            'action' => trim($this->label("activity.events.{$this->event}").' '.$this->label("activity.modules.{$this->log_name}")),
            'subject' => (string) $this->getProperty('label', ''),
            'module' => $this->log_name,
            'changes' => $this->changes(),
            'relation' => $this->event === 'relation' ? [
                'name' => $this->label('activity.relations.'.$this->getProperty('relation')),
                'attached' => count((array) $this->getProperty('attached', [])),
                'detached' => count((array) $this->getProperty('detached', [])),
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'created_at_diff' => $this->created_at?->diffForHumans(),
        ];
    }

    /**
     * Qué hace (simple):
     * - Convierte los cambios guardados (antes/después) en una lista fácil de mostrar.
     *
     * Paso a paso:
     * - Lee attribute_changes.attributes (nuevo) y attribute_changes.old (antes).
     * - Traduce el nombre del campo con lang/es/activity.php (si no existe, deja el original).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - array<int, array{field: string, old: mixed, new: mixed}>.
     *
     * Quién llama a este método y para qué:
     * - toArray().
     *
     * A quién llama este método y para qué:
     * - label().
     *
     * @return array<int, array{field: string, old: mixed, new: mixed}>
     */
    private function changes(): array
    {
        $changes = $this->attribute_changes?->toArray() ?? [];
        $new = (array) ($changes['attributes'] ?? []);
        $old = (array) ($changes['old'] ?? []);
        $rows = [];

        foreach ($new as $field => $value) {
            $rows[] = ['field' => $this->label("activity.fields.{$field}", (string) $field), 'old' => $old[$field] ?? null, 'new' => $value];
        }

        return $rows;
    }

    /**
     * Traducción de una clave; si no existe devuelve $fallback (o la clave).
     */
    private function label(string $key, ?string $fallback = null): string
    {
        $value = __($key);

        return is_string($value) && $value !== $key ? $value : ($fallback ?? '');
    }
}
