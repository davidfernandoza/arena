<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pivote: teams que trabajan un proyecto. Pertenecer al team permite
     * ver el proyecto y sus tareas.
     */
    public function up(): void
    {
        Schema::create('project_has_team', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_project')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('id_team')->constrained('teams')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_project', 'id_team']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_has_team');
    }
};
