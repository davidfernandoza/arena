<?php

namespace Database\Seeders;

use App\Models\ModelAttribute;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class ModelAttributesSeeder extends Seeder
{
    /**
     * Qué hace (simple):
     * - Llena el catálogo model_attributes con la lista blanca de config
     *   ('arena.form_model_attributes'): las únicas columnas que un formulario puede
     *   usar como lista de opciones. Nunca columnas sensibles (contraseñas, tokens).
     *
     * Paso a paso:
     * - Por cada entrada, convierte el alias en su clase y revisa que la columna exista
     *   en la base de datos (si no, se detiene con un error claro).
     * - Crea o actualiza el registro sin duplicar.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - void.
     *
     * Quién llama a este método y para qué:
     * - DatabaseSeeder::run().
     *
     * A quién llama este método y para qué:
     * - Relation::getMorphedModel(), Schema::hasColumn(), ModelAttribute::updateOrCreate().
     */
    public function run(): void
    {
        foreach (Config::array('arena.form_model_attributes') as $entry) {
            $class = Relation::getMorphedModel($entry['model']);

            if ($class === null || ! Schema::hasColumn((new $class)->getTable(), $entry['attribute'])) {
                throw new InvalidArgumentException("model_attributes: {$entry['model']}.{$entry['attribute']} no existe.");
            }

            ModelAttribute::updateOrCreate(
                ['model' => $entry['model'], 'attribute_name_db' => $entry['attribute']],
                ['description' => $entry['description']],
            );
        }
    }
}
