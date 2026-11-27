<?php

use App\Enums\FormType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Formularios dinámicos. Al llenarse crean una tarea en id_group con id_status.
     * El link usa uuid. Nombre de tarea: <task_name_base>:<respuesta task_name><n°>.
     */
    public function up(): void
    {
        Schema::create('forms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_company')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('id_group')->constrained('groups')->restrictOnDelete();
            $table->foreignId('id_status')->constrained('status')->restrictOnDelete();
            $table->enum('type', FormType::values())->default(FormType::Public->value);
            $table->uuid('uuid')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('task_name_base');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forms');
    }
};
