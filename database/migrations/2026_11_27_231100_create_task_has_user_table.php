<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Usuarios vinculados a una tarea: responsable, creador u otro vínculo.
     */
    public function up(): void
    {
        Schema::create('task_has_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_user')->constrained('users')->cascadeOnDelete();
            $table->foreignId('id_task')->constrained('tasks')->cascadeOnDelete();
            $table->boolean('is_responsible')->default(false);
            $table->boolean('is_creator')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_task', 'id_user']);
            $table->index(['id_user', 'id_task']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_has_user');
    }
};
