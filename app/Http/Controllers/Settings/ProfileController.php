<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Files\ReplaceImage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Qué hace (simple):
     * - Guarda nombre, documento (tipo + número), correo y foto de perfil de la persona.
     *
     * Paso a paso:
     * - Llena nombre, documento y correo (si cambia el correo, hay que verificarlo otra vez).
     * - Guarda el usuario.
     * - Si cambió el correo, envía el código de verificación al correo nuevo.
     * - ReplaceImage pone la foto nueva o la quita si se marcó "Quitar".
     *
     * Parámetros:
     * - $request: full_name, document_type, document_number, email, avatar (imagen
     *   opcional), remove_avatar.
     * - $replaceImage: acción que guarda la foto.
     *
     * Retorna:
     * - RedirectResponse: vuelve a Perfil con aviso.
     *
     * Quién llama a este método y para qué:
     * - Ruta PATCH /settings/profile.
     *
     * A quién llama este método y para qué:
     * - ReplaceImage::handle().
     * - User::sendEmailVerificationNotification(): código al correo nuevo.
     */
    public function update(ProfileUpdateRequest $request, ReplaceImage $replaceImage): RedirectResponse
    {
        $request->user()->fill($request->safe()->except(['avatar', 'remove_avatar']));

        $emailChanged = $request->user()->isDirty('email');

        if ($emailChanged) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        // Correo nuevo: se envía de una vez el código para verificarlo.
        if ($emailChanged) {
            $request->user()->sendEmailVerificationNotification();
        }

        $replaceImage->handle($request->user(), 'id_avatar_file', $request->file('avatar'), $request->boolean('remove_avatar'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
