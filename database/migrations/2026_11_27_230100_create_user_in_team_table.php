<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pivote: usuarios que pertenecen a un team (un usuario puede estar en varios).
     */
    public function up(): void
    {
        Schema::create('user_in_team', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_team')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('id_user')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_team', 'id_user']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_in_team');
    }
};
