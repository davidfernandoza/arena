<?php

namespace App\Actions\Projects;

use App\Enums\AreaType;
use App\Models\Project;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class CreateProject
{
    /**
     * Qué hace (simple):
     * - Crea un proyecto listo para usar: con sus teams, estados por defecto y un
     *   Backlog con su primer grupo, para poder crear tareas de inmediato.
     *
     * Paso a paso:
     * - Abre una transacción (si algo falla, no queda nada a medias).
     * - Crea el proyecto en la empresa indicada.
     * - Vincula los teams (sin duplicar).
     * - Crea los estados de config('arena.default_statuses') en ese orden.
     * - Crea el área general y su grupo de config('arena.default_backlog').
     *
     * Parámetros:
     * - $companyId: empresa dueña del proyecto.
     * - $name: nombre del proyecto.
     * - $teamIds: teams que lo trabajan (ya validados de la misma empresa).
     *
     * Retorna:
     * - Project: el proyecto creado.
     *
     * Quién llama a este método y para qué:
     * - ProjectController::store(): crear un proyecto desde la pantalla.
     *
     * A quién llama este método y para qué:
     * - Project::syncPivot(): teams. Relaciones statuses()/areas()/groups(): datos iniciales.
     *
     * @param  array<int, int>  $teamIds
     */
    public function handle(int $companyId, string $name, array $teamIds): Project
    {
        return DB::transaction(function () use ($companyId, $name, $teamIds): Project {
            $project = Project::create(['id_company' => $companyId, 'name' => $name]);

            $project->syncPivot($project->teams(), $teamIds);

            foreach (Config::array('arena.default_statuses') as $position => $status) {
                $project->statuses()->create([...$status, 'position' => $position]);
            }

            $backlog = $project->areas()->create([
                'name' => Config::string('arena.default_backlog.area'),
                'type' => AreaType::General,
            ]);
            $backlog->groups()->create(['name' => Config::string('arena.default_backlog.group')]);

            return $project;
        });
    }
}
