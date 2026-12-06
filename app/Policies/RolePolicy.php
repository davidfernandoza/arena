<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

/**
 * Roles (bloque K):
 * - Plataforma: ve y administra todos (globales y de cualquier empresa).
 * - Empresa (con permisos roles.*): ve los globales de compañía (plantillas) y los de
 *   su empresa, pero solo crea, edita y borra los de su empresa. Las plantillas
 *   globales las cambia solo plataforma, porque afectan a todas las empresas.
 * - Los roles de sistema no se borran.
 */
class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('roles.view');
    }

    public function create(User $user): bool
    {
        return $user->can('roles.create');
    }

    public function update(User $user, Role $role): bool
    {
        return $user->can('roles.update') && $this->manages($user, $role);
    }

    public function delete(User $user, Role $role): bool
    {
        return $user->can('roles.delete') && $this->manages($user, $role) && ! $role->isSystem();
    }

    /**
     * Qué hace (simple):
     * - Dice si la persona puede cambiar este rol: plataforma cualquiera; los demás,
     *   solo los roles propios de su empresa.
     *
     * Paso a paso:
     * - Plataforma → true.
     * - Si no, el rol debe tener id_company igual a la empresa de la persona (un rol
     *   global da false).
     *
     * Parámetros:
     * - $user: quien actúa.
     * - $role: rol a cambiar.
     *
     * Retorna:
     * - bool.
     *
     * Quién llama a este método y para qué:
     * - update() y delete().
     *
     * A quién llama este método y para qué:
     * - User::isPlatformUser().
     */
    private function manages(User $user, Role $role): bool
    {
        return $user->isPlatformUser() || ($role->id_company !== null && $role->id_company === $user->id_company);
    }
}
