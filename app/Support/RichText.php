<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Limpia el HTML del editor de texto con formato (TipTap) antes de guardarlo (bloque 0.1).
 * Lista blanca explícita: solo lo que emite el editor. Sin style, srcset, javascript: ni data:.
 * Las imágenes solo pueden ser archivos de la misma tarea servidos por files.show.
 */
class RichText
{
    /** Tope de caracteres del HTML (también lo valida TaskRequest). */
    public const MAX_LENGTH = 50000;

    /**
     * Qué hace (simple):
     * - Devuelve el HTML seguro para guardar y mostrar con v-html, o null si queda vacío.
     *
     * Paso a paso:
     * - Pasa el HTML por symfony/html-sanitizer con la lista blanca de config().
     * - Quita las imágenes cuyo src no sea /files/{id} de un archivo permitido.
     * - Si no queda texto ni imágenes (ej. "<p></p>"), devuelve null.
     *
     * Parámetros:
     * - $html: HTML que llegó del editor (puede ser null).
     * - $allowedFileIds: ids de archivos que pueden ir como imagen (los de la tarea).
     *   Vacío = ninguna imagen (al crear la tarea todavía no tiene archivos).
     *
     * Retorna:
     * - string|null: HTML limpio o null.
     *
     * Quién llama a este método y para qué:
     * - TaskRequest::attributesForTask(): descripción de la tarea.
     * - FormSettingsRequest::attributesForForm(): descripción del formulario (sin imágenes).
     * - fromStored(): pasar descripciones viejas al nuevo formato.
     *
     * A quién llama este método y para qué:
     * - HtmlSanitizer::sanitize(), keepAllowedImages().
     *
     * @param  array<int, int>  $allowedFileIds
     */
    public static function sanitize(?string $html, array $allowedFileIds = []): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $clean = self::keepAllowedImages((new HtmlSanitizer(self::config()))->sanitize($html), $allowedFileIds);

        $hasContent = trim(html_entity_decode(strip_tags($clean), ENT_QUOTES | ENT_HTML5)) !== '' || str_contains($clean, '<img');

        return $hasContent ? $clean : null;
    }

    /**
     * Qué hace (simple):
     * - Convierte una descripción guardada antes del editor con formato (texto plano o
     *   HTML sin limpiar) en HTML seguro para mostrar con v-html.
     *
     * Paso a paso:
     * - Si no tiene etiquetas HTML, es texto plano: escapa todo, cada bloque separado por
     *   una línea en blanco es un párrafo y cada salto de línea simple un <br>.
     * - En los dos casos pasa el resultado por sanitize() (lista blanca).
     * - Es idempotente: pasar HTML ya limpio lo deja igual.
     *
     * Parámetros:
     * - $value: descripción guardada (puede ser null).
     * - $allowedFileIds: archivos que pueden quedar como imagen (los de la tarea).
     *
     * Retorna:
     * - string|null: HTML limpio o null si queda vacío.
     *
     * Quién llama a este método y para qué:
     * - Migración convert_descriptions_to_rich_text: pasar tareas y formularios viejos al
     *   nuevo formato (bloques 0 y X).
     *
     * A quién llama este método y para qué:
     * - fromPlainText(), sanitize().
     *
     * @param  array<int, int>  $allowedFileIds
     */
    public static function fromStored(?string $value, array $allowedFileIds = []): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $looksLikeHtml = preg_match('/<\/?[a-z][a-z0-9]*(\s[^>]*)?>/i', $value) === 1;

        return self::sanitize($looksLikeHtml ? $value : self::fromPlainText($value), $allowedFileIds);
    }

    /**
     * Qué hace (simple):
     * - Pasa texto plano a HTML de párrafos, sin dejar pasar ningún carácter especial.
     *
     * Paso a paso:
     * - Normaliza saltos de línea (\r\n → \n).
     * - Separa por líneas en blanco; cada bloque se escapa con e() y sus saltos simples
     *   pasan a <br>.
     *
     * Parámetros:
     * - $text: texto plano.
     *
     * Retorna:
     * - string: HTML con <p> y <br>.
     *
     * Quién llama a este método y para qué:
     * - fromStored().
     *
     * A quién llama este método y para qué:
     * - e() de Laravel (htmlspecialchars).
     */
    public static function fromPlainText(string $text): string
    {
        $blocks = preg_split('/\n\s*\n/', str_replace(["\r\n", "\r"], "\n", trim($text))) ?: [];

        return implode('', array_map(
            fn (string $block): string => '<p>'.str_replace("\n", '<br>', e(trim($block))).'</p>',
            $blocks,
        ));
    }

    /**
     * Qué hace (simple):
     * - Arma la lista blanca de etiquetas y atributos que emite TipTap.
     *
     * Paso a paso:
     * - Permite texto, títulos, listas, checklist (data-type/data-checked), citas, código,
     *   enlaces (http, https, mailto; se abren aparte con rel seguro), tablas e imágenes.
     * - Envoltorios del editor (div, span, label) se quitan dejando su contenido.
     * - Todo lo demás (script, style, iframe, input...) se borra con su contenido.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - HtmlSanitizerConfig.
     *
     * Quién llama a este método y para qué:
     * - sanitize().
     *
     * A quién llama este método y para qué:
     * - HtmlSanitizerConfig (symfony/html-sanitizer).
     */
    private static function config(): HtmlSanitizerConfig
    {
        $config = (new HtmlSanitizerConfig)
            ->withMaxInputLength(self::MAX_LENGTH)
            ->allowLinkSchemes(['http', 'https', 'mailto'])
            ->allowRelativeLinks()
            ->allowMediaSchemes([])
            ->allowRelativeMedias();

        foreach (['p', 'br', 'hr', 'strong', 'em', 'u', 's', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ol', 'blockquote', 'pre', 'code', 'table', 'thead', 'tbody', 'tr'] as $element) {
            $config = $config->allowElement($element);
        }

        foreach (['div', 'span', 'label', 'colgroup'] as $element) {
            $config = $config->blockElement($element);
        }

        return $config
            ->allowElement('ul', ['data-type'])
            ->allowElement('li', ['data-type', 'data-checked'])
            ->allowElement('a', ['href'])
            ->forceAttribute('a', 'rel', 'noopener noreferrer nofollow')
            ->forceAttribute('a', 'target', '_blank')
            ->allowElement('th', ['colspan', 'rowspan'])
            ->allowElement('td', ['colspan', 'rowspan'])
            ->allowElement('img', ['src', 'alt']);
    }

    /**
     * Qué hace (simple):
     * - Borra las imágenes que no son archivos permitidos de la tarea.
     *
     * Paso a paso:
     * - Busca cada <img> del HTML ya limpio.
     * - Solo la deja si su src es exactamente /files/{id} y ese id está permitido.
     *
     * Parámetros:
     * - $html: HTML ya sanitizado (atributos con comillas dobles).
     * - $allowedFileIds: ids permitidos.
     *
     * Retorna:
     * - string: HTML sin imágenes ajenas.
     *
     * Quién llama a este método y para qué:
     * - sanitize().
     *
     * A quién llama este método y para qué:
     * - preg_replace_callback().
     *
     * @param  array<int, int>  $allowedFileIds
     */
    private static function keepAllowedImages(string $html, array $allowedFileIds): string
    {
        return (string) preg_replace_callback('/<img\b[^>]*>/i', function (array $match) use ($allowedFileIds): string {
            $allowed = preg_match('/\ssrc="\/files\/(\d+)"/', $match[0], $src) === 1
                && in_array((int) $src[1], $allowedFileIds, true);

            return $allowed ? $match[0] : '';
        }, $html);
    }
}
