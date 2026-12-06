<?php

namespace Database\Seeders;

use App\Enums\RoleType;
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
     * - Crea todos los permisos del sistema, el rol super-administrador (plataforma) y los
     *   roles de compañía: administrador, product manager y cliente.
     *
     * Paso a paso:
     * - Limpia la caché de permisos de Spatie.
     * - Toma la lista de permisos de PermissionCatalog (la misma que ve la pantalla de roles).
     * - Crea cada permiso si no existe (se puede correr varias veces sin duplicar).
     * - Crea el rol config('arena.super_admin_role') como "platform" y SIEMPRE le asigna
     *   todos los permisos.
     * - Crea el rol config('arena.company_admin_role') ("company") solo si no existe, con
     *   todos los permisos menos el de plataforma. Si ya existe solo recibe los permisos
     *   nuevos del sistema (sus demás cambios hechos desde Roles se respetan).
     * - Crea cada plantilla de config('arena.company_role_templates') ("company") con sus
     *   permisos iniciales; si ya existe solo recibe los de su lista que sean nuevos.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - void: guarda permisos y roles en la base de datos.
     *
     * Quién llama a este método y para qué:
     * - DatabaseSeeder::run(): deja listos los permisos antes de crear al super-administrador.
     *
     * A quién llama este método y para qué:
     * - PermissionRegistrar::forgetCachedPermissions(): evita usar permisos viejos en caché.
     * - PermissionCatalog::names(): lista única de permisos del sistema.
     * - Permission::findOrCreate() / Role::firstOrCreate(): crea sin duplicar.
     * - seedCompanyRole(): crea o completa cada rol de compañía.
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
        $newNames = array_values(array_diff($names, $existing));

        $superAdmin = Role::firstOrCreate(
            ['name' => Config::string('arena.super_admin_role'), 'guard_name' => 'web'],
            ['type' => RoleType::Platform],
        );
        $superAdmin->update(['type' => RoleType::Platform]);
        $superAdmin->syncPermissions($permissions);

        $companyPermissions = Arr::except($permissions, [Role::PLATFORM_PERMISSION]);

        $this->seedCompanyRole(Config::string('arena.company_admin_role'), $companyPermissions, $newNames);

        foreach (Config::array('arena.company_role_templates') as $name => $templateNames) {
            $this->seedCompanyRole((string) $name, Arr::only($companyPermissions, (array) $templateNames), $newNames);
        }
    }

    /**
     * Qué hace (simple):
     * - Crea un rol de compañía con sus permisos iniciales, o si ya existe le agrega solo
     *   los permisos que se acaban de crear en el sistema y que le corresponden.
     *
     * Paso a paso:
     * - Busca o crea el rol con tipo "company".
     * - Si es nuevo, le asigna todos sus permisos iniciales.
     * - Si ya existía, le da solo los permisos nuevos de su lista (respeta los cambios que se
     *   le hicieron desde la pantalla Roles).
     *
     * Parámetros:
     * - $name: nombre del rol (ej. "administrador", "cliente").
     * - $permissions: permisos iniciales del rol (nombre => modelo). Nunca incluye el de plataforma.
     * - $newNames: nombres de permisos creados en esta ejecución del seeder.
     *
     * Retorna:
     * - void: guarda el rol y sus permisos.
     *
     * Quién llama a este método y para qué:
     * - run(): para el administrador de empresa y cada plantilla de compañía.
     *
     * A quién llama este método y para qué:
     * - Role::firstOrCreate(): crea sin duplicar.
     * - Role::syncPermissions() / givePermissionTo(): asigna permisos.
     *
     * @param  array<string, Permission>  $permissions
     * @param  list<string>  $newNames
     */
    private function seedCompanyRole(string $name, array $permissions, array $newNames): void
    {
        $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web'], ['type' => RoleType::Company]);

        if ($role->wasRecentlyCreated) {
            $role->syncPermissions(array_values($permissions));

            return;
        }

        $new = array_values(Arr::only($permissions, $newNames));

        if ($new !== []) {
            $role->givePermissionTo($new);
        }
    }
}
