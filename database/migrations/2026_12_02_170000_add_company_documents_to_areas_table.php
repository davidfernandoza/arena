<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Áreas de documentos de la empresa (bloque W): un área puede no tener proyecto
     * (id_project null) y entonces pertenece a la empresa (id_company). id_company se
     * llena también en las áreas de proyecto (siguiente migración) para saber siempre la
     * empresa. is_company_wide: "Visible para toda la empresa" (desmarcado por defecto).
     */
    public function up(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->foreignId('id_project')->nullable()->change();
            $table->foreignId('id_company')->nullable()->after('id_project')->constrained('companies')->cascadeOnDelete();
            $table->boolean('is_company_wide')->default(false)->after('sprint_days');

            $table->index(['id_company', 'id_project']);
        });
    }

    public function down(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->dropIndex(['id_company', 'id_project']);
            $table->dropConstrainedForeignId('id_company');
            $table->dropColumn('is_company_wide');
        });
    }
};
