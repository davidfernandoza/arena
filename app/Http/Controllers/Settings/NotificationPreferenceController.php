<?php

namespace App\Http\Controllers\Settings;

use App\Enums\NotificationEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\NotificationPreferenceRequest;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Configuración → Notificaciones (bloque A): por cada tipo de aviso, recibirlo en la
 * app (campanita) y/o por correo. Se guarda en users.preferences.notifications.
 */
class NotificationPreferenceController extends Controller
{
    /**
     * Qué hace (simple):
     * - Muestra la tabla de tipos de aviso con dos casillas: App y Correo.
     *
     * Paso a paso:
     * - Por cada evento lee User::notificationChannels() (lo elegido o lo por defecto).
     *
     * Parámetros:
     * - $actor: usuario logueado.
     *
     * Retorna:
     * - Response: página settings/Notifications.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /settings/notifications.
     *
     * A quién llama este método y para qué:
     * - User::notificationChannels().
     */
    public function edit(#[CurrentUser] User $actor): Response
    {
        return Inertia::render('settings/Notifications', [
            'events' => array_map(fn (NotificationEvent $event): array => [
                'value' => $event->value,
                'label' => $event->label(),
                ...$actor->notificationChannels($event),
            ], NotificationEvent::cases()),
        ]);
    }

    /**
     * Qué hace (simple):
     * - Guarda lo que eligió la persona para todos los tipos de aviso.
     *
     * Paso a paso:
     * - Para cada evento guarda {app, mail} (casilla sin marcar = false).
     * - Reemplaza solo la clave "notifications" de preferences (no toca columnas, etc.).
     *
     * Parámetros:
     * - $request: casillas validadas.
     * - $actor: usuario logueado.
     *
     * Retorna:
     * - RedirectResponse con mensaje.
     *
     * Quién llama a este método y para qué:
     * - Ruta PATCH /settings/notifications.
     *
     * A quién llama este método y para qué:
     * - User::save().
     */
    public function update(NotificationPreferenceRequest $request, #[CurrentUser] User $actor): RedirectResponse
    {
        $chosen = [];

        foreach (NotificationEvent::cases() as $event) {
            $chosen[$event->value] = [
                'app' => $request->boolean("channels.{$event->value}.app"),
                'mail' => $request->boolean("channels.{$event->value}.mail"),
            ];
        }

        $preferences = $actor->preferences ?? [];
        $preferences['notifications'] = $chosen;
        $actor->preferences = $preferences;
        $actor->save();

        return $this->backWithSuccess('Preferencias de notificaciones guardadas.');
    }
}
