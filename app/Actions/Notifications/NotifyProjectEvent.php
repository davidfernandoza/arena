<?php

namespace App\Actions\Notifications;

use App\Enums\NotificationEvent;
use App\Enums\NotificationRecipient;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Notifications\ArenaNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Punto único para mandar avisos (bloque A): decide a quién (reglas del proyecto),
 * quita a quien hizo la acción y a quien no puede ver la tarea, arma el texto y
 * envía ArenaNotification (campanita y/o correo según cada persona).
 * Un error al avisar nunca rompe la acción principal: se reporta y sigue.
 */
class NotifyProjectEvent
{
    /**
     * Qué hace (simple):
     * - Avisa de algo que pasó en una tarea (creada, asignada, comentada, etc.).
     *
     * Paso a paso:
     * - Lee a quién avisar por este evento en el proyecto (reglas o valores por defecto).
     * - Junta las personas: responsable, creador, vinculados, mencionados y/o miembros
     *   de los teams del proyecto.
     * - Quita a quien hizo la acción, a los excluidos, a usuarios de empresas
     *   desactivadas y a quien no puede ver la tarea (Task::visibleTo).
     * - Envía el aviso con enlace directo a la tarea (?task=ID).
     *
     * Parámetros:
     * - $event: tipo de aviso.
     * - $task: tarea.
     * - $replace: datos extra del texto (ej. "status", "date").
     * - $mentionedIds: personas mencionadas (solo para el destinatario "mencionados").
     * - $excludeIds: personas a las que no se avisa (ej. ya recibieron "te mencionaron").
     *
     * Retorna:
     * - void.
     *
     * Quién llama a este método y para qué:
     * - CreateTask, SaveTaskRelations, Task (cambio de estado), CommentController,
     *   FileController y el comando arena:notify-due-tasks.
     *
     * A quién llama este método y para qué:
     * - Project::notificationRecipients(), recipientIds(), visibleUsers(), send().
     *
     * @param  array<string, string>  $replace
     * @param  array<int, int>  $mentionedIds
     * @param  array<int, int>  $excludeIds
     */
    public function forTask(NotificationEvent $event, Task $task, array $replace = [], array $mentionedIds = [], array $excludeIds = []): void
    {
        $this->safely(function () use ($event, $task, $replace, $mentionedIds, $excludeIds): void {
            $project = Project::withoutGlobalScopes()->find($task->id_project);

            if ($project === null) {
                return;
            }

            $recipients = $project->notificationRecipients()[$event->value] ?? [];
            $ids = array_diff($this->recipientIds($recipients, $project, $task, $mentionedIds), $excludeIds);
            $users = $this->visibleUsers($ids)->filter(
                fn (User $user): bool => Task::query()->visibleTo($user)->whereKey($task->id)->exists(),
            );

            $this->send($users, new ArenaNotification(
                $event,
                $this->message($event, ['task' => $task->name, ...$replace]),
                route('projects.tasks.index', ['project' => $project->id, 'task' => $task->id]),
                $project->id,
                $task->id,
                $project->name,
            ));
        });
    }

    /**
     * Qué hace (simple):
     * - Avisa de algo del proyecto que no es de una tarea (ej. sprint cerrado/abierto).
     *
     * Paso a paso:
     * - Solo aplica el destinatario "teams del proyecto" (los demás son de una tarea).
     * - Quita a quien hizo la acción y a quien no ve el proyecto.
     *
     * Parámetros:
     * - $event: tipo de aviso.
     * - $project: proyecto.
     * - $replace: datos del texto (ej. "sprint").
     *
     * Retorna:
     * - void.
     *
     * Quién llama a este método y para qué:
     * - CloseSprint (manual y cron).
     *
     * A quién llama este método y para qué:
     * - Project::notificationRecipients(), Project::members(), visibleUsers(), send().
     *
     * @param  array<string, string>  $replace
     */
    public function forProject(NotificationEvent $event, Project $project, array $replace = []): void
    {
        $this->safely(function () use ($event, $project, $replace): void {
            $recipients = $project->notificationRecipients()[$event->value] ?? [];

            if (! in_array(NotificationRecipient::ProjectTeams, $recipients, true)) {
                return;
            }

            $ids = $project->members()->pluck('users.id')->map(fn (mixed $id): int => (int) $id)->all();
            $users = $this->visibleUsers($ids)->filter(fn (User $user): bool => $project->isVisibleTo($user));

            $this->send($users, new ArenaNotification(
                $event,
                $this->message($event, $replace),
                route('projects.tasks.index', ['project' => $project->id]),
                $project->id,
                null,
                $project->name,
            ));
        });
    }

    /**
     * Qué hace (simple):
     * - Manda un aviso general (del sistema) a personas concretas, sin reglas de proyecto.
     *
     * Paso a paso:
     * - Quita a quien hizo la acción y a usuarios de empresas desactivadas.
     *
     * Parámetros:
     * - $event: tipo de aviso general (ej. AddedToTeam).
     * - $userIds: a quién.
     * - $replace: datos del texto.
     * - $url: a dónde lleva el clic.
     *
     * Retorna:
     * - void.
     *
     * Quién llama a este método y para qué:
     * - TeamController (te agregaron a un team).
     *
     * A quién llama este método y para qué:
     * - visibleUsers(), send().
     *
     * @param  array<int, int>  $userIds
     * @param  array<string, string>  $replace
     */
    public function toUsers(NotificationEvent $event, array $userIds, array $replace, ?string $url): void
    {
        $this->safely(fn () => $this->send(
            $this->visibleUsers($userIds),
            new ArenaNotification($event, $this->message($event, $replace), $url),
        ));
    }

    /**
     * Qué hace (simple):
     * - Convierte los tipos de destinatario en ids de personas.
     *
     * Paso a paso:
     * - Lee los vínculos de la tarea (responsable, creador, vinculados).
     * - Agrega mencionados y/o miembros de los teams del proyecto si la regla los pide.
     *
     * Parámetros:
     * - $recipients: tipos de destinatario de la regla.
     * - $project / $task: de dónde salen las personas.
     * - $mentionedIds: mencionados en el comentario.
     *
     * Retorna:
     * - array<int, int>: ids sin repetir.
     *
     * Quién llama a este método y para qué:
     * - forTask().
     *
     * A quién llama este método y para qué:
     * - Task::users() (pivote is_responsible/is_creator), Project::members().
     *
     * @param  list<NotificationRecipient>  $recipients
     * @param  array<int, int>  $mentionedIds
     * @return array<int, int>
     */
    private function recipientIds(array $recipients, Project $project, Task $task, array $mentionedIds): array
    {
        if ($recipients === []) {
            return [];
        }

        $ids = [];
        $linked = $task->users()->get(['users.id']);

        foreach ($linked as $user) {
            $isResponsible = (bool) data_get($user, 'pivot.is_responsible');
            $isCreator = (bool) data_get($user, 'pivot.is_creator');

            if (($isResponsible && in_array(NotificationRecipient::Responsible, $recipients, true))
                || ($isCreator && in_array(NotificationRecipient::Creator, $recipients, true))
                || (! $isResponsible && ! $isCreator && in_array(NotificationRecipient::Watchers, $recipients, true))) {
                $ids[] = $user->id;
            }
        }

        if (in_array(NotificationRecipient::Mentioned, $recipients, true)) {
            $ids = [...$ids, ...$mentionedIds];
        }

        if (in_array(NotificationRecipient::ProjectTeams, $recipients, true)) {
            $ids = [...$ids, ...$project->members()->pluck('users.id')->map(fn (mixed $id): int => (int) $id)->all()];
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /**
     * Qué hace (simple):
     * - Carga las personas a avisar, sin quien hizo la acción y solo de empresas activas.
     *
     * Paso a paso:
     * - Quita el id del usuario logueado (Auth), si hay.
     * - Solo usuarios no borrados cuya empresa esté activa (o sin empresa: plataforma).
     *
     * Parámetros:
     * - $ids: candidatos.
     *
     * Retorna:
     * - Collection<User>.
     *
     * Quién llama a este método y para qué:
     * - forTask(), forProject(), toUsers().
     *
     * A quién llama este método y para qué:
     * - Consulta a User sin filtros de empresa del actor.
     *
     * @param  array<int, int>  $ids
     * @return Collection<int, User>
     */
    private function visibleUsers(array $ids): Collection
    {
        $actorId = Auth::id();
        $ids = array_values(array_filter($ids, fn (int $id): bool => $id !== $actorId));

        if ($ids === []) {
            return new Collection;
        }

        return User::withoutGlobalScopes()
            ->whereKey($ids)
            ->whereNull('deleted_at')
            ->where(fn (Builder $query) => $query->whereNull('id_company')
                ->orWhereHas('company', fn (Builder $company) => $company->where('is_active', true)))
            ->get();
    }

    /**
     * Texto del aviso en español con el nombre de quien hizo la acción.
     *
     * @param  array<string, string>  $replace
     */
    private function message(NotificationEvent $event, array $replace): string
    {
        $actor = Auth::user();

        return (string) __("notifications.messages.{$event->value}", [
            'actor' => $actor instanceof User ? $actor->full_name : (string) __('notifications.someone'),
            ...$replace,
        ]);
    }

    /**
     * @param  Collection<int, User>  $users
     */
    private function send(Collection $users, ArenaNotification $notification): void
    {
        if ($users->isNotEmpty()) {
            Notification::send($users, $notification);
        }
    }

    /**
     * Corre el aviso sin dejar que un error rompa la acción principal (se reporta).
     */
    private function safely(callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
