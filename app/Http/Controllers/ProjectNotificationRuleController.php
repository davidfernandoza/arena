<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectNotificationRulesRequest;
use App\Models\Project;
use App\Models\ProjectNotificationRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Reglas de avisos de un proyecto (bloque A): a quién se avisa por cada tipo de acción.
 */
class ProjectNotificationRuleController extends Controller
{
    /**
     * Qué hace (simple):
     * - Guarda la matriz de avisos del proyecto tal como quedó marcada.
     *
     * Paso a paso:
     * - En una transacción revisa cada regla del proyecto (incluye las desmarcadas antes):
     *   - Marcada y existente: si estaba borrada, la restaura.
     *   - Marcada y nueva: la crea.
     *   - Desmarcada y activa: la borra (soft delete, queda en la auditoría).
     * - Desde aquí el proyecto deja de usar los valores por defecto.
     *
     * Parámetros:
     * - $request: matriz validada.
     * - $project: proyecto de la ruta.
     *
     * Retorna:
     * - RedirectResponse con mensaje.
     *
     * Quién llama a este método y para qué:
     * - Ruta PUT /projects/{project}/notification-rules (configuración del proyecto).
     *
     * A quién llama este método y para qué:
     * - ProjectNotificationRulesRequest::pairs(), ProjectNotificationRule.
     */
    public function update(ProjectNotificationRulesRequest $request, Project $project): RedirectResponse
    {
        DB::transaction(function () use ($request, $project): void {
            $wanted = [];

            foreach ($request->pairs() as [$event, $recipient]) {
                $wanted["{$event->value}|{$recipient->value}"] = [$event, $recipient];
            }

            $existing = $project->notificationRules()->withTrashed()->get();

            foreach ($existing as $rule) {
                $key = "{$rule->event->value}|{$rule->recipient->value}";

                if (array_key_exists($key, $wanted)) {
                    if ($rule->trashed()) {
                        $rule->restore();
                    }

                    unset($wanted[$key]);
                } elseif (! $rule->trashed()) {
                    $rule->delete();
                }
            }

            foreach ($wanted as [$event, $recipient]) {
                ProjectNotificationRule::create(['id_project' => $project->id, 'event' => $event, 'recipient' => $recipient]);
            }

            // Si se desmarcó todo y no había nada, igual queda constancia de que el
            // proyecto eligió "no avisar" (una regla borrada).
            if (! $project->hasCustomNotificationRules()) {
                ProjectNotificationRule::create([
                    'id_project' => $project->id,
                    'event' => 'task_created',
                    'recipient' => 'responsible',
                ])->delete();
            }
        });

        return $this->backWithSuccess('Avisos del proyecto guardados.');
    }
}
