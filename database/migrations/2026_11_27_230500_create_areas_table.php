<?php

use App\Enums\AreaType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Áreas de un proyecto: general, sprint o document (ver App\Enums\AreaType).
     * sprint_days: cada cuántos días se cierra un sprint (solo tipo sprint).
     * Se agrega id_project (no estaba en el ER) para saber de qué proyecto es el área.
     */
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_project')->constrained('projects')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', AreaType::values())->default(AreaType::General->value);
            $table->unsignedSmallInteger('sprint_days')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_project', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('areas');
    }
};
