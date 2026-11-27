<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Respuestas de un formulario, ligadas a la tarea que se creó al llenarlo.
     * id_option para tipo options, archivos (tipo bin) vía model_has_file,
     * id_user nulo si respondió alguien sin cuenta (formulario público).
     */
    public function up(): void
    {
        Schema::create('responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_task')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('id_attribute')->constrained('attributes')->cascadeOnDelete();
            $table->foreignId('id_option')->nullable()->constrained('options')->nullOnDelete();
            $table->foreignId('id_user')->nullable()->constrained('users')->nullOnDelete();
            $table->text('response')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('responses');
    }
};
