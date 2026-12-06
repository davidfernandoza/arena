<?php

namespace App\Http\Controllers;

use App\Http\Requests\PreferenceRequest;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

/**
 * Preferencias de pantalla de cada persona (users.preferences, bloque 0.3).
 */
class PreferenceController extends Controller
{
    /**
     * Qué hace (simple):
     * - Guarda una preferencia (ej. columnas de la lista de tareas) de quien tiene sesión.
     *
     * Paso a paso:
     * - PreferenceRequest valida la clave y su valor.
     * - Mezcla la clave en users.preferences sin borrar las otras y guarda.
     *
     * Parámetros:
     * - $request: key y value.
     * - $actor: usuario con sesión (solo cambia lo suyo).
     *
     * Retorna:
     * - RedirectResponse: vuelve a la misma pantalla sin aviso.
     *
     * Quién llama a este método y para qué:
     * - Ruta PATCH /preferences (menú de columnas y acordeón de estados).
     *
     * A quién llama este método y para qué:
     * - Model::save().
     */
    public function update(PreferenceRequest $request, #[CurrentUser] User $actor): RedirectResponse
    {
        $preferences = $actor->preferences ?? [];
        $preferences[$request->string('key')->toString()] = array_values((array) $request->validated('value'));

        $actor->preferences = $preferences;
        $actor->save();

        return back();
    }
}
