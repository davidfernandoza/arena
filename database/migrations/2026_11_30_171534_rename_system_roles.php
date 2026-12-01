<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Renombra los roles de sistema sin perder a quién están asignados:
     * - "administrador" (todo el sistema) → "super-administrador".
     * - "administrador de empresa" (su empresa) → "administrador".
     * En una instalación nueva no hay roles y no hace nada (los crea el seeder).
     */
    public function up(): void
    {
        $this->rename('administrador', 'super-administrador');
        $this->rename('administrador de empresa', 'administrador');
    }

    public function down(): void
    {
        $this->rename('administrador', 'administrador de empresa');
        $this->rename('super-administrador', 'administrador');
    }

    /**
     * Cambia el nombre de un rol solo si existe y el nombre nuevo está libre.
     */
    private function rename(string $from, string $to): void
    {
        $roles = DB::table(config('permission.table_names.roles'));

        if ((clone $roles)->where('name', $to)->exists()) {
            return;
        }

        (clone $roles)->where('name', $from)->update(['name' => $to, 'updated_at' => now()]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
