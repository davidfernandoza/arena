<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

/**
 * Empresas: solo usuarios de plataforma (companies.view-all) las administran todas.
 * viewOwn/updateOwn: módulo "Mi empresa" para roles de compañía (su propia empresa).
 */
class CompanyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPlatformUser() && $user->can('companies.view');
    }

    public function create(User $user): bool
    {
        return $user->isPlatformUser() && $user->can('companies.create');
    }

    public function update(User $user, Company $company): bool
    {
        return $user->isPlatformUser() && $user->can('companies.update');
    }

    public function delete(User $user, Company $company): bool
    {
        return $user->isPlatformUser() && $user->can('companies.delete');
    }

    /**
     * Qué hace (simple):
     * - Dice si la persona puede ver el módulo "Mi empresa" (su propia empresa).
     *   Solo roles de compañía (cliente): los de plataforma usan "Empresas".
     *
     * Paso a paso:
     * - Rechaza a usuarios de plataforma.
     * - Exige que tenga empresa y el permiso companies.view.
     *
     * Parámetros:
     * - $user: persona con sesión.
     *
     * Retorna:
     * - bool: true si puede ver su empresa.
     *
     * Quién llama a este método y para qué:
     * - MyCompanyController::show() (Gate "viewOwn").
     *
     * A quién llama este método y para qué:
     * - User::isPlatformUser() y User::can().
     */
    public function viewOwn(User $user): bool
    {
        return ! $user->isPlatformUser() && $user->id_company !== null && $user->can('companies.view');
    }

    /**
     * Qué hace (simple):
     * - Dice si la persona puede cambiar nombre y logo de su propia empresa (el
     *   administrador de la empresa tiene companies.update).
     *
     * Paso a paso:
     * - Exige poder ver su empresa (viewOwn).
     * - Exige el permiso companies.update.
     *
     * Parámetros:
     * - $user: persona con sesión.
     *
     * Retorna:
     * - bool: true si puede editar su empresa.
     *
     * Quién llama a este método y para qué:
     * - MyCompanyRequest::authorize() y MyCompanyController::show() (para mostrar el formulario).
     *
     * A quién llama este método y para qué:
     * - viewOwn() y User::can().
     */
    public function updateOwn(User $user): bool
    {
        return $this->viewOwn($user) && $user->can('companies.update');
    }
}
