<?php

namespace App\Actions\Files;

use App\Models\Contracts\FileOwner;
use App\Models\File;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class StoreFiles
{
    /**
     * Qué hace (simple):
     * - Guarda archivos subidos en el disco privado y los adjunta a su dueño (tarea,
     *   comentario, carpeta o respuesta), anotando el proyecto para el módulo Documentos.
     *
     * Paso a paso:
     * - Guarda cada archivo con un nombre único (UUID) en carpetas por año/mes.
     * - En una transacción crea el registro en files y el vínculo en model_has_file.
     * - Si algo falla, borra del disco lo que alcanzó a guardar y lanza el error
     *   (no quedan archivos huérfanos).
     *
     * Parámetros:
     * - $owner: dueño del archivo (implementa FileOwner + HasFiles).
     * - $uploads: archivos ya validados (FileRules).
     *
     * Retorna:
     * - array<int, File>: archivos creados.
     *
     * Quién llama a este método y para qué:
     * - FileController::store(), CommentController::store() y, en Fase 7, SubmitForm.
     *
     * A quién llama este método y para qué:
     * - UploadedFile::storeAs(), File::create(), HasFiles::attachFile().
     *
     * @param  array<int, UploadedFile>  $uploads
     * @return array<int, File>
     */
    public function handle(FileOwner&Model $owner, array $uploads): array
    {
        $disk = Config::string('arena.files.disk');
        $directory = Config::string('arena.files.directory').'/'.now()->format('Y/m');
        $stored = [];

        try {
            foreach ($uploads as $upload) {
                $extension = Str::lower($upload->getClientOriginalExtension() ?: (string) $upload->extension());
                $stored[] = [
                    'name' => Str::limit($upload->getClientOriginalName(), 250, ''),
                    'server_name' => $upload->storeAs($directory, Str::uuid().'.'.$extension, ['disk' => $disk]),
                    'extension' => $extension,
                ];
            }

            return DB::transaction(function () use ($owner, $stored): array {
                return array_map(function (array $data) use ($owner): File {
                    $file = File::create($data);
                    $owner->attachFile($file);

                    return $file;
                }, $stored);
            });
        } catch (Throwable $exception) {
            Storage::disk($disk)->delete(array_filter(array_column($stored, 'server_name')));

            throw $exception;
        }
    }
}
