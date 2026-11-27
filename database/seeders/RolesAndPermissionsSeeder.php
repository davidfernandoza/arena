<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Config;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Qué hace (simple):
     * - Crea todos los permisos del sistema y el rol administrador con todos ellos.
     *
     * Paso a paso:
     * - Limpia la caché de permisos de Spatie.
     * - Arma la lista "<modulo>.<accion>" con config('arena.permissions') + permisos extra.
     * - Crea cada permiso si no existe (se puede correr varias veces sin duplicar).
     * - Crea el rol config('arena.admin_role') y le asigna todos los permisos.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - void: guarda permisos y rol en la base de datos.
     *
     * Quién llama a este método y para qué:
     * - DatabaseSeeder::run(): deja listos los permisos antes de crear al administrador.
     *
     * A quién llama este método y para qué:
     * - PermissionRegistrar::forgetCachedPermissions(): evita usar permisos viejos en caché.
     * - Permission::findOrCreate() / Role::findOrCreate(): crea sin duplicar.
     * - Role::syncPermissions(): le da todos los permisos al administrador. Se pasan los
     *   modelos (no los nombres) porque DatabaseSeeder usa WithoutModelEvents y la caché
     *   de Spatie no se refresca al crear permisos.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $names = Config::array('arena.permissions.extra_permissions');

        foreach (Config::array('arena.permissions.modules') as $module) {
            foreach (Config::array('arena.permissions.actions') as $action) {
                $names[] = "{$module}.{$action}";
            }
        }

        $permissions = array_map(fn (string $name) => Permission::findOrCreate($name, 'web'), $names);

        Role::findOrCreate(Config::string('arena.admin_role'), 'web')->syncPermissions($permissions);
    }
}
