<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Estados de las tareas de un proyecto. is_closed = la tarea cuenta como cerrada.
     * Se agrega id_project (no estaba en el ER) para que cada proyecto tenga sus estados.
     */
    public function up(): void
    {
        Schema::create('status', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_project')->constrained('projects')->cascadeOnDelete();
            $table->string('name');
            $table->boolean('is_closed')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status');
    }
};
