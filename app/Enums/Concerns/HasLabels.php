<?php

namespace App\Enums\Concerns;

/**
 * Para enums con valores string: lista de valores, etiqueta en español (lang) y
 * opciones para selects. Cada enum define en qué archivo/clave de lang están sus
 * etiquetas con labelKey() (ej. "tasks.priorities").
 */
trait HasLabels
{
    abstract protected static function labelKey(): string;

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Nombre visible en español; si falta la traducción devuelve el valor.
     */
    public function label(): string
    {
        $label = __(static::labelKey().'.'.$this->value);

        return is_string($label) ? $label : $this->value;
    }

    /**
     * Opciones para selects del frontend.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case): array => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
