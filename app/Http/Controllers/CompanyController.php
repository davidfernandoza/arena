<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompanyRequest;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * CRUD de empresas. Solo usuarios de plataforma (companies.view-all).
 */
class CompanyController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Company::class);

        $companies = Company::query()
            ->withCount(['users', 'teams'])
            ->search($request->string('search')->toString(), ['name'])
            ->orderBy('name')
            ->paginate(Config::integer('arena.per_page'))
            ->withQueryString();

        return Inertia::render('companies/Index', [
            'companies' => CompanyResource::collection($companies),
        ]);
    }

    public function store(CompanyRequest $request): RedirectResponse
    {
        Company::create($request->validated());

        return $this->backWithSuccess('Empresa creada.');
    }

    public function update(CompanyRequest $request, Company $company): RedirectResponse
    {
        $company->update($request->validated());

        return $this->backWithSuccess('Empresa actualizada.');
    }

    /**
     * Qué hace (simple):
     * - Elimina (soft delete) una empresa que ya no tiene usuarios activos.
     *
     * Paso a paso:
     * - Revisa CompanyPolicy::delete.
     * - Si la empresa aún tiene usuarios, responde error de validación (422).
     * - Si no, la marca como eliminada.
     *
     * Parámetros:
     * - $company: empresa a eliminar.
     *
     * Retorna:
     * - RedirectResponse: vuelve a la lista con aviso.
     *
     * Quién llama a este método y para qué:
     * - Ruta DELETE /companies/{company}.
     *
     * A quién llama este método y para qué:
     * - Company::users(): saber si tiene usuarios.
     */
    public function destroy(Company $company): RedirectResponse
    {
        Gate::authorize('delete', $company);

        if ($company->users()->exists()) {
            throw ValidationException::withMessages([
                'company' => 'No se puede eliminar una empresa que tiene usuarios activos.',
            ]);
        }

        $company->delete();

        return $this->backWithSuccess('Empresa eliminada.');
    }
}
