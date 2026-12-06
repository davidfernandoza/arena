<?php

namespace App\Http\Controllers;

use App\Actions\Files\StoreFiles;
use App\Actions\Notifications\NotifyProjectEvent;
use App\Enums\NotificationEvent;
use App\Http\Requests\FileUploadRequest;
use App\Models\File;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Subir, ver/descargar y eliminar archivos. Nunca hay URL pública: todo pasa por aquí
 * y por FilePolicy.
 */
class FileController extends Controller
{
    public function store(FileUploadRequest $request, Project $project, StoreFiles $storeFiles, NotifyProjectEvent $notify): RedirectResponse
    {
        $owner = $request->owner();
        $files = $storeFiles->handle($owner, $request->file('files', []));

        // Bloque A: adjuntar a una tarea avisa (comentarios ya avisan como comentario).
        if ($owner instanceof Task && $files !== []) {
            $notify->forTask(NotificationEvent::FileAttached, $owner);
        }

        return $this->backWithSuccess(count($files) === 1 ? 'Archivo subido.' : count($files).' archivos subidos.');
    }

    /**
     * Qué hace (simple):
     * - Entrega un archivo a quien puede verlo: imágenes y PDF se muestran en el
     *   navegador; lo demás se descarga.
     *
     * Paso a paso:
     * - Revisa FilePolicy::view (permiso + ver a algún dueño).
     * - Responde desde el disco privado con el nombre original.
     * - Agrega nosniff para que el navegador no "adivine" otro tipo de archivo.
     *
     * Parámetros:
     * - $file: archivo de la ruta.
     *
     * Retorna:
     * - StreamedResponse con el contenido.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /files/{file} (enlaces de tareas, comentarios y Documentos).
     *
     * A quién llama este método y para qué:
     * - Storage::disk()->response().
     */
    public function show(File $file): StreamedResponse
    {
        Gate::authorize('view', $file);

        $disk = Storage::disk(Config::string('arena.files.disk'));
        abort_unless($disk->exists($file->server_name), 404);

        return $disk->response(
            $file->server_name,
            $file->name,
            ['X-Content-Type-Options' => 'nosniff'],
            $file->isInline() ? 'inline' : 'attachment',
        );
    }

    /**
     * Qué hace (simple):
     * - Elimina un archivo (soft delete): deja de verse en su tarea/comentario/carpeta.
     *
     * Paso a paso:
     * - Revisa FilePolicy::delete.
     * - En una transacción marca borrados sus vínculos y el archivo.
     *
     * Parámetros:
     * - $file: archivo de la ruta.
     *
     * Retorna:
     * - RedirectResponse con aviso.
     *
     * Quién llama a este método y para qué:
     * - Ruta DELETE /files/{file}.
     *
     * A quién llama este método y para qué:
     * - File::delete() y el pivote model_has_file.
     */
    public function destroy(File $file): RedirectResponse
    {
        Gate::authorize('delete', $file);

        DB::transaction(function () use ($file): void {
            DB::table(File::LINKS_TABLE)->where('id_file', $file->id)->whereNull('deleted_at')->update(['deleted_at' => now()]);
            $file->delete();
        });

        return $this->backWithSuccess('Archivo eliminado.');
    }
}
