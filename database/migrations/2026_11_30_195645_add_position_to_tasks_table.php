<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Orden de las tareas dentro de cada estado (columna del tablero), para poder
     * reordenarlas arrastrando.
     */
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->unsignedInteger('position')->default(0)->after('hours');

            $table->index(['id_project', 'id_status', 'position']);
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropIndex(['id_project', 'id_status', 'position']);
            $table->dropColumn('position');
        });
    }
};
