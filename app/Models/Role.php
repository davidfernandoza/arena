<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Config;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Rol de Spatie con ayudas propias de Arena. Los roles son globales (iguales para
 * todas las empresas); solo los administra quien tiene companies.view-all.
 */
class Role extends SpatieRole
{
    use Searchable;

    /**
     * Permiso que convierte a un rol en "de plataforma" (ve todas las empresas).
     */
    public const PLATFORM_PERMISSION = 'companies.view-all';

    /**
     * Qué hace (simple):
     * - Filtra los roles "de plataforma": los que incluyen el permiso companies.view-all.
     *
     * Paso a paso:
     * - Busca roles que tengan ese permiso en role_has_permissions.
     *
     * Parámetros:
     * - $query: consulta de roles en construcción.
     *
     * Retorna:
     * - void: modifica la consulta.
     *
     * Quién llama a este método y para qué:
     * - UserRequest: impedir que un admin de empresa asigne un rol de plataforma.
     * - UserPolicy (vía User::hasPlatformRole()): proteger a usuarios de plataforma.
     *
     * A quién llama este método y para qué:
     * - Builder::whereHas(): filtra por el permiso.
     *
     * @param  Builder<self>  $query
     */
    public function scopePlatform(Builder $query): void
    {
        $query->whereHas('permissions', fn (Builder $query) => $query->where('name', self::PLATFORM_PERMISSION));
    }

    /**
     * Qué hace (simple):
     * - Dice si este rol es de sistema: super-administrador o administrador (de empresa).
     *   El sistema los busca por nombre, por eso no se borran ni se renombran.
     *
     * Paso a paso:
     * - Compara el nombre del rol con config('arena.super_admin_role') y
     *   config('arena.company_admin_role').
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - bool: true si es un rol de sistema.
     *
     * Quién llama a este método y para qué:
     * - RolePolicy::delete() y RoleRequest: proteger los roles de sistema.
     *
     * A quién llama este método y para qué:
     * - Config::string(): lee los nombres de los roles de sistema.
     */
    public function isSystem(): bool
    {
        return in_array($this->name, [
            Config::string('arena.super_admin_role'),
            Config::string('arena.company_admin_role'),
        ], true);
    }
}
