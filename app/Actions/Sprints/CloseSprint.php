<?php

namespace App\Actions\Sprints;

use App\Actions\Notifications\NotifyProjectEvent;
use App\Enums\NotificationEvent;
use App\Models\Area;
use App\Models\Group;
use App\Models\Project;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

class CloseSprint
{
    public function __construct(
        private StartSprint $startSprint,
        private NotifyProjectEvent $notify,
    ) {}

    /**
     * Qué hace (simple):
     * - Cierra el sprint actual de un área y abre el siguiente (Sprint N → Sprint N+1).
     *   Las tareas NO se mueven solas (bloque 0.4): se pasan con el botón "Pasar al
     *   siguiente sprint" (MoveOpenTasksToNextSprint). Todo o nada.
     *
     * Paso a paso:
     * - Abre una transacción y bloquea el área (si dos procesos cierran a la vez, uno espera).
     * - Busca el último sprint. Si no hay ninguno, crea el Sprint 1 y termina.
     * - Si se pidió cerrar un sprint específico y ya no es el último, no hace nada
     *   (evita crear dos sprints por doble clic o por el cron).
     * - Inicio del nuevo:
     *   - si el actual ya venció, el periodo que contiene "ahora", contando desde su
     *     fecha de cierre (bloque J: si el cron estuvo apagado varios periodos, se pone
     *     al día de una vez, sin sprints vacíos en medio). Normalmente es su misma fecha
     *     de cierre;
     *   - si se cierra antes de tiempo, ahora (y el actual queda cerrado ahora).
     * - Crea Sprint N+1 y le copia las dependencias del actual (ej. → Backlog).
     * - Si algo falla se revierte todo: no queda un sprint a medias.
     * - Bloque A: avisa "sprint cerrado" y "sprint abierto" a los teams del proyecto
     *   (según sus reglas); los avisos salen solo si la transacción terminó bien.
     *
     * Parámetros:
     * - $area: área tipo sprint.
     * - $expectedSprintId: opcional; sprint que se quiere cerrar (el que vio el usuario o el cron).
     *
     * Retorna:
     * - Group|null: el sprint nuevo, o null si no hizo nada.
     *
     * Quién llama a este método y para qué:
     * - Comando arena:rollover-sprints (cada hora, sprints vencidos).
     * - AreaController::closeSprint() (botón "Nuevo sprint" / "Cerrar sprint ahora").
     *
     * A quién llama este método y para qué:
     * - catchUpStart(): inicio del nuevo sprint si el actual venció.
     * - StartSprint::handle(): crear el sprint.
     * - Group::syncPivot(): copiar dependencias.
     * - NotifyProjectEvent::forProject(): avisos de sprint.
     */
    public function handle(Area $area, ?int $expectedSprintId = null, ?CarbonImmutable $startsAt = null): ?Group
    {
        $closed = null;

        $next = DB::transaction(function () use ($area, $expectedSprintId, $startsAt, &$closed): ?Group {
            Area::query()->whereKey($area->id)->lockForUpdate()->first();

            $current = $area->groups()->reorder()->whereNotNull('sprint_number')->orderByDesc('sprint_number')->first();
            $now = Date::now();

            if ($current === null) {
                return $this->startSprint->handle($area, 1, $startsAt ?? $now);
            }

            if ($expectedSprintId !== null && $current->id !== $expectedSprintId) {
                return null;
            }

            if ($startsAt !== null) {
                // Día de inicio elegido ("+" de sprints): el actual se cierra ese día (si
                // terminaba después) y el nuevo empieza ahí.
                if ($current->end_date === null || $current->end_date->greaterThan($startsAt)) {
                    $current->update(['end_date' => $startsAt]);
                }
            } elseif ($current->end_date !== null && $current->end_date->lessThan($now)) {
                // Venció: queda cerrado en su fecha; el nuevo arranca en el periodo de hoy (bloque J).
                $startsAt = $this->catchUpStart($current->end_date, (int) $area->sprint_days, $now);
            } else {
                // Cierre antes de tiempo: el actual queda cerrado ahora.
                $startsAt = $now;
                $current->update(['end_date' => $now]);
            }

            $closed = $current;

            $next = $this->startSprint->handle($area, (int) $current->sprint_number + 1, $startsAt);
            // Sin grupo de copia por defecto en el área, hereda la copia del sprint anterior.
            if ($area->id_copy_group === null) {
                $next->syncPivot($next->outGroups(), $current->outGroups()->pluck('groups.id')->all());
            }

            return $next;
        });

        $project = Project::withoutGlobalScopes()->find($area->id_project);

        if ($project !== null && $next !== null) {
            if ($closed !== null) {
                $this->notify->forProject(NotificationEvent::SprintClosed, $project, ['sprint' => $closed->name]);
            }

            $this->notify->forProject(NotificationEvent::SprintStarted, $project, ['sprint' => $next->name]);
        }

        return $next;
    }

    /**
     * Qué hace (simple):
     * - Calcula cuándo empieza el sprint nuevo si el anterior ya venció. Si el cron
     *   estuvo apagado varios periodos, salta los periodos perdidos y devuelve el
     *   inicio del periodo en el que estamos hoy (bloque J).
     *
     * Paso a paso:
     * - Cuenta cuántos periodos completos de $days días pasaron desde $endedAt.
     * - Suma esos periodos a $endedAt.
     * - Ajuste por horarios/redondeo: si el periodo resultante ya terminó, avanza uno;
     *   si empieza después de ahora, retrocede uno.
     *
     * Parámetros:
     * - $endedAt: fecha de cierre del sprint vencido.
     * - $days: duración del sprint del área (mínimo 1).
     * - $now: ahora.
     *
     * Retorna:
     * - CarbonImmutable: inicio del sprint nuevo (<= ahora < inicio + $days).
     *
     * Quién llama a este método y para qué:
     * - handle(), al cerrar un sprint vencido.
     *
     * A quién llama este método y para qué:
     * - Métodos de fecha de Carbon.
     */
    private function catchUpStart(CarbonImmutable $endedAt, int $days, CarbonImmutable $now): CarbonImmutable
    {
        $days = max(1, $days);
        $startsAt = $endedAt->addDays((int) floor($endedAt->diffInDays($now) / $days) * $days);

        if ($startsAt->addDays($days)->lessThanOrEqualTo($now)) {
            $startsAt = $startsAt->addDays($days);
        } elseif ($startsAt->greaterThan($now)) {
            $startsAt = $startsAt->subDays($days);
        }

        return $startsAt;
    }
}
