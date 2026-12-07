<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Identificación de la persona (tipo + número) y la marca que obliga a cambiar la
     * contraseña cuando es igual al número de documento.
     * - Las columnas del documento son nullable solo por los usuarios que ya existían;
     *   todos los formularios las piden como obligatorias.
     * - Un mismo tipo + número no se puede repetir (MySQL permite varios NULL).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('document_type', 10)->nullable()->after('full_name');
            $table->string('document_number', 20)->nullable()->after('document_type');
            $table->boolean('must_change_password')->default(false)->after('password');
            $table->unique(['document_type', 'document_number']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['document_type', 'document_number']);
            $table->dropColumn(['document_type', 'document_number', 'must_change_password']);
        });
    }
};
