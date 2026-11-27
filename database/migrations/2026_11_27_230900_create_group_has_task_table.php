<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pivote: tareas de cada grupo (una tarea puede estar en varios grupos).
     */
    public function up(): void
    {
        Schema::create('group_has_task', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_group')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('id_task')->constrained('tasks')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_group', 'id_task']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_has_task');
    }
};
