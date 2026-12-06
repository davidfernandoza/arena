<?php

namespace App\Actions\Projects;

use App\Actions\Sprints\StartSprint;
use App\Enums\AreaType;
use App\Models\Area;
use App\Models\Group;
use App\Models\Project;
use App\Models\Status;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/**
 * Copia la configuración de un proyecto a otro recién creado (bloque U).
 */
class CopyProjectConfiguration
{
    public function __construct(private StartSprint $startSprint) {}

    /**
     * Qué hace (simple):
     * - Deja el proyecto nuevo configurado igual que otro: mismos estados, áreas, grupos,
     *   dependencias entre grupos y teams. No copia tareas, comentarios, archivos ni
     *   formularios.
     *
     * Paso a paso:
     * - Copia los estados (nombre, color, orden, cerrado, descripción).
     * - Copia las áreas (nombre, descripción, tipo y días de sprint).
     *   - Área de sprints: no copia sus sprints; arranca el Sprint 1 desde hoy, como
     *     cuando se crea un área de sprints a mano.
     *   - Otras áreas: copia sus grupos (nombre y descripción, sin fechas) y guarda
     *     "id viejo → id nuevo".
     * - Copia las dependencias entre grupos usando ese mapa (solo entre grupos copiados).
     * - Agrega los teams del proyecto origen sin quitar los que ya tenga el nuevo.
     *   El líder no se copia: vive en el team (bloque T), así que llega con él.
     * - No abre transacción propia: la llama CreateProject dentro de la suya.
     *
     * Parámetros:
     * - $source: proyecto del que se copia (ya validado: visible y de la misma empresa).
     * - $target: proyecto nuevo, todavía sin estados ni áreas.
     *
     * Retorna:
     * - void.
     *
     * Quién llama a este método y para qué:
     * - CreateProject::handle(): cuando se eligió "Copiar configuración de…".
     *
     * A quién llama este método y para qué:
     * - StartSprint::handle(): crear el Sprint 1 del área de sprints.
     * - copyGroupDependencies(): dependencias remapeadas.
     * - Project::attachWithoutDuplicating(): teams.
     */
    public function handle(Project $source, Project $target): void
    {
        $source->statuses()->orderBy('position')->get()
            ->each(fn (Status $status) => $target->statuses()->create(
                $status->only(['name', 'color', 'is_closed', 'position', 'description']),
            ));

        /** @var array<int, int> $groupMap id del grupo origen => id del grupo copiado */
        $groupMap = [];

        foreach ($source->areas()->with('groups')->orderBy('id')->get() as $area) {
            /** @var Area $copy */
            $copy = $target->areas()->create($area->only(['name', 'description', 'type', 'sprint_days']));

            if ($area->type === AreaType::Sprint) {
                $this->startSprint->handle($copy, 1, Date::now());

                continue;
            }

            foreach ($area->groups as $group) {
                $groupMap[$group->id] = $copy->groups()->create($group->only(['name', 'description']))->id;
            }
        }

        $this->copyGroupDependencies($groupMap);

        $target->attachWithoutDuplicating(
            $target->teams(),
            $source->teams()->pluck('teams.id')->map(fn (mixed $id): int => (int) $id)->all(),
        );
    }

    /**
     * Qué hace (simple):
     * - Repite en los grupos copiados las mismas flechas "A → B" del proyecto origen.
     *
     * Paso a paso:
     * - Lee las dependencias activas cuyos dos extremos estén en el mapa.
     * - Las agrupa por grupo de entrada y las guarda en el grupo copiado con los ids nuevos.
     *
     * Parámetros:
     * - $groupMap: id del grupo origen => id del grupo copiado.
     *
     * Retorna:
     * - void.
     *
     * Quién llama a este método y para qué:
     * - handle(): después de copiar los grupos.
     *
     * A quién llama este método y para qué:
     * - Tabla Group::DEPENDENCIES_TABLE (lectura) y Group::syncPivot() (escritura con historial).
     *
     * @param  array<int, int>  $groupMap
     */
    private function copyGroupDependencies(array $groupMap): void
    {
        if ($groupMap === []) {
            return;
        }

        $sourceIds = array_keys($groupMap);

        $edges = DB::table(Group::DEPENDENCIES_TABLE)
            ->whereIn('id_group_in', $sourceIds)
            ->whereIn('id_group_out', $sourceIds)
            ->whereNull('deleted_at')
            ->get(['id_group_in', 'id_group_out'])
            ->groupBy('id_group_in');

        foreach ($edges as $inId => $rows) {
            $group = Group::query()->findOrFail($groupMap[(int) $inId]);
            $group->syncPivot(
                $group->outGroups(),
                $rows->map(fn (object $row): int => $groupMap[(int) $row->id_group_out])->values()->all(),
            );
        }
    }
}
