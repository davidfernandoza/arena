<?php

namespace App\Http\Controllers;

use App\Enums\NotificationEvent;
use App\Http\Requests\NotificationFilterRequest;
use App\Http\Resources\NotificationResource;
use App\Models\Project;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Config;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Campanita y módulo "Notificaciones" (bloque A). Cada persona solo ve y toca sus
 * propios avisos (siempre se buscan dentro de $actor->notifications()).
 */
class NotificationController extends Controller
{
    /**
     * Qué hace (simple):
     * - Lista todos los avisos de la persona, con filtros (no leídas, tipo, proyecto).
     *
     * Paso a paso:
     * - Toma $actor->notifications() (más nuevos primero).
     * - Aplica filtros: read_at nulo, type = evento, data->project_id.
     * - Pagina y envía opciones de filtros.
     *
     * Parámetros:
     * - $request: filtros validados.
     * - $actor: usuario logueado.
     *
     * Retorna:
     * - Response: página notifications/Index.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /notifications (menú y "Ver todas" de la campanita).
     *
     * A quién llama este método y para qué:
     * - NotificationResource, NotificationEvent::options(), Project::visibleTo().
     */
    public function index(NotificationFilterRequest $request, #[CurrentUser] User $actor): Response
    {
        $notifications = $actor->notifications()
            ->when($request->boolean('unread'), fn (Builder $query) => $query->whereNull('read_at'))
            ->when($request->filled('type'), fn (Builder $query) => $query->where('type', $request->string('type')->toString()))
            ->when($request->filled('project'), fn (Builder $query) => $query->where('data->project_id', $request->integer('project')))
            ->paginate(Config::integer('arena.per_page'))
            ->withQueryString();

        return Inertia::render('notifications/Index', [
            'notifications' => NotificationResource::collection($notifications),
            'filters' => $request->validated(),
            'typeOptions' => NotificationEvent::options(),
            'projectOptions' => fn () => Project::query()->visibleTo($actor)->orderBy('name')->get(['id', 'name'])
                ->map(fn (Project $project): array => ['value' => $project->id, 'label' => $project->name])->all(),
        ]);
    }

    /**
     * Qué hace (simple):
     * - Devuelve los últimos avisos para la campanita (JSON) y cuántos faltan por leer.
     *
     * Paso a paso:
     * - Últimos config('arena.notifications.recent') avisos de la persona.
     *
     * Parámetros:
     * - $actor: usuario logueado.
     *
     * Retorna:
     * - JsonResponse: { data: [...], unread: n }.
     *
     * Quién llama a este método y para qué:
     * - NotificationBell.vue al abrir la campanita.
     *
     * A quién llama este método y para qué:
     * - NotificationResource.
     */
    public function recent(#[CurrentUser] User $actor): JsonResponse
    {
        return response()->json([
            'data' => NotificationResource::collection($actor->notifications()->limit(Config::integer('arena.notifications.recent'))->get()),
            'unread' => $actor->unreadNotifications()->count(),
        ]);
    }

    /**
     * Qué hace (simple):
     * - Abre un aviso: lo marca como leído y lleva a su tarea (o a donde apunte).
     *
     * Paso a paso:
     * - Busca el aviso SOLO entre los de la persona (si no es suyo, 404).
     * - Lo marca como leído.
     * - Redirige a su URL guardada solo si es de esta misma app; si no, a la lista.
     *
     * Parámetros:
     * - $id: uuid del aviso.
     * - $actor: usuario logueado.
     *
     * Retorna:
     * - RedirectResponse.
     *
     * Quién llama a este método y para qué:
     * - Clic en un aviso (campanita, módulo y botón del correo no: ese va directo).
     *
     * A quién llama este método y para qué:
     * - find(), DatabaseNotification::markAsRead().
     */
    public function open(string $id, #[CurrentUser] User $actor): RedirectResponse
    {
        $notification = $this->find($actor, $id);
        $notification->markAsRead();

        $url = (string) data_get($notification->data, 'url', '');
        $sameApp = $url !== '' && str_starts_with($url, rtrim((string) config('app.url'), '/').'/');

        return redirect()->to($sameApp ? $url : route('notifications.index'));
    }

    /**
     * Marca un aviso como leído o no leído (campo "read" true/false).
     */
    public function toggle(Request $request, string $id, #[CurrentUser] User $actor): RedirectResponse
    {
        $notification = $this->find($actor, $id);
        $request->boolean('read') ? $notification->markAsRead() : $notification->markAsUnread();

        return back();
    }

    /**
     * Marca todos los avisos de la persona como leídos.
     */
    public function readAll(#[CurrentUser] User $actor): RedirectResponse
    {
        $actor->unreadNotifications()->update(['read_at' => now()]);

        return $this->backWithSuccess('Todas las notificaciones quedaron leídas.');
    }

    /**
     * Busca un aviso de la persona por su uuid; 404 si no es suyo o no existe.
     */
    private function find(User $actor, string $id): DatabaseNotification
    {
        return $actor->notifications()->whereKey($id)->firstOrFail();
    }
}
