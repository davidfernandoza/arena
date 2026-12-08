<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Subtareas: una tarea puede tener una tarea padre del mismo proyecto (un solo nivel).
 * Si se borra físicamente la tarea padre, se borran sus subtareas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('id_parent')->nullable()->after('id_project')->constrained('tasks')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_parent');
        });
    }
};
