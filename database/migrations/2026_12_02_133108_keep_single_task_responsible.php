<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Un solo responsable por tarea (bloque 0.2). En tareas con varios responsables queda
     * el vínculo activo más antiguo (menor id del pivote, sin deleted_at); los demás pasan
     * a personas vinculadas (is_responsible = false). Nadie pierde acceso a la tarea.
     * Solo datos (DML); no se puede deshacer porque no se sabe quién era responsable antes.
     */
    public function up(): void
    {
        $keep = DB::table('task_has_user')
            ->where('is_responsible', true)
            ->whereNull('deleted_at')
            ->groupBy('id_task')
            ->havingRaw('COUNT(*) > 1')
            ->selectRaw('id_task, MIN(id) as keep_id')
            ->get();

        foreach ($keep as $row) {
            DB::table('task_has_user')
                ->where('id_task', $row->id_task)
                ->where('is_responsible', true)
                ->whereNull('deleted_at')
                ->where('id', '<>', $row->keep_id)
                ->update(['is_responsible' => false]);
        }
    }

    public function down(): void
    {
        // Sin vuelta atrás: los responsables extra quedaron como vinculados.
    }
};
