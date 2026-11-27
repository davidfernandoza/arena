<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catálogo de columnas reales de modelos usables en formularios (tipo
     * model_attribute). Ej: model=App\Models\User, attribute_name_db=full_name.
     */
    public function up(): void
    {
        Schema::create('model_attributes', function (Blueprint $table) {
            $table->id();
            $table->string('model');
            $table->string('attribute_name_db');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['model', 'attribute_name_db']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('model_attributes');
    }
};
