<?php

use App\Enums\TaskPriority;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tareas de un proyecto. priority se agregó según nota del ER.
     */
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_status')->constrained('status')->restrictOnDelete();
            $table->foreignId('id_project')->constrained('projects')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('priority', TaskPriority::values())->default(TaskPriority::Normal->value);
            $table->dateTime('start_date')->nullable();
            $table->dateTime('end_date')->nullable();
            $table->unsignedInteger('hours')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_project', 'id_status']);
            $table->index(['id_project', 'priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
