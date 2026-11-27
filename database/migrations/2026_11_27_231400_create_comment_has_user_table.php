<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pivote: usuarios etiquetados (tag) en un comentario.
     */
    public function up(): void
    {
        Schema::create('comment_has_user', function (Blueprint $table) {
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
        Schema::dropIfExists('comment_has_user');
    }
};
