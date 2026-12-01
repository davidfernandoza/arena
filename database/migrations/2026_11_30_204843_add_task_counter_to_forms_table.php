<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Consecutivo de tareas creadas por cada formulario (decisión P10):
     * nombre = <task_name_base>:<respuesta task_name><task_counter>.
     */
    public function up(): void
    {
        Schema::table('forms', function (Blueprint $table) {
            $table->unsignedInteger('task_counter')->default(0)->after('task_name_base');
        });
    }

    public function down(): void
    {
        Schema::table('forms', function (Blueprint $table) {
            $table->dropColumn('task_counter');
        });
    }
};
