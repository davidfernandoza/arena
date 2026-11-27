<?php

use App\Enums\AttributeType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Campos dinámicos de un formulario. type: ver App\Enums\AttributeType.
     * is_required y position se agregan para que funcione como formularios de ClickUp.
     */
    public function up(): void
    {
        Schema::create('attributes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_form')->constrained('forms')->cascadeOnDelete();
            $table->foreignId('id_model_attribute')->nullable()->constrained('model_attributes')->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', AttributeType::values());
            $table->boolean('is_required')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['id_form', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attributes');
    }
};
