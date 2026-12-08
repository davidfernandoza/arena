<?php

namespace App\Http\Controllers;

use App\Actions\Invitations\AcceptInvitation;
use App\Concerns\DocumentValidationRules;
use App\Concerns\PasswordValidationRules;
use App\Models\Invitation;
use App\Support\FileRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Página pública para terminar el registro desde una invitación. El correo trae un botón
 * con un enlace firmado (link()): lleva el id de la invitación y una versión de su código
 * secreto (el código nunca se muestra ni va en la URL). link() deja la invitación validada
 * en la sesión y store() crea la cuenta. Si el equipo ya tiene una sesión abierta, se
 * cierra primero (closeSession()). Rutas con throttle.
 */
class InvitationAcceptController extends Controller
{
    use DocumentValidationRules, PasswordValidationRules;

    private const SESSION_KEY = 'invitation.accept_id';

    /**
     * Qué hace (simple):
     * - Muestra el formulario para terminar el registro si hay una invitación validada (por
     *   el botón del correo); si no, explica que hay que usar el botón o pedir reenvío.
     *
     * Paso a paso:
     * - Si en este equipo hay otra sesión abierta, la cierra y recarga la página
     *   (logoutCurrentSession()).
     * - Busca la invitación guardada en la sesión y revisa que siga vigente.
     * - Si sirve: envía nombre, correo y empresa (solo lectura) para el formulario.
     * - Si no: envía invitation = null y la página muestra el aviso.
     *
     * Parámetros:
     * - $request: sesión.
     *
     * Retorna:
     * - Response: página auth/AcceptInvitation.
     * - RedirectResponse: a esta misma página, después de cerrar la sesión que estaba abierta.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /invitations/accept (después de link(), o si se abre la página directo).
     *
     * A quién llama este método y para qué:
     * - Invitation::findUsableById(): revisa que la invitación siga vigente.
     */
    public function show(Request $request): Response|RedirectResponse
    {
        // Equipo con otra sesión abierta: se cierra para que el invitado abra la suya.
        if (Auth::check()) {
            return $this->logoutCurrentSession($request);
        }

        $id = $request->session()->get(self::SESSION_KEY);
        $invitation = is_int($id) ? Invitation::findUsableById($id) : null;

        return Inertia::render('auth/AcceptInvitation', [
            'invitation' => $invitation ? [
                'full_name' => $invitation->full_name,
                'email' => $invitation->email,
                'company' => $invitation->company->name,
            ] : null,
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    /**
     * Qué hace (simple):
     * - Crea la cuenta del invitado con su nombre (puede corregirlo), documento y contraseña
     *   e inicia su sesión.
     *   Toca seguridad: crea cuentas a partir de una invitación.
     *
     * Paso a paso:
     * - Si en la sesión no hay invitación validada, vuelve a la página (muestra el aviso).
     * - Valida nombre, documento (tipo + número sin repetir) y contraseña (mismas reglas que el
     *   registro, con confirmación y distinta al documento).
     * - AcceptInvitation crea la cuenta (correo ya verificado), rol y teams.
     * - Limpia la sesión, inicia sesión y la regenera.
     * - Redirige al dashboard (los invitados nunca van al asistente).
     *
     * Parámetros:
     * - $request: full_name, document_type, document_number, password, password_confirmation y
     *   avatar (foto opcional).
     * - $acceptInvitation: acción que crea la cuenta.
     *
     * Retorna:
     * - RedirectResponse: al dashboard con aviso, o a la página de aceptar.
     *
     * Quién llama a este método y para qué:
     * - Ruta POST /invitations/accept.
     *
     * A quién llama este método y para qué:
     * - AcceptInvitation::handle(): crea la cuenta.
     * - Auth::login(): inicia la sesión.
     */
    public function store(Request $request, AcceptInvitation $acceptInvitation): RedirectResponse
    {
        $id = $request->session()->get(self::SESSION_KEY);

        // Sin invitación validada, o con otra sesión abierta (se cierra en la página).
        if (! is_int($id) || Auth::check()) {
            return to_route('invitations.accept');
        }

        $account = $request->validate(
            [
                'full_name' => ['required', 'string', 'max:255'],
                ...$this->documentRules($request->input('document_type')),
                'password' => $this->passwordRules($request->input('document_number')),
                ...FileRules::image('avatar'),
            ],
            [],
            ['full_name' => 'nombre completo', 'password' => 'contraseña', 'avatar' => 'foto de perfil', ...$this->documentAttributes()],
        );

        $user = $acceptInvitation->handle(
            $id,
            Arr::only($account, ['full_name', 'password', 'document_type', 'document_number']),
            $request->file('avatar'),
        );

        $request->session()->forget(self::SESSION_KEY);
        Auth::login($user);
        $request->session()->regenerate();

        return $this->redirectWithSuccess(route('dashboard'), '¡Bienvenido a '.config('app.name').'!');
    }

    /**
     * Qué hace (simple):
     * - Cierra la sesión que estaba abierta en este equipo (de otra persona o de la misma)
     *   para que el invitado pueda abrir la suya. Toca seguridad: termina una sesión.
     *
     * Paso a paso:
     * - Guarda el nombre de quien tenía la sesión (para el aviso).
     * - Cierra la sesión, invalida los datos de sesión y genera un token CSRF nuevo.
     * - Vuelve a la página de aceptar invitación con un aviso.
     *
     * Parámetros:
     * - $request: petición con la sesión abierta.
     *
     * Retorna:
     * - RedirectResponse: a invitations.accept (ya sin sesión) con aviso.
     *
     * Quién llama a este método y para qué:
     * - show(): al abrir el enlace de la invitación con una sesión abierta.
     *
     * A quién llama este método y para qué:
     * - closeSession(): cierra la sesión y arma el aviso.
     * - redirectWithSuccess(): vuelve a la página con el aviso.
     */
    private function logoutCurrentSession(Request $request): RedirectResponse
    {
        return $this->redirectWithSuccess(route('invitations.accept'), $this->closeSession($request));
    }

    /**
     * Qué hace (simple):
     * - Botón del correo: abre directo el formulario para terminar el registro.
     *   Toca seguridad: el enlace abre la creación de cuenta.
     *
     * Paso a paso:
     * - La ruta exige firma válida y sin vencer (middleware "signed"; vence con la invitación).
     * - Si hay otra sesión abierta en el equipo, la cierra.
     * - Busca la invitación vigente y compara la versión del enlace (si se reenvió la
     *   invitación, el enlace viejo deja de servir).
     * - Si no sirve: vuelve a la página de aceptar con un aviso que explica qué hacer.
     * - Si sirve: regenera la sesión, guarda el id y lleva al formulario.
     *
     * Parámetros:
     * - $request: query "v" (versión del código) y la sesión.
     * - $id: id de la invitación (va en la URL firmada).
     *
     * Retorna:
     * - RedirectResponse: a invitations.accept (formulario si el enlace sirve, aviso si no).
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /invitations/accept/{id} (botón "Terminar mi registro" del correo).
     *
     * A quién llama este método y para qué:
     * - closeSession(): cierra la sesión abierta.
     * - Invitation::findUsableById() y linkVersion(): vigencia y versión del enlace.
     */
    public function link(Request $request, int $id): RedirectResponse
    {
        $closed = Auth::check() ? $this->closeSession($request) : null;

        $invitation = Invitation::findUsableById($id);

        if ($invitation === null || ! hash_equals($invitation->linkVersion(), (string) $request->query('v'))) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Este enlace ya no sirve. Usa el botón del correo de invitación más reciente o pide que te la reenvíen.']);

            return to_route('invitations.accept');
        }

        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, $invitation->id);

        if ($closed !== null) {
            Inertia::flash('toast', ['type' => 'success', 'message' => $closed]);
        }

        return to_route('invitations.accept');
    }

    /**
     * Qué hace (simple):
     * - Cierra la sesión abierta en el equipo y arma el aviso para el invitado.
     *   Toca seguridad: termina una sesión.
     *
     * Paso a paso:
     * - Guarda el nombre de quien tenía la sesión.
     * - Cierra la sesión, invalida los datos de sesión y genera un token CSRF nuevo.
     *
     * Parámetros:
     * - $request: petición con la sesión abierta.
     *
     * Retorna:
     * - string: aviso "Se cerró la sesión de ...".
     *
     * Quién llama a este método y para qué:
     * - logoutCurrentSession() (página de aceptar) y link() (botón del correo).
     *
     * A quién llama este método y para qué:
     * - Auth::guard('web')->logout(), Session::invalidate()/regenerateToken().
     */
    private function closeSession(Request $request): string
    {
        $name = Auth::user()?->full_name;

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $name
            ? "Se cerró la sesión de {$name} para que puedas aceptar tu invitación."
            : 'Se cerró la sesión abierta para que puedas aceptar tu invitación.';
    }
}
