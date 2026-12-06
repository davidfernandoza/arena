<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Empresas:
     * - is_active: si es false, sus usuarios no pueden entrar (la desactiva el super-administrador).
     * - id_owner: quien la registró por la página pública; es el único que ve el asistente.
     * - onboarding_step: paso del asistente en que va (1 empresa, 2 teams, 3 usuarios, 4 proyectos).
     * - onboarded_at: cuándo terminó el asistente (null = pendiente).
     */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('name');
            $table->foreignId('id_owner')->nullable()->after('is_active')->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('onboarding_step')->default(1)->after('id_owner');
            $table->timestamp('onboarded_at')->nullable()->after('onboarding_step');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_owner');
            $table->dropColumn(['is_active', 'onboarding_step', 'onboarded_at']);
        });
    }
};
