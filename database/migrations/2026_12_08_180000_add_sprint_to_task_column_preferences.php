<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Columna nueva "Sprint" en la lista de tareas: a quien ya guardó su elección de columnas
 * se le agrega después de "Entrega" (end_date) para que la vea sin tener que activarla.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereNotNull('preferences')->orderBy('id')->each(function (object $user): void {
            $preferences = json_decode((string) $user->preferences, true);
            $columns = $preferences['tasks.columns'] ?? null;

            if (! is_array($columns) || in_array('sprint', $columns, true)) {
                return;
            }

            $index = array_search('end_date', $columns, true);
            array_splice($columns, $index === false ? count($columns) : $index + 1, 0, ['sprint']);
            $preferences['tasks.columns'] = $columns;

            DB::table('users')->where('id', $user->id)->update(['preferences' => json_encode($preferences)]);
        });
    }

    public function down(): void
    {
        // Sin vuelta atrás: quitar la columna se hace desde la pantalla.
    }
};
