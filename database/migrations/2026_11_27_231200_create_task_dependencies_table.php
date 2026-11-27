<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Dependencias entre tareas (la tarea "in" depende/bloquea a la tarea "out").
     */
    public function up(): void
    {
        Schema::create('task_dependencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_task_in')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('id_task_out')->constrained('tasks')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_task_in', 'id_task_out']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_dependencies');
    }
};
