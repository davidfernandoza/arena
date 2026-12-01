<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Config;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Qué hace (simple):
     * - Crea todos los permisos del sistema, el rol super-administrador (todo el sistema)
     *   y el rol administrador (solo su empresa).
     *
     * Paso a paso:
     * - Limpia la caché de permisos de Spatie.
     * - Toma la lista de permisos de PermissionCatalog (la misma que ve la pantalla de roles).
     * - Crea cada permiso si no existe (se puede correr varias veces sin duplicar).
     * - Crea el rol config('arena.super_admin_role') y SIEMPRE le asigna todos los permisos.
     * - Crea el rol config('arena.company_admin_role') solo si no existe, con todos los
     *   permisos menos el de plataforma. Si ya existe solo recibe los permisos nuevos
     *   del sistema (sus demás cambios hechos desde Roles se respetan).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - void: guarda permisos y rol en la base de datos.
     *
     * Quién llama a este método y para qué:
     * - DatabaseSeeder::run(): deja listos los permisos antes de crear al super-administrador.
     *
     * A quién llama este método y para qué:
     * - PermissionRegistrar::forgetCachedPermissions(): evita usar permisos viejos en caché.
     * - PermissionCatalog::names(): lista única de permisos del sistema.
     * - Permission::findOrCreate() / Role::findOrCreate(): crea sin duplicar.
     * - Role::syncPermissions(): le da todos los permisos al super-administrador. Se pasan los
     *   modelos (no los nombres) porque DatabaseSeeder usa WithoutModelEvents y la caché
     *   de Spatie no se refresca al crear permisos.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $names = PermissionCatalog::names();
        $existing = Permission::query()->whereIn('name', $names)->pluck('name')->all();
        $permissions = array_combine($names, array_map(fn (string $name) => Permission::findOrCreate($name, 'web'), $names));
        $newPermissions = Arr::except(Arr::only($permissions, array_diff($names, $existing)), [Role::PLATFORM_PERMISSION]);

        Role::findOrCreate(Config::string('arena.super_admin_role'), 'web')->syncPermissions($permissions);

        $companyAdmin = Role::firstOrCreate(['name' => Config::string('arena.company_admin_role'), 'guard_name' => 'web']);

        if ($companyAdmin->wasRecentlyCreated) {
            $companyAdmin->syncPermissions(array_values(Arr::except($permissions, [Role::PLATFORM_PERMISSION])));
        } elseif ($newPermissions !== []) {
            // Permisos que se agregaron al sistema después: el administrador de empresa los
            // recibe sin perder los cambios que se le hayan hecho desde la pantalla Roles.
            $companyAdmin->givePermissionTo(array_values($newPermissions));
        }
    }
}
