<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Comentarios de una tarea. id_user = autor. id_comment_response = comentario
     * al que responde (relación recursiva).
     */
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_user')->constrained('users')->cascadeOnDelete();
            $table->foreignId('id_task')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('id_comment_response')->nullable()->constrained('comments')->nullOnDelete();
            $table->text('comment');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};
