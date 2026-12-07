<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Foto/avatar opcional de cada proyecto y de cada team. Igual que la foto de perfil
     * y el logo de la empresa: registro en files (disco privado) y se sirve por la app.
     */
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->foreignId('id_avatar_file')->nullable()->after('name')->constrained('files')->nullOnDelete();
        });

        Schema::table('teams', function (Blueprint $table) {
            $table->foreignId('id_avatar_file')->nullable()->after('name')->constrained('files')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_avatar_file');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_avatar_file');
        });
    }
};
