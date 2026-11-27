<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Grupos de un área. En área sprint cada grupo es un sprint (start_date/end_date)
     * y sprint_number guarda el consecutivo (Sprint 1, Sprint 2...). En área
     * document los grupos funcionan como carpetas.
     */
    public function up(): void
    {
        Schema::create('groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_area')->constrained('areas')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->dateTime('start_date')->nullable();
            $table->dateTime('end_date')->nullable();
            $table->unsignedInteger('sprint_number')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_area', 'sprint_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('groups');
    }
};
