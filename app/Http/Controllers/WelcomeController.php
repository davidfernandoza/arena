<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

/**
 * Modal de bienvenida (una sola vez por persona).
 */
class WelcomeController extends Controller
{
    /**
     * Qué hace (simple):
     * - Marca que la persona ya vio el modal de bienvenida, para no volver a mostrarlo.
     *
     * Paso a paso:
     * - Si todavía no lo había visto, guarda welcomed_at = ahora (sin tocar updated_at
     *   de otras cosas ni registrar auditoría de más: es un solo campo propio).
     * - Vuelve a la página donde estaba.
     *
     * Parámetros:
     * - $actor: usuario logueado.
     *
     * Retorna:
     * - RedirectResponse: back (sin aviso).
     *
     * Quién llama a este método y para qué:
     * - Ruta POST /welcome (WelcomeDialog.vue al cerrarse).
     *
     * A quién llama este método y para qué:
     * - Model::forceFill()->save().
     */
    public function store(#[CurrentUser] User $actor): RedirectResponse
    {
        if ($actor->welcomed_at === null) {
            $actor->forceFill(['welcomed_at' => now()])->save();
        }

        return back();
    }
}
