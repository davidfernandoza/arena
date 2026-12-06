<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pivote: teams a los que entrará la persona cuando acepte la invitación.
     */
    public function up(): void
    {
        Schema::create('invitation_has_team', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_invitation')->constrained('invitations')->cascadeOnDelete();
            $table->foreignId('id_team')->constrained('teams')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_invitation', 'id_team']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_has_team');
    }
};
