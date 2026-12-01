<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

abstract class Controller
{
    /**
     * Qué hace (simple):
     * - Muestra un aviso (toast) de éxito y vuelve a la página anterior.
     *
     * Paso a paso:
     * - Guarda el mensaje como "flash" de Inertia (lo muestra flashToast.ts en Vue).
     * - Redirige atrás para que la lista se recargue con los datos nuevos.
     *
     * Parámetros:
     * - $message: texto en español que verá el usuario.
     *
     * Retorna:
     * - RedirectResponse: redirección a la página anterior.
     *
     * Quién llama a este método y para qué:
     * - store/update/destroy de todos los CRUDs: confirmar que se guardó.
     *
     * A quién llama este método y para qué:
     * - Inertia::flash(): envía el aviso a la siguiente página.
     * - back(): vuelve a la pantalla de origen.
     */
    protected function backWithSuccess(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }

    /**
     * Qué hace (simple):
     * - Muestra un aviso de éxito y lleva a otra página (ej. al proyecto recién creado).
     *
     * Paso a paso:
     * - Guarda el aviso como flash de Inertia.
     * - Redirige a la URL indicada.
     *
     * Parámetros:
     * - $url: a dónde ir.
     * - $message: texto en español que verá el usuario.
     *
     * Retorna:
     * - RedirectResponse.
     *
     * Quién llama a este método y para qué:
     * - ProjectController::store()/destroy(): ir al proyecto creado o volver al listado.
     *
     * A quién llama este método y para qué:
     * - Inertia::flash() y redirect().
     */
    protected function redirectWithSuccess(string $url, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return redirect($url);
    }
}
