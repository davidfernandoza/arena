<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Normaliza nombres al guardar, para que la base de datos quede igual sin importar
 * cómo los escriba la persona. Tres modos:
 * - person (NameCase::class.':person'): cada palabra con mayúscula inicial, menos los
 *   conectores ("maría DE LOS ángeles" → "María de los Ángeles"). Personas, empresas y proyectos.
 * - first (NameCase::class.':first'): solo se formatea la primera palabra; el resto queda
 *   como se escribió ("EQUIPO de QA" → "Equipo de QA"). Teams.
 * - por defecto: solo la primera letra del nombre en mayúscula y el resto en minúscula
 *   ("EQUIPO DE Diseño" → "Equipo de diseño"). Áreas, sprints, estados, tareas, formularios.
 *
 * @implements CastsAttributes<string|null, string|null>
 */
class NameCase implements CastsAttributes
{
    /** Conectores que van en minúscula dentro del nombre de una persona (nunca al inicio). */
    private const CONNECTORS = ['de', 'del', 'la', 'las', 'los', 'el', 'y', 'e', 'da', 'das', 'do', 'dos', 'di', 'du', 'van', 'von', 'der', 'den', 'le'];

    /**
     * @param  string  $mode  "person" (cada palabra), "first" (solo la primera palabra) u otro (primera letra).
     */
    public function __construct(private string $mode = 'sentence') {}

    /**
     * Qué hace (simple):
     * - Devuelve el nombre tal como está guardado (ya quedó normalizado al guardarlo).
     *
     * Paso a paso:
     * - Retorna el valor sin cambios (null si no hay).
     *
     * Parámetros:
     * - $model, $key, $attributes: los pide Laravel; no se usan.
     * - $value: valor guardado en la base de datos (puede ser null).
     *
     * Retorna:
     * - string|null: el nombre guardado.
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
     * - Normaliza el nombre antes de guardarlo según el modo (persona o primera letra).
     *
     * Paso a paso:
     * - Si viene null, lo deja en null.
     * - Quita espacios al inicio, al final y los dobles.
     * - Modo first: formatea solo la primera palabra (mayúscula inicial, resto minúscula)
     *   y deja las demás palabras tal como se escribieron.
     * - Modo person: pasa todo a minúscula y pone mayúscula inicial en cada palabra, salvo
     *   los conectores (de, del, la, y...) que no sean la primera palabra. Respeta guiones
     *   y apóstrofes ("josé-maría" → "José-María").
     * - Otro modo: pasa todo a minúscula y pone en mayúscula solo la primera letra.
     *
     * Parámetros:
     * - $model, $key, $attributes: los pide Laravel; no se usan.
     * - $value: nombre que escribió la persona (puede ser null).
     *
     * Retorna:
     * - string|null: el nombre normalizado que se guarda en la base de datos.
     *
     * Quién llama a este método y para qué:
     * - Eloquent, al asignar: full_name de User e Invitation y name de Company y Project
     *   (modo person); name de Team (modo first); name de Area, Group, Status, Task, Form,
     *   Attribute y Option (por defecto).
     *
     * A quién llama este método y para qué:
     * - Str::squish(): limpia espacios. mb_convert_case(): mayúsculas con tildes y ñ.
     * - Str::ucfirst(): primera letra en mayúscula.
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = Str::squish((string) $value);

        // Modo first: solo la primera palabra se formatea; el resto queda como se escribió.
        if ($this->mode === 'first') {
            [$first, $rest] = array_pad(explode(' ', $clean, 2), 2, null);

            return Str::ucfirst(mb_strtolower($first, 'UTF-8')).($rest === null ? '' : ' '.$rest);
        }

        $name = mb_strtolower($clean, 'UTF-8');

        if ($this->mode !== 'person') {
            return Str::ucfirst($name);
        }

        $words = explode(' ', $name);

        foreach ($words as $index => $word) {
            if ($index > 0 && in_array($word, self::CONNECTORS, true)) {
                continue;
            }

            $words[$index] = mb_convert_case($word, MB_CASE_TITLE, 'UTF-8');
        }

        return implode(' ', $words);
    }
}
