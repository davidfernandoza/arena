<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pivote: teams vinculados a una tarea (sus miembros pueden verla).
     */
    public function up(): void
    {
        Schema::create('task_has_team', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_task')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('id_team')->constrained('teams')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_task', 'id_team']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_has_team');
    }
};
