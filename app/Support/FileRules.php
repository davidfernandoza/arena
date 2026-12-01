<?php

namespace App\Support;

use Illuminate\Support\Facades\Config;

/**
 * Reglas de validación únicas para subir archivos (tamaño, extensión y tipo real),
 * leídas de config('arena.files'). Las usan todos los formularios con adjuntos.
 */
class FileRules
{
    /**
     * Qué hace (simple):
     * - Devuelve las reglas para un campo de archivos múltiples (ej. "files").
     *
     * Paso a paso:
     * - Limita cuántos archivos se suben a la vez.
     * - Cada archivo: tamaño máximo, extensión permitida y tipo real (MIME) que coincida.
     *
     * Parámetros:
     * - $field: nombre del campo (por defecto "files").
     * - $required: si al menos un archivo es obligatorio.
     *
     * Retorna:
     * - array: reglas para $field y "$field.*".
     *
     * Quién llama a este método y para qué:
     * - FileUploadRequest, CommentRequest y, en Fase 7, las respuestas tipo archivo.
     *
     * A quién llama este método y para qué:
     * - Config::array()/integer(): límites configurables.
     *
     * @return array<string, array<int, string>>
     */
    public static function many(string $field = 'files', bool $required = false): array
    {
        return [
            $field => [$required ? 'required' : 'nullable', 'array', 'max:'.Config::integer('arena.files.max_per_upload')],
            "{$field}.*" => self::single(),
        ];
    }

    /**
     * Reglas de un solo archivo.
     *
     * @return array<int, string>
     */
    public static function single(): array
    {
        $extensions = implode(',', Config::array('arena.files.extensions'));

        return ['file', 'max:'.Config::integer('arena.files.max_kb'), "extensions:{$extensions}", "mimes:{$extensions}"];
    }
}
