<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pivotes de acceso a un área de documentos de la empresa (bloque W): teams y
     * personas que pueden entrar cuando el área no es "visible para toda la empresa".
     * Con soft delete, como todos los pivotes del sistema.
     */
    public function up(): void
    {
        Schema::create('area_has_team', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_area')->constrained('areas')->cascadeOnDelete();
            $table->foreignId('id_team')->constrained('teams')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_area', 'id_team']);
        });

        Schema::create('area_has_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_area')->constrained('areas')->cascadeOnDelete();
            $table->foreignId('id_user')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_area', 'id_user']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('area_has_user');
        Schema::dropIfExists('area_has_team');
    }
};
