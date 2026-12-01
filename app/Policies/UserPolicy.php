<?php

namespace App\Policies;

use App\Models\User;

/**
 * Usuarios: cada admin gestiona los de su empresa. Un usuario de plataforma solo
 * puede ser editado por otro usuario de plataforma (evita quitarle o copiarle
 * accesos globales). Nadie se borra a sí mismo.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.view');
    }

    public function create(User $user): bool
    {
        return $user->can('users.create');
    }

    public function update(User $user, User $model): bool
    {
        return $user->can('users.update') && $this->canManage($user, $model);
    }

    public function delete(User $user, User $model): bool
    {
        return $user->can('users.delete') && $user->isNot($model) && $this->canManage($user, $model);
    }

    public function restore(User $user, User $model): bool
    {
        return $user->can('users.update') && $this->canManage($user, $model);
    }

    /**
     * Qué hace (simple):
     * - Dice si $user puede gestionar a $model: misma empresa (o plataforma) y, si
     *   $model es de plataforma, $user también debe serlo.
     *
     * Paso a paso:
     * - Revisa la empresa con canAccessCompany().
     * - Si el objetivo es de plataforma, exige que quien edita también lo sea.
     *
     * Parámetros:
     * - $user: quien hace la acción.
     * - $model: usuario que se quiere editar/borrar/restaurar.
     *
     * Retorna:
     * - bool: true si lo puede gestionar.
     *
     * Quién llama a este método y para qué:
     * - update(), delete(), restore().
     *
     * A quién llama este método y para qué:
     * - User::canAccessCompany() y User::isPlatformUser().
     */
    private function canManage(User $user, User $model): bool
    {
        return $user->canAccessCompany($model->id_company)
            && (! $model->isPlatformUser() || $user->isPlatformUser());
    }
}
