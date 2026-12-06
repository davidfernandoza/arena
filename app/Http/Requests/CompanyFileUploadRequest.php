<?php

namespace App\Http\Requests;

use App\Models\Group;
use App\Models\User;
use App\Support\FileRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Subir archivos a una carpeta de un área de documentos de la empresa (bloque W).
 * Misma validación de archivos de siempre (FileRules).
 */
class CompanyFileUploadRequest extends FormRequest
{
    /**
     * Qué hace (simple):
     * - Deja subir a quien tiene files.create y ve el área de la carpeta.
     *
     * Paso a paso:
     * - La carpeta debe ser de un área de empresa; si no, o no la ve, 404.
     * - Exige files.create.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - bool.
     *
     * Quién llama a este método y para qué:
     * - Laravel, antes de validar.
     *
     * A quién llama este método y para qué:
     * - folder(), Area::isVisibleTo().
     */
    public function authorize(): bool
    {
        $user = $this->user();
        abort_unless($user instanceof User, 401);

        $area = $this->folder()->area;
        abort_unless($area !== null && $area->isCompanyArea() && $area->isVisibleTo($user), 404);

        return $user->can('files.create');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return FileRules::many(required: true);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['files' => 'archivos', 'files.*' => 'archivo'];
    }

    /**
     * Carpeta de la ruta.
     */
    public function folder(): Group
    {
        $group = $this->route('group');
        abort_unless($group instanceof Group, 404);

        return $group;
    }
}
