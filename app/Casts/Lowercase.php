<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Correos siempre en minúscula y sin espacios ("Ana.Perez@Mail.COM " → "ana.perez@mail.com").
 * Se aplica al guardar, así un mismo correo no queda repetido con distinta forma.
 *
 * @implements CastsAttributes<string|null, string|null>
 */
class Lowercase implements CastsAttributes
{
    /**
     * Qué hace (simple):
     * - Devuelve el correo tal como está guardado (ya quedó en minúscula al guardarlo).
     *
     * Paso a paso:
     * - Retorna el valor sin cambios (null si no hay).
     *
     * Parámetros:
     * - $model, $key, $attributes: los pide Laravel; no se usan.
     * - $value: valor guardado en la base de datos (puede ser null).
     *
     * Retorna:
     * - string|null: el correo guardado.
     *
     * Quién llama a este método y para qué:
     * - Eloquent, al leer el atributo del modelo.
     *
     * A quién llama este método y para qué:
     * - Ninguno.
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : (string) $value;
    }

    /**
     * Qué hace (simple):
     * - Pasa el correo a minúscula y le quita los espacios antes de guardarlo.
     *
     * Paso a paso:
     * - Si viene null, lo deja en null.
     * - Quita espacios al inicio y al final.
     * - Pasa todo a minúscula.
     *
     * Parámetros:
     * - $model, $key, $attributes: los pide Laravel; no se usan.
     * - $value: correo que escribió la persona (puede ser null).
     *
     * Retorna:
     * - string|null: el correo en minúscula que se guarda.
     *
     * Quién llama a este método y para qué:
     * - Eloquent, al asignar email en User e Invitation.
     *
     * A quién llama este método y para qué:
     * - Str::lower(): minúsculas (respeta caracteres especiales).
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : Str::lower(trim((string) $value));
    }
}
