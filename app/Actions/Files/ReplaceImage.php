<?php

namespace App\Actions\Files;

use App\Models\File;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Guarda, cambia o quita la imagen de perfil de un registro: avatar del usuario
 * (users.id_avatar_file) o logo de la empresa (companies.id_logo_file).
 */
class ReplaceImage
{
    /**
     * Qué hace (simple):
     * - Pone una imagen nueva (reemplazando la anterior) o quita la actual.
     *   Si no llega imagen ni se pide quitarla, no cambia nada.
     *
     * Paso a paso:
     * - Si llega imagen: la guarda en el disco privado con nombre único (UUID).
     * - En una transacción crea el registro en files, apunta la columna del modelo al
     *   archivo nuevo (o a null si se quita) y borra con soft delete el archivo anterior.
     * - Si algo falla, borra del disco la imagen recién guardada y lanza el error.
     *
     * Parámetros:
     * - $model: User o Company.
     * - $column: columna que guarda el id del archivo (id_avatar_file o id_logo_file).
     * - $upload: imagen ya validada (FileRules::image); cualquier otra cosa cuenta como "sin imagen".
     * - $remove: true si la persona marcó "Quitar imagen".
     *
     * Retorna:
     * - void: guarda el modelo y el archivo.
     *
     * Quién llama a este método y para qué:
     * - ProfileController::update(), CompanyController::store()/update(),
     *   OnboardingController::updateCompany(), AcceptInvitation::handle().
     *
     * A quién llama este método y para qué:
     * - UploadedFile::storeAs(), File::create(), Model::forceFill()->save().
     */
    public function handle(Model $model, string $column, mixed $upload, bool $remove = false): void
    {
        // Request::file() puede devolver un arreglo: solo se acepta un archivo.
        $upload = $upload instanceof UploadedFile ? $upload : null;

        if ($upload === null && ! $remove) {
            return;
        }

        $disk = Config::string('arena.files.disk');
        $path = null;

        try {
            $data = null;

            if ($upload !== null) {
                $extension = Str::lower($upload->extension() ?: $upload->getClientOriginalExtension());
                $path = $upload->storeAs(Config::string('arena.files.directory').'/images', Str::uuid().'.'.$extension, ['disk' => $disk]);
                $data = ['name' => Str::limit($upload->getClientOriginalName(), 250, ''), 'server_name' => (string) $path, 'extension' => $extension];
            }

            DB::transaction(function () use ($model, $column, $data): void {
                $previous = $model->getAttribute($column);
                $file = $data !== null ? File::create($data) : null;

                $model->forceFill([$column => $file?->id])->save();

                if ($previous !== null) {
                    File::query()->whereKey($previous)->delete();
                }
            });
        } catch (Throwable $exception) {
            if (is_string($path)) {
                Storage::disk($disk)->delete($path);
            }

            throw $exception;
        }
    }
}
