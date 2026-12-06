<?php

use App\Support\RichText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Descripciones de tareas (bloque 0) y formularios (bloque X) pasan al formato del
     * editor con formato. Lo guardado antes era texto plano sin limpiar y ahora se muestra
     * como HTML: se convierte a párrafos escapados (o se limpia si ya traía etiquetas) con
     * la misma lista blanca de RichText. En tareas se respetan las imágenes de sus propios
     * archivos. Solo datos (DML); es idempotente y no se puede deshacer (no se sabe cuál
     * era el texto original exacto).
     */
    public function up(): void
    {
        $this->convert('tasks', 'task');
        $this->convert('forms', null);
    }

    public function down(): void
    {
        // Sin vuelta atrás: el HTML limpio se sigue leyendo bien como descripción.
    }

    /**
     * Recorre la tabla por bloques y reescribe solo las descripciones que cambian.
     *
     * @param  string|null  $fileOwner  alias del modelo en model_has_file (imágenes permitidas) o null (ninguna).
     */
    private function convert(string $table, ?string $fileOwner): void
    {
        DB::table($table)->whereNotNull('description')->select(['id', 'description'])
            ->chunkById(200, function ($rows) use ($table, $fileOwner): void {
                foreach ($rows as $row) {
                    $fileIds = $fileOwner === null ? [] : DB::table('model_has_file')
                        ->where('model_name', $fileOwner)
                        ->where('id_model', $row->id)
                        ->whereNull('deleted_at')
                        ->pluck('id_file')->map(fn (mixed $id): int => (int) $id)->all();

                    $clean = RichText::fromStored((string) $row->description, $fileIds);

                    if ($clean !== $row->description) {
                        DB::table($table)->where('id', $row->id)->update(['description' => $clean]);
                    }
                }
            });
    }
};
