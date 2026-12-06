<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bloque K: roles propios por empresa.
     * - id_company vacío = rol global (plataforma o plantilla: administrador, product
     *   manager, cliente). Con valor = rol creado por esa empresa, solo lo ve y asigna ella.
     * - El nombre deja de ser único en todo el sistema: es único por empresa. La app
     *   además impide que una empresa use el nombre de un rol global (RoleRequest).
     * Los roles que ya existen quedan globales (id_company null): no cambia nada para nadie.
     */
    public function up(): void
    {
        $roles = config('permission.table_names.roles');

        Schema::table($roles, function (Blueprint $table) {
            $table->foreignId('id_company')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique(['name', 'guard_name']);
            $table->unique(['id_company', 'name', 'guard_name']);
        });
    }

    public function down(): void
    {
        $roles = config('permission.table_names.roles');

        Schema::table($roles, function (Blueprint $table) {
            // Falla si dos empresas tienen un rol con el mismo nombre: hay que renombrar antes.
            $table->dropForeign(['id_company']);
            $table->dropUnique(['id_company', 'name', 'guard_name']);
            $table->dropColumn('id_company');
            $table->unique(['name', 'guard_name']);
        });
    }
};
