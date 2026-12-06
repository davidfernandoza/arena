<?php

namespace App\Http\Controllers;

use App\Enums\AreaType;
use App\Http\Requests\CompanyAreaRequest;
use App\Models\Area;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Áreas de documentos de la EMPRESA (bloque W): crear, editar (nombre, acceso) y borrar.
 */
class CompanyAreaController extends Controller
{
    /**
     * Qué hace (simple):
     * - Crea un área de documentos de la empresa con quién puede verla.
     *
     * Paso a paso:
     * - En una transacción crea el área sin proyecto, tipo documentos, de la empresa
     *   resuelta (la del usuario, o la elegida por un usuario de plataforma).
     * - Guarda teams y personas con acceso (pivotes con soft delete e historial).
     *
     * Parámetros:
     * - $request: datos validados (CompanyAreaRequest).
     *
     * Retorna:
     * - RedirectResponse: vuelve con mensaje.
     *
     * Quién llama a este método y para qué:
     * - Ruta POST /documents/areas.
     *
     * A quién llama este método y para qué:
     * - saveAccess().
     */
    public function store(CompanyAreaRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $area = Area::create([
                ...$request->safe()->only(['name', 'description']),
                'is_company_wide' => $request->boolean('is_company_wide'),
                'id_company' => $request->companyId(),
                'id_project' => null,
                'type' => AreaType::Document,
            ]);
            $this->saveAccess($area, $request);
        });

        return $this->backWithSuccess('Área de documentos creada.');
    }

    public function update(CompanyAreaRequest $request, Area $area): RedirectResponse
    {
        DB::transaction(function () use ($request, $area): void {
            $area->update([
                ...$request->safe()->only(['name', 'description']),
                'is_company_wide' => $request->boolean('is_company_wide'),
            ]);
            $this->saveAccess($area, $request);
        });

        return $this->backWithSuccess('Área de documentos actualizada.');
    }

    /**
     * Qué hace (simple):
     * - Borra (soft delete) un área de documentos de la empresa.
     *
     * Paso a paso:
     * - 404 si no es de empresa o no puede entrar a esa empresa.
     * - Exige documents.view-all y areas.delete.
     * - Borra el área; sus carpetas y archivos dejan de verse con ella.
     *
     * Parámetros:
     * - $area: área de la ruta.
     * - $actor: usuario logueado.
     *
     * Retorna:
     * - RedirectResponse.
     *
     * Quién llama a este método y para qué:
     * - Ruta DELETE /documents/areas/{area}.
     *
     * A quién llama este método y para qué:
     * - Area::isCompanyArea(), User::canAccessCompany().
     */
    public function destroy(Area $area, #[CurrentUser] User $actor): RedirectResponse
    {
        abort_unless($area->isCompanyArea() && $actor->canAccessCompany((int) $area->id_company), 404);
        abort_unless($actor->can('documents.view-all') && $actor->can('areas.delete'), 403);

        $area->delete();

        return $this->redirectWithSuccess(route('documents.index'), 'Área de documentos eliminada.');
    }

    /**
     * Guarda teams y personas con acceso al área (si no vienen, quedan vacíos).
     */
    private function saveAccess(Area $area, CompanyAreaRequest $request): void
    {
        $area->syncPivot($area->teams(), array_map('intval', $request->validated('teams', [])));
        $area->syncPivot($area->users(), array_map('intval', $request->validated('users', [])));
    }
}
