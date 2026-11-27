<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Log de visto: qué usuario vio qué comentario y cuándo (created_at).
     * Tabla nueva pedida en la nota del ER.
     */
    public function up(): void
    {
        Schema::create('comment_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_comment')->constrained('comments')->cascadeOnDelete();
            $table->foreignId('id_user')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_comment', 'id_user']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comment_views');
    }
};
