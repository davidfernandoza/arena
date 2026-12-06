<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Marca qué miembro es el líder del team (bloque T). Máximo uno por team:
     * lo garantiza Team::setLeader() (apaga a todos y prende solo al elegido).
     */
    public function up(): void
    {
        Schema::table('user_in_team', function (Blueprint $table) {
            $table->boolean('is_leader')->default(false)->after('id_user');
            $table->index(['id_team', 'is_leader']);
        });
    }

    public function down(): void
    {
        Schema::table('user_in_team', function (Blueprint $table) {
            $table->dropIndex(['id_team', 'is_leader']);
            $table->dropColumn('is_leader');
        });
    }
};
