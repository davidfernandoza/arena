<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Grupo de copia por defecto de un área de sprints: todo sprint nuevo del área copia
     * sus tareas a este grupo (se elige al crear el área; null = sin copia).
     */
    public function up(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->foreignId('id_copy_group')->nullable()->after('sprint_days')->constrained('groups')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_copy_group');
        });
    }
};
