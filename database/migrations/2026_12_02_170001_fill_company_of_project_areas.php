<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Solo datos (bloque W): las áreas de proyecto existentes guardan la empresa de su
     * proyecto en id_company. Idempotente; al revertir no hace falta deshacer nada (la
     * columna se borra en la migración anterior).
     */
    public function up(): void
    {
        DB::table('areas')->whereNull('id_company')->whereNotNull('id_project')->orderBy('id')
            ->chunkById(500, function ($areas): void {
                foreach ($areas as $area) {
                    $companyId = DB::table('projects')->where('id', $area->id_project)->value('id_company');
                    DB::table('areas')->where('id', $area->id)->update(['id_company' => $companyId]);
                }
            });
    }

    public function down(): void
    {
        // Nada: la columna id_company se elimina en el down() de la migración anterior.
    }
};
