<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use App\Models\Contracts\FileOwner;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

/**
 * Archivo subido. name = nombre original; server_name = ruta única en el disco privado.
 *
 * @property int $id
 * @property string $name
 * @property string $server_name
 * @property string $extension
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['name', 'server_name', 'extension'])]
class File extends Model
{
    use Searchable, SoftDeletes;

    public const LINKS_TABLE = 'model_has_file';

    /**
     * Qué hace (simple):
     * - Devuelve los registros dueños de este archivo (tarea, comentario, carpeta...).
     *
     * Paso a paso:
     * - Lee los vínculos activos en model_has_file.
     * - Convierte el alias (model_name) en su clase con el morph map y busca el registro.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - array<int, FileOwner>: dueños que aún existen.
     *
     * Quién llama a este método y para qué:
     * - isVisibleTo(): decidir si alguien puede descargar o borrar el archivo.
     *
     * A quién llama este método y para qué:
     * - Relation::getMorphedModel(): alias → clase.
     *
     * @return array<int, FileOwner>
     */
    public function owners(): array
    {
        $owners = [];

        $links = DB::table(self::LINKS_TABLE)->where('id_file', $this->id)->whereNull('deleted_at')->get(['model_name', 'id_model']);

        foreach ($links as $link) {
            $class = Relation::getMorphedModel((string) $link->model_name);
            $owner = $class !== null ? $class::query()->find($link->id_model) : null;

            if ($owner instanceof FileOwner) {
                $owners[] = $owner;
            }
        }

        return $owners;
    }

    /**
     * Qué hace (simple):
     * - Dice si el usuario puede ver el archivo: si ve al menos a uno de sus dueños.
     *
     * Paso a paso:
     * - Recorre los dueños y pregunta a cada uno isVisibleTo().
     *
     * Parámetros:
     * - $user: usuario a revisar.
     *
     * Retorna:
     * - bool.
     *
     * Quién llama a este método y para qué:
     * - FilePolicy (descargar y borrar).
     *
     * A quién llama este método y para qué:
     * - owners() y FileOwner::isVisibleTo().
     */
    public function isVisibleTo(User $user): bool
    {
        foreach ($this->owners() as $owner) {
            if ($owner->isVisibleTo($user)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Si se muestra en el navegador (imágenes, PDF) en lugar de descargarse.
     */
    public function isInline(): bool
    {
        return in_array($this->extension, Config::array('arena.files.inline'), true);
    }

    /**
     * Si es una imagen (para mostrar miniatura).
     */
    public function isImage(): bool
    {
        return $this->isInline() && $this->extension !== 'pdf';
    }
}
