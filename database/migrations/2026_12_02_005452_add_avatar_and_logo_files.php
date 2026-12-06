<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Foto de perfil del usuario y logo de la empresa (bloque V). Ambos opcionales y
     * guardados como registros de files en el disco privado.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('id_avatar_file')->nullable()->after('id_company')->constrained('files')->nullOnDelete();
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->foreignId('id_logo_file')->nullable()->after('name')->constrained('files')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_logo_file');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_avatar_file');
        });
    }
};
