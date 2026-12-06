<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Marca como "platform" los roles que ya existían y administran la plataforma:
     * el super-administrador y cualquier rol con el permiso companies.view-all.
     * El resto queda como "company" (valor por defecto de la columna).
     * En una instalación nueva no hay roles y no hace nada (los crea el seeder).
     */
    public function up(): void
    {
        $tables = config('permission.table_names');

        $withPlatformPermission = DB::table($tables['role_has_permissions'])
            ->join($tables['permissions'], $tables['permissions'].'.id', '=', $tables['role_has_permissions'].'.permission_id')
            ->where($tables['permissions'].'.name', 'companies.view-all')
            ->pluck($tables['role_has_permissions'].'.role_id');

        DB::table($tables['roles'])
            ->where('name', config('arena.super_admin_role'))
            ->orWhereIn('id', $withPlatformPermission)
            ->update(['type' => 'platform', 'updated_at' => now()]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table(config('permission.table_names.roles'))->update(['type' => 'company']);
    }
};
