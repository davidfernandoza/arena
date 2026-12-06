<?php

namespace App\Console\Commands;

use App\Actions\Notifications\NotifyProjectEvent;
use App\Enums\NotificationEvent;
use App\Models\Status;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;

#[Signature('arena:notify-due-tasks')]
#[Description('Avisa de tareas abiertas con entrega próxima y de las que vencieron ayer.')]
class NotifyDueTasks extends Command
{
    /**
     * Qué hace (simple):
     * - Una vez al día avisa: "la tarea vence el …" (entrega próxima) y "la tarea venció
     *   el …" (vencida). Cada tarea recibe cada aviso una sola vez porque mira un solo día.
     *
     * Paso a paso:
     * - Entrega próxima: tareas abiertas con fecha de entrega = hoy + due_soon_days.
     * - Vencida: tareas abiertas con fecha de entrega = ayer.
     * - "Abierta" = su estado no es cerrado.
     * - Recorre por bloques y avisa con NotifyProjectEvent (reglas de cada proyecto).
     *
     * Parámetros:
     * - $notify: servicio de avisos.
     *
     * Retorna:
     * - int: código de salida.
     *
     * Quién llama a este método y para qué:
     * - El scheduler (routes/console.php), cada día a las 8:00.
     *
     * A quién llama este método y para qué:
     * - NotifyProjectEvent::forTask().
     */
    public function handle(NotifyProjectEvent $notify): int
    {
        $today = Date::today()->toImmutable();
        $sent = $this->notifyOn($notify, $today->addDays(Config::integer('arena.notifications.due_soon_days')), NotificationEvent::DueSoon)
            + $this->notifyOn($notify, $today->subDay(), NotificationEvent::Overdue);

        $this->info("Tareas avisadas: {$sent}.");

        return self::SUCCESS;
    }

    /**
     * Avisa de las tareas abiertas cuya entrega cae en $day. Devuelve cuántas fueron.
     */
    private function notifyOn(NotifyProjectEvent $notify, CarbonImmutable $day, NotificationEvent $event): int
    {
        $count = 0;
        $closedStatuses = Status::withoutGlobalScopes()->where('is_closed', true)->select('id');

        Task::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->whereDate('end_date', $day->toDateString())
            ->whereNotIn('id_status', $closedStatuses)
            ->chunkById(200, function ($tasks) use ($notify, $event, &$count): void {
                foreach ($tasks as $task) {
                    $notify->forTask($event, $task, ['date' => $task->end_date?->format('d/m/Y') ?? '']);
                    $count++;
                }
            });

        return $count;
    }
}
