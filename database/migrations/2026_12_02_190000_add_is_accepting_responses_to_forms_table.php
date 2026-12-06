<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bloque G: abrir/cerrar la recepción de respuestas sin borrar el formulario.
     * Los formularios existentes siguen recibiendo respuestas (default true).
     */
    public function up(): void
    {
        Schema::table('forms', function (Blueprint $table) {
            $table->boolean('is_accepting_responses')->default(true)->after('task_counter');
        });
    }

    public function down(): void
    {
        Schema::table('forms', function (Blueprint $table) {
            $table->dropColumn('is_accepting_responses');
        });
    }
};
