<?php

namespace App\Http\Controllers;

use App\Actions\Files\StoreFiles;
use App\Http\Requests\CompanyFileUploadRequest;
use App\Http\Requests\CompanyFolderRequest;
use App\Models\Area;
use App\Models\Group;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

/**
 * Carpetas de las áreas de documentos de la EMPRESA (bloque W): crear, renombrar,
 * borrar y subir archivos.
 */
class CompanyFolderController extends Controller
{
    public function store(CompanyFolderRequest $request, Area $area): RedirectResponse
    {
        $area->groups()->create($request->safe()->only('name'));

        return $this->backWithSuccess('Subcarpeta creada.');
    }

    public function update(CompanyFolderRequest $request, Group $group): RedirectResponse
    {
        $group->update($request->safe()->only('name'));

        return $this->backWithSuccess('Subcarpeta actualizada.');
    }

    /**
     * Qué hace (simple):
     * - Borra (soft delete) una carpeta de un área de la empresa.
     *
     * Paso a paso:
     * - 404 si la carpeta no es de un área de empresa o no la ve.
     * - Exige groups.delete.
     *
     * Parámetros:
     * - $group: carpeta de la ruta.
     * - $actor: usuario logueado.
     *
     * Retorna:
     * - RedirectResponse.
     *
     * Quién llama a este método y para qué:
     * - Ruta DELETE /documents/folders/{group}.
     *
     * A quién llama este método y para qué:
     * - Area::isCompanyArea(), Area::isVisibleTo().
     */
    public function destroy(Group $group, #[CurrentUser] User $actor): RedirectResponse
    {
        $area = $group->area;
        abort_unless($area !== null && $area->isCompanyArea() && $area->isVisibleTo($actor), 404);
        abort_unless($actor->can('groups.delete'), 403);

        $group->delete();

        return $this->backWithSuccess('Subcarpeta eliminada.');
    }

    /**
     * Qué hace (simple):
     * - Sube archivos a una carpeta de la empresa.
     *
     * Paso a paso:
     * - CompanyFileUploadRequest ya revisó permiso, acceso al área y archivos.
     * - StoreFiles los guarda en el disco privado y los vincula a la carpeta
     *   (model_has_file con id_project null).
     *
     * Parámetros:
     * - $request: archivos validados.
     * - $group: carpeta de la ruta.
     * - $storeFiles: acción que guarda archivos.
     *
     * Retorna:
     * - RedirectResponse con mensaje.
     *
     * Quién llama a este método y para qué:
     * - Ruta POST /documents/folders/{group}/files.
     *
     * A quién llama este método y para qué:
     * - StoreFiles::handle().
     */
    public function upload(CompanyFileUploadRequest $request, Group $group, StoreFiles $storeFiles): RedirectResponse
    {
        $files = $storeFiles->handle($request->folder(), $request->file('files', []));

        return $this->backWithSuccess(count($files) === 1 ? 'Archivo subido.' : count($files).' archivos subidos.');
    }
}
