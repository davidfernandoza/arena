<?php

namespace App\Console\Commands;

use App\Actions\Sprints\CloseSprint;
use App\Enums\AreaType;
use App\Models\Area;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Date;
use Throwable;

#[Signature('arena:rollover-sprints')]
#[Description('Cierra los sprints vencidos y abre el siguiente en cada área de sprints.')]
class RolloverSprints extends Command
{
    /**
     * Qué hace (simple):
     * - Revisa todas las áreas de sprints y, si su sprint actual ya venció (o no tiene
     *   ninguno), lo cierra y abre el siguiente.
     *
     * Paso a paso:
     * - Recorre las áreas tipo sprint por bloques (no carga todo en memoria).
     * - Solo actúa si el último sprint tiene fecha de cierre <= ahora, o si no hay sprint.
     *   Así no nace un sprint nuevo cada hora.
     * - Llama a CloseSprint con el id del sprint visto (si otro proceso ya lo cerró, no repite).
     *   Si el cron estuvo apagado varios periodos, CloseSprint abre directamente el sprint
     *   del periodo actual (bloque J): una sola ejecución basta para ponerse al día.
     * - Si un área falla, reporta el error (logs/Sentry) y sigue con las demás.
     *
     * Parámetros:
     * - $closeSprint: acción que cierra y abre sprints.
     *
     * Retorna:
     * - int: código de salida (0 = bien, 1 = hubo errores).
     *
     * Quién llama a este método y para qué:
     * - El scheduler (routes/console.php), cada hora.
     *
     * A quién llama este método y para qué:
     * - CloseSprint::handle() y report().
     */
    public function handle(CloseSprint $closeSprint): int
    {
        $now = Date::now();
        $closed = 0;
        $failed = 0;

        Area::query()->where('type', AreaType::Sprint)->chunkById(100, function ($areas) use ($closeSprint, $now, &$closed, &$failed): void {
            foreach ($areas as $area) {
                $current = $area->groups()->reorder()->whereNotNull('sprint_number')->orderByDesc('sprint_number')->first();

                if ($current !== null && ($current->end_date === null || $current->end_date->greaterThan($now))) {
                    continue;
                }

                try {
                    $closeSprint->handle($area, $current?->id);
                    $closed++;
                } catch (Throwable $exception) {
                    report($exception);
                    $failed++;
                }
            }
        });

        $this->info("Sprints abiertos: {$closed}. Errores: {$failed}.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
