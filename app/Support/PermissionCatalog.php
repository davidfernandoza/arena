<?php

namespace App\Support;

use Illuminate\Support\Facades\Config;

/**
 * Lista única de permisos del sistema, armada desde config('arena.permissions').
 * La usan el seeder (para crearlos), la validación de roles y la pantalla de roles.
 */
class PermissionCatalog
{
    /**
     * Qué hace (simple):
     * - Devuelve todos los nombres de permisos del sistema.
     *
     * Paso a paso:
     * - Recorre los grupos de groups() y junta los nombres.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - array<int, string>: nombres de permisos (ej. "teams.create").
     *
     * Quién llama a este método y para qué:
     * - RolesAndPermissionsSeeder::run(): crear los permisos.
     * - RoleRequest: validar que solo se asignen permisos existentes.
     *
     * A quién llama este método y para qué:
     * - groups(): reutiliza la misma lista agrupada.
     *
     * @return array<int, string>
     */
    public static function names(): array
    {
        $names = [];

        foreach (self::groups() as $group) {
            foreach ($group['permissions'] as $permission) {
                $names[] = $permission['name'];
            }
        }

        return $names;
    }

    /**
     * Qué hace (simple):
     * - Devuelve los permisos agrupados por módulo y con etiquetas en español para la UI.
     *
     * Paso a paso:
     * - Por cada módulo arma sus permisos "<modulo>.<accion>".
     * - Agrega un grupo "Especiales" con extra_permissions.
     * - Traduce etiquetas con lang/es/permissions.php.
     * - Si viene $only (bloque K), deja solo esos permisos y quita los grupos vacíos:
     *   un admin de empresa solo ve los permisos que él mismo tiene.
     *
     * Parámetros:
     * - $only: nombres permitidos, o null para todos.
     *
     * Retorna:
     * - Lista de grupos: key (módulo), label (nombre visible) y permissions
     *   (lista de { name, label }).
     *
     * Quién llama a este método y para qué:
     * - names(): obtener la lista plana.
     * - RoleController::index(): mostrar checkboxes agrupados (filtrados si es empresa).
     *
     * A quién llama este método y para qué:
     * - Config::array(): lee módulos, acciones y especiales.
     * - label(): traduce cada etiqueta.
     *
     * @param  array<int, string>|null  $only
     * @return array<int, array{key: string, label: string, permissions: array<int, array{name: string, label: string}>}>
     */
    public static function groups(?array $only = null): array
    {
        $groups = [];

        foreach (Config::array('arena.permissions.modules') as $module) {
            $permissions = [];

            foreach (Config::array('arena.permissions.actions') as $action) {
                $permissions[] = ['name' => "{$module}.{$action}", 'label' => self::label("permissions.actions.{$action}")];
            }

            $groups[] = ['key' => (string) $module, 'label' => self::label("permissions.modules.{$module}"), 'permissions' => $permissions];
        }

        $extra = [];

        foreach (Config::array('arena.permissions.extra_permissions') as $name) {
            $extra[] = ['name' => (string) $name, 'label' => self::label("permissions.extra.{$name}")];
        }

        $groups[] = ['key' => 'extra', 'label' => self::label('permissions.modules.extra'), 'permissions' => $extra];

        if ($only === null) {
            return $groups;
        }

        $filtered = [];

        foreach ($groups as $group) {
            $group['permissions'] = array_values(array_filter($group['permissions'], fn (array $permission): bool => in_array($permission['name'], $only, true)));

            if ($group['permissions'] !== []) {
                $filtered[] = $group;
            }
        }

        return $filtered;
    }

    /**
     * Traduce una clave de lang/es/permissions.php; si no existe, devuelve la clave.
     */
    private static function label(string $key): string
    {
        $value = __($key);

        return is_string($value) ? $value : $key;
    }
}
