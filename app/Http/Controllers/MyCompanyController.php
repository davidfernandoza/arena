<?php

namespace App\Http\Controllers;

use App\Actions\Files\ReplaceImage;
use App\Http\Requests\MyCompanyRequest;
use App\Models\Company;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Módulo "Mi empresa": cada persona con rol de compañía (cliente) ve su propia empresa;
 * el administrador (companies.update) cambia el nombre y el logo. Los usuarios de
 * plataforma administran todas las empresas desde "Empresas" (CompanyController).
 */
class MyCompanyController extends Controller
{
    /**
     * Qué hace (simple):
     * - Muestra el nombre y el logo de la empresa de la persona, y si los puede editar.
     *
     * Paso a paso:
     * - Revisa con la política que sea un rol de compañía con companies.view.
     * - Carga la empresa de la persona.
     * - Envía nombre, logo, cantidad de usuarios y teams, y el permiso de edición.
     *
     * Parámetros:
     * - $actor: persona con sesión.
     *
     * Retorna:
     * - Response: página my-company/Show.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /my-company (menú "Mi empresa").
     *
     * A quién llama este método y para qué:
     * - Gate viewOwn/updateOwn (CompanyPolicy) y Company::logoUrl().
     */
    public function show(#[CurrentUser] User $actor): Response
    {
        Gate::authorize('viewOwn', Company::class);

        $company = Company::query()->withCount(['users', 'teams'])->findOrFail($actor->id_company);

        return Inertia::render('my-company/Show', [
            'company' => [
                'name' => $company->name,
                'logo' => $company->logoUrl(),
                'users_count' => (int) $company->getAttribute('users_count'),
                'teams_count' => (int) $company->getAttribute('teams_count'),
            ],
            'canUpdate' => Gate::allows('updateOwn', Company::class),
        ]);
    }

    /**
     * Qué hace (simple):
     * - Guarda el nombre y el logo de la empresa de la persona (solo el administrador).
     *
     * Paso a paso:
     * - MyCompanyRequest revisa el permiso (updateOwn) y valida nombre único y logo.
     * - En una transacción: guarda el nombre y cambia o quita el logo.
     * - Vuelve a la página con aviso de éxito.
     *
     * Parámetros:
     * - $request: name, logo (opcional) y remove_logo.
     * - $replaceImage: acción que guarda o quita el logo.
     * - $actor: persona con sesión.
     *
     * Retorna:
     * - RedirectResponse: atrás con aviso "Empresa actualizada.".
     *
     * Quién llama a este método y para qué:
     * - Ruta PUT /my-company (botón "Guardar" de "Mi empresa").
     *
     * A quién llama este método y para qué:
     * - ReplaceImage::handle(): logo. backWithSuccess(): aviso.
     */
    public function update(MyCompanyRequest $request, ReplaceImage $replaceImage, #[CurrentUser] User $actor): RedirectResponse
    {
        $company = Company::query()->findOrFail($actor->id_company);

        DB::transaction(function () use ($request, $replaceImage, $company): void {
            $company->update(['name' => $request->string('name')->toString()]);
            $replaceImage->handle($company, 'id_logo_file', $request->file('logo'), $request->boolean('remove_logo'));
        });

        return $this->backWithSuccess('Empresa actualizada.');
    }
}
