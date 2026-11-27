<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pivote: usuarios que pueden llenar un formulario cerrado.
     */
    public function up(): void
    {
        Schema::create('user_has_form', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_form')->constrained('forms')->cascadeOnDelete();
            $table->foreignId('id_user')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_form', 'id_user']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_has_form');
    }
};
