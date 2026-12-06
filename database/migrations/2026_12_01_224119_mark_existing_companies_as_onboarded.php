<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Las empresas que ya existían no pasan por el asistente: se marcan como terminadas.
     */
    public function up(): void
    {
        DB::table('companies')->whereNull('onboarded_at')->update(['onboarded_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        // No se revierte: no se sabe qué empresas estaban pendientes antes.
    }
};
