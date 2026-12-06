<?php

namespace App\Http\Requests;

use App\Models\Area;
use App\Models\Group;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Crear o renombrar una carpeta dentro de un área de documentos de la empresa (bloque W).
 */
class CompanyFolderRequest extends FormRequest
{
    /**
     * Qué hace (simple):
     * - Deja crear/renombrar carpetas a quien ve el área y tiene permiso de grupos.
     *
     * Paso a paso:
     * - Busca el área (de la ruta o la de la carpeta).
     * - Si no es un área de empresa o no la ve, 404.
     * - Exige groups.create (crear) o groups.update (renombrar).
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
     * - companyArea(), Area::isVisibleTo().
     */
    public function authorize(): bool
    {
        $user = $this->user();
        abort_unless($user instanceof User, 401);

        $area = $this->companyArea();
        abort_unless($area !== null && $area->isVisibleTo($user), 404);

        return $user->can($this->route('group') instanceof Group ? 'groups.update' : 'groups.create');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:255']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'nombre'];
    }

    /**
     * Qué hace (simple):
     * - Devuelve el área de empresa de la petición, o null si no aplica.
     *
     * Paso a paso:
     * - Si la ruta trae {area}, usa esa; si trae {group}, la de la carpeta.
     * - Devuelve null si el área tiene proyecto (no es de la empresa).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - ?Area.
     *
     * Quién llama a este método y para qué:
     * - authorize() y CompanyFolderController::store().
     *
     * A quién llama este método y para qué:
     * - Relación Group::area().
     */
    public function companyArea(): ?Area
    {
        $area = $this->route('area');
        $group = $this->route('group');

        if (! $area instanceof Area && $group instanceof Group) {
            $area = $group->area;
        }

        return $area instanceof Area && $area->isCompanyArea() ? $area : null;
    }
}
