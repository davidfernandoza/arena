<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Relación polimórfica de archivos (tareas, comentarios, áreas, grupos,
     * respuestas, etc). id_project permite listar todos los documentos de un proyecto.
     */
    public function up(): void
    {
        Schema::create('model_has_file', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_file')->constrained('files')->cascadeOnDelete();
            $table->foreignId('id_project')->nullable()->constrained('projects')->nullOnDelete();
            $table->unsignedBigInteger('id_model');
            $table->string('model_name');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['model_name', 'id_model']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('model_has_file');
    }
};
