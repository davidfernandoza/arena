<?php

namespace App\Actions\Projects;

use App\Enums\AreaType;
use App\Models\Project;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class CreateProject
{
    public function __construct(private CopyProjectConfiguration $copyConfiguration) {}

    /**
     * Qué hace (simple):
     * - Crea un proyecto listo para usar: con sus teams, estados por defecto y un
     *   Backlog con su primer grupo, para poder crear tareas de inmediato.
     * - Si se eligió "Copiar configuración de…", en vez de los valores por defecto copia
     *   la configuración de ese proyecto (bloque U).
     *
     * Paso a paso:
     * - Abre una transacción (si algo falla, no queda nada a medias).
     * - Crea el proyecto en la empresa indicada.
     * - Vincula los teams (sin duplicar).
     * - Con proyecto origen: CopyProjectConfiguration (estados, áreas, grupos,
     *   dependencias y teams del origen) y termina.
     * - Sin proyecto origen: crea los estados de config('arena.default_statuses') en ese
     *   orden y el área general con su grupo de config('arena.default_backlog').
     *
     * Parámetros:
     * - $companyId: empresa dueña del proyecto.
     * - $name: nombre del proyecto.
     * - $teamIds: teams que lo trabajan (ya validados de la misma empresa).
     * - $copyFrom: proyecto del que se copia la configuración, o null (ya validado:
     *   visible para quien crea y de la misma empresa).
     *
     * Retorna:
     * - Project: el proyecto creado.
     *
     * Quién llama a este método y para qué:
     * - ProjectController::store(): crear un proyecto desde la pantalla.
     *
     * A quién llama este método y para qué:
     * - Project::syncPivot(): teams. Relaciones statuses()/areas()/groups(): datos iniciales.
     * - CopyProjectConfiguration::handle(): copiar la configuración de otro proyecto.
     *
     * @param  array<int, int>  $teamIds
     */
    public function handle(int $companyId, string $name, array $teamIds, ?Project $copyFrom = null): Project
    {
        return DB::transaction(function () use ($companyId, $name, $teamIds, $copyFrom): Project {
            $project = Project::create(['id_company' => $companyId, 'name' => $name]);

            $project->syncPivot($project->teams(), $teamIds);

            if ($copyFrom !== null) {
                $this->copyConfiguration->handle($copyFrom, $project);

                return $project;
            }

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
