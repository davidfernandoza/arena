<?php

namespace App\Actions\Sprints;

use App\Models\Area;
use App\Models\Group;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Config;

class StartSprint
{
    /**
     * Qué hace (simple):
     * - Crea un sprint (grupo) en un área de sprints con su número, nombre y fechas.
     *
     * Paso a paso:
     * - Arma el nombre con config('arena.sprint_name') (ej. "Sprint 3").
     * - Fecha de inicio = $startsAt; cierre = inicio + sprint_days del área.
     * - Crea el grupo en el área.
     * - Si el área tiene grupo de copia por defecto (id_copy_group), el sprint copia ahí sus tareas.
     *
     * Parámetros:
     * - $area: área tipo sprint.
     * - $number: número del sprint (1, 2, 3...).
     * - $startsAt: cuándo empieza.
     *
     * Retorna:
     * - Group: el sprint creado.
     *
     * Quién llama a este método y para qué:
     * - AreaController::store(): crear "Sprint 1" al crear el área.
     * - CloseSprint: crear el siguiente sprint al cerrar el actual.
     *
     * A quién llama este método y para qué:
     * - Area::groups()->create().
     */
    public function handle(Area $area, int $number, CarbonImmutable $startsAt): Group
    {
        $sprint = $area->groups()->create([
            'name' => str_replace(':number', (string) $number, Config::string('arena.sprint_name')),
            'sprint_number' => $number,
            'start_date' => $startsAt,
            'end_date' => $startsAt->addDays((int) $area->sprint_days),
        ]);

        // Grupo de copia por defecto del área: el sprint nace copiando sus tareas ahí.
        if ($area->id_copy_group !== null) {
            $sprint->syncPivot($sprint->outGroups(), [$area->id_copy_group]);
        }

        return $sprint;
    }
}
