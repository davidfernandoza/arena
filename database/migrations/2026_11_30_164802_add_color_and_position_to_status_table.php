<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Color (hex) y orden de los estados, como en ClickUp. El tablero kanban
     * ordena sus columnas por position (decisión P12 del plan).
     */
    public function up(): void
    {
        Schema::table('status', function (Blueprint $table) {
            $table->string('color', 7)->default('#94a3b8')->after('name');
            $table->unsignedInteger('position')->default(0)->after('is_closed');

            $table->index(['id_project', 'position']);
        });
    }

    public function down(): void
    {
        Schema::table('status', function (Blueprint $table) {
            $table->dropIndex(['id_project', 'position']);
            $table->dropColumn(['color', 'position']);
        });
    }
};
