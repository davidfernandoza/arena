<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Dependencias entre grupos: las tareas que entran al grupo "in" se copian
     * en group_has_task a cada grupo "out" (ej. sprint -> backlog).
     */
    public function up(): void
    {
        Schema::create('group_dependencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_group_in')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('id_group_out')->constrained('groups')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_group_in', 'id_group_out']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_dependencies');
    }
};
