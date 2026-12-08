<?php

namespace App\Http\Controllers;

use App\Actions\Files\ReplaceImage;
use App\Http\Requests\OnboardingCompanyRequest;
use App\Http\Requests\OnboardingProfileRequest;
use App\Http\Resources\InvitationResource;
use App\Models\Company;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use App\Rules\SameCompany;
use App\Support\SelectOptions;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Asistente de la empresa nueva (solo para quien la registró, hasta que lo termine).
 * Pasos en config('arena.onboarding_steps'): profile (tus datos: nombre, documento y
 * foto), company (nombre y logo), teams, users (invitar) y projects.
 * "profile" y "company" no se saltan. Teams, users y projects piden al menos un registro
 * (requirements()) para avanzar y para terminar. Guardan con las rutas
 * normales (teams.store, invitations.store, projects.store); aquí solo se muestra el
 * paso, se avanza y se termina.
 */
class OnboardingController extends Controller
{
    /**
     * Qué hace (simple):
     * - Muestra el paso del asistente con lo que ya se creó (teams, invitaciones, proyectos).
     *
     * Paso a paso:
     * - Revisa que la persona deba hacer el asistente (si no, la manda al dashboard).
     * - Elige el paso: el pedido por ?step (solo hasta el paso alcanzado) o el actual.
     * - Envía la empresa, la lista de pasos y los datos de la empresa para cada paso.
     *
     * Parámetros:
     * - $request: "step" opcional (número de paso para volver atrás).
     * - $actor: dueño de la empresa.
     *
     * Retorna:
     * - Response|RedirectResponse: página onboarding/Index o redirección al dashboard.
     *
     * Quién llama a este método y para qué:
     * - Ruta GET /onboarding (y EnsureOnboardingIsComplete al redirigir).
     *
     * A quién llama este método y para qué:
     * - company(): empresa del asistente.
     * - SelectOptions::roles(): roles de compañía para invitar.
     */
    public function show(Request $request, #[CurrentUser] User $actor): Response|RedirectResponse
    {
        $company = $this->company($actor);

        if ($company === null) {
            return redirect()->route('dashboard');
        }

        $steps = array_values(Config::array('arena.onboarding_steps'));
        $step = min(max($request->integer('step', $company->onboarding_step), 1), $company->onboarding_step, count($steps));

        // Miembros y líder van al editar un team en el asistente (teams.update los vuelve a sincronizar).
        $teams = Team::query()->where('id_company', $company->id)->with(Team::MEMBER_RELATIONS)->withCount('users')->orderBy('name')->get(['id', 'name', 'id_avatar_file', 'is_default']);

        return Inertia::render('onboarding/Index', [
            'company' => ['id' => $company->id, 'name' => $company->name, 'logo' => $company->logoUrl(), 'reached_step' => $company->onboarding_step],
            // Paso "Tus datos": el nombre solo se precarga si ya se guardó (al registrarse es temporal).
            'profile' => [
                'full_name' => $actor->document_number === null ? null : $actor->full_name,
                'document_type' => $actor->document_type?->value,
                'document_number' => $actor->document_number,
                'avatar' => $actor->avatarUrl(),
            ],
            'steps' => array_map(fn ($name): array => ['key' => (string) $name, 'label' => __('onboarding.steps.'.$name)], $steps),
            'step' => $step,
            'teams' => $teams->map(fn (Team $team): array => [
                ...$team->toAvatarRef(),
                'users_count' => (int) $team->getAttribute('users_count'),
                // Team por defecto ("Administrativo"): sin botón de quitar.
                'is_default' => $team->is_default,
                'users' => $team->users->pluck('id')->map(fn (mixed $id): int => (int) $id)->values(),
                'id_leader' => $team->users->first(fn (User $user): bool => (bool) $user->getRelationValue('pivot')?->getAttribute('is_leader'))?->id,
            ]),
            // Paso Usuarios: quien registra la empresa aparece primero en la lista (no se puede quitar).
            'me' => [
                'id' => $actor->id,
                'full_name' => $actor->full_name,
                'email' => $actor->email,
                'avatar' => $actor->avatarUrl(),
                'role' => $actor->roles()->value('name'),
                'teams' => $teams->filter(fn (Team $team): bool => $team->users->contains('id', $actor->id))
                    ->map(fn (Team $team): array => ['id' => $team->id, 'name' => $team->name, 'avatar' => $team->avatarUrl()])->values(),
            ],
            'invitations' => InvitationResource::collection(
                Invitation::query()->where('id_company', $company->id)->pending()->with(['role:id,name', 'teams:id,name,id_avatar_file'])->latest('id')->get(),
            ),
            'projects' => Project::query()->where('id_company', $company->id)->with('teams:id')->latest('id')->get(['id', 'name', 'id_avatar_file'])
                ->map(fn (Project $project): array => [...$project->toAvatarRef(), 'teams' => $project->teams->pluck('id')->map(fn (mixed $id): int => (int) $id)->values()]),
            'roleOptions' => SelectOptions::roles($actor),
            'teamOptions' => $teams->map(fn (Team $team): array => [
                'value' => $team->id, 'label' => $team->name, 'avatar' => $team->avatarUrl(),
                // Miembros e invitados sin aceptar (en el paso Usuarios se invita a teams).
                'members' => $team->memberNames($actor->id),
            ])->values(),
            // Pasos con mínimo de un registro: false = todavía falta (no deja avanzar ni terminar).
            'requirements' => $this->requirements($company, $actor),
        ]);
    }

    /**
     * Qué hace (simple):
     * - Paso "profile": guarda nombre, documento y foto de perfil de quien registró la
     *   empresa (el registro solo pidió correo y contraseña) y pasa al paso "company".
     *
     * Paso a paso:
     * - OnboardingProfileRequest valida nombre, documento (sin repetir) y foto.
     * - En una transacción: guarda los datos, la foto (opcional) y avanza el paso.
     *
     * Parámetros:
     * - $request: full_name, document_type, document_number, avatar, remove_avatar.
     * - $replaceImage: acción que guarda la foto.
     * - $actor: dueño de la empresa.
     *
     * Retorna:
     * - RedirectResponse: al paso "company".
     *
     * Quién llama a este método y para qué:
     * - Ruta PUT /onboarding/profile.
     *
     * A quién llama este método y para qué:
     * - Company::onboardingStepNumber(): número del paso siguiente.
     * - ReplaceImage::handle(): foto de perfil. advance(): sube el paso alcanzado.
     */
    public function updateProfile(OnboardingProfileRequest $request, ReplaceImage $replaceImage, #[CurrentUser] User $actor): RedirectResponse
    {
        $company = $this->company($actor);
        abort_if($company === null, 403);

        $next = Company::onboardingStepNumber('company');

        DB::transaction(function () use ($request, $replaceImage, $actor, $company, $next): void {
            $actor->fill($request->safe()->only(['full_name', 'document_type', 'document_number']))->save();
            $replaceImage->handle($actor, 'id_avatar_file', $request->file('avatar'), $request->boolean('remove_avatar'));
            $this->advance($company, $next);
        });

        return redirect()->route('onboarding.show', ['step' => $next]);
    }

    /**
     * Qué hace (simple):
     * - Paso "company": cambia el nombre temporal de la empresa, guarda el logo (opcional)
     *   y pasa al paso siguiente.
     *
     * Paso a paso:
     * - OnboardingCompanyRequest valida que sea el dueño y que el nombre no exista.
     * - Guarda el nombre y avanza el paso alcanzado al siguiente de "company".
     * - ReplaceImage guarda o quita el logo.
     *
     * Parámetros:
     * - $request: name, logo, remove_logo.
     * - $replaceImage: acción que guarda el logo.
     * - $actor: dueño de la empresa.
     *
     * Retorna:
     * - RedirectResponse: al paso siguiente.
     *
     * Quién llama a este método y para qué:
     * - Ruta PUT /onboarding/company.
     *
     * A quién llama este método y para qué:
     * - advance(): sube el paso alcanzado.
     * - ReplaceImage::handle(): logo.
     */
    public function updateCompany(OnboardingCompanyRequest $request, ReplaceImage $replaceImage, #[CurrentUser] User $actor): RedirectResponse
    {
        $company = $this->company($actor);
        // Primero "Tus datos": no se puede llegar a la empresa sin haberlos guardado.
        abort_if($company === null || $company->onboarding_step < Company::onboardingStepNumber('company'), 403);

        $next = Company::onboardingStepNumber('company') + 1;

        DB::transaction(function () use ($request, $replaceImage, $company, $next): void {
            $company->name = $request->string('name')->toString();
            $this->advance($company, $next);
            $replaceImage->handle($company, 'id_logo_file', $request->file('logo'), $request->boolean('remove_logo'));
        });

        return redirect()->route('onboarding.show', ['step' => $next]);
    }

    /**
     * Qué hace (simple):
     * - Pasa del paso actual al siguiente. Teams y usuarios necesitan al menos un registro.
     *
     * Paso a paso:
     * - Revisa que la persona deba hacer el asistente.
     * - Si el paso actual es teams o users y está vacío, vuelve con error "step".
     * - Calcula el siguiente paso (sin pasarse del último) y lo guarda como alcanzado.
     *
     * Parámetros:
     * - $request: "step" = paso en el que está la persona.
     * - $actor: dueño de la empresa.
     *
     * Retorna:
     * - RedirectResponse: al siguiente paso, o atrás con error si falta el mínimo.
     *
     * Quién llama a este método y para qué:
     * - Ruta POST /onboarding/next (botón "Siguiente").
     *
     * A quién llama este método y para qué:
     * - advance(): sube el paso alcanzado.
     */
    public function next(Request $request, #[CurrentUser] User $actor): RedirectResponse
    {
        $company = $this->company($actor);
        // "profile" y "company" no se saltan: se avanza guardándolos.
        $firstOptional = Company::onboardingStepNumber('company') + 1;
        abort_if($company === null || $company->onboarding_step < $firstOptional, 403);

        $steps = array_values(Config::array('arena.onboarding_steps'));
        $last = count($steps);
        $current = min(max($request->integer('step', 1), $firstOptional), $company->onboarding_step);
        $next = min($current + 1, $last);

        // Teams y usuarios piden al menos un registro antes de pasar al siguiente paso.
        $key = (string) ($steps[$current - 1] ?? '');

        if (($this->requirements($company, $actor)[$key] ?? true) === false) {
            return back()->withErrors(['step' => __('onboarding.required.'.$key)]);
        }

        $this->advance($company, $next);

        return redirect()->route('onboarding.show', ['step' => $next]);
    }

    /**
     * Qué hace (simple):
     * - Termina el asistente: la empresa queda lista y la persona entra a Arena.
     *
     * Paso a paso:
     * - Revisa que la persona deba hacer el asistente y que haya llegado al último paso.
     * - Revisa que haya al menos un team, una persona y un proyecto (si no, vuelve con error "step").
     * - Guarda onboarded_at = ahora.
     *
     * Parámetros:
     * - $actor: dueño de la empresa.
     *
     * Retorna:
     * - RedirectResponse: al dashboard con aviso.
     *
     * Quién llama a este método y para qué:
     * - Ruta POST /onboarding/finish (botón "Terminar").
     *
     * A quién llama este método y para qué:
     * - Model::forceFill()->save().
     */
    public function finish(#[CurrentUser] User $actor): RedirectResponse
    {
        $company = $this->company($actor);
        abort_if($company === null || $company->onboarding_step < count(Config::array('arena.onboarding_steps')), 403);

        // Para terminar debe haber al menos un team, una persona invitada (o ya unida) y un proyecto.
        foreach ($this->requirements($company, $actor) as $key => $met) {
            if (! $met) {
                return back()->withErrors(['step' => __('onboarding.required.'.$key)]);
            }
        }

        $company->forceFill(['onboarded_at' => now()])->save();

        return $this->redirectWithSuccess(route('dashboard'), '¡Tu empresa está lista!');
    }

    /**
     * Qué hace (simple):
     * - Devuelve la empresa de la persona solo si le toca hacer el asistente.
     *
     * Paso a paso:
     * - Revisa User::needsOnboarding() y toma la empresa completa.
     *
     * Parámetros:
     * - $actor: usuario con sesión.
     *
     * Retorna:
     * - Company|null: la empresa, o null si no aplica.
     *
     * Quién llama a este método y para qué:
     * - show(), updateProfile(), updateCompany(), next(), finish().
     *
     * A quién llama este método y para qué:
     * - User::needsOnboarding() / onboardingCompany().
     */
    private function company(User $actor): ?Company
    {
        $company = $actor->onboardingCompany();

        return $company?->needsOnboardingBy($actor) ? $company : null;
    }

    /**
     * Qué hace (simple):
     * - Dice si ya hay lo mínimo en cada paso obligatorio: un team, una persona y un proyecto.
     *
     * Paso a paso:
     * - teams: algún team de la empresa.
     * - users: alguna invitación pendiente o alguna persona de la empresa que no sea el dueño.
     * - projects: algún proyecto de la empresa.
     *
     * Parámetros:
     * - $company: empresa del asistente.
     * - $actor: dueño (no cuenta como "usuario" del paso).
     *
     * Retorna:
     * - array{teams: bool, users: bool, projects: bool}: true = cumple.
     *
     * Quién llama a este método y para qué:
     * - show(): para deshabilitar Siguiente/Terminar. next() y finish(): para bloquear en el servidor.
     *
     * A quién llama este método y para qué:
     * - Consultas exists() a teams, invitations (pending), users y projects.
     */
    private function requirements(Company $company, User $actor): array
    {
        return [
            'teams' => Team::query()->where('id_company', $company->id)->exists(),
            'users' => Invitation::query()->where('id_company', $company->id)->pending()->exists()
                || User::query()->where('id_company', $company->id)->whereKeyNot($actor->id)->exists(),
            'projects' => Project::query()->where('id_company', $company->id)->exists(),
        ];
    }

    /**
     * Qué hace (simple):
     * - Guarda la empresa subiendo el paso alcanzado (nunca lo baja).
     *
     * Paso a paso:
     * - Pone onboarding_step = el mayor entre el actual y $step.
     * - Guarda la empresa (incluye cambios pendientes, como el nombre).
     *
     * Parámetros:
     * - $company: empresa del asistente.
     * - $step: paso al que se llegó.
     *
     * Retorna:
     * - void: guarda en la base de datos.
     *
     * Quién llama a este método y para qué:
     * - updateCompany() y next().
     *
     * A quién llama este método y para qué:
     * - Model::save().
     */
    private function advance(Company $company, int $step): void
    {
        $company->onboarding_step = max($company->onboarding_step, $step);
        $company->save();
    }

    /**
     * Qué hace (simple):
     * - Paso "Usuarios": quien registra la empresa elige a qué teams pertenece (por
     *   defecto queda en "Administrativo", pero puede cambiarlo).
     *
     * Paso a paso:
     * - Valida que los teams sean de su empresa (puede quedar sin teams).
     * - Sincroniza sus teams (soft delete en la tabla pivote, sin duplicar).
     * - Vuelve al asistente con aviso.
     *
     * Parámetros:
     * - $request: teams[] (ids).
     * - $actor: usuario logueado (quien registra).
     *
     * Retorna:
     * - RedirectResponse: back con aviso.
     *
     * Quién llama a este método y para qué:
     * - Ruta PUT /onboarding/my-teams (fila "(Yo)" del paso Usuarios).
     *
     * A quién llama este método y para qué:
     * - SameCompany::exists(): teams solo de su empresa.
     * - User::syncPivot(): guarda los teams.
     */
    public function updateMyTeams(Request $request, #[CurrentUser] User $actor): RedirectResponse
    {
        $data = $request->validate(
            ['teams' => ['present', 'array'], 'teams.*' => ['integer', 'distinct', SameCompany::exists(Team::class, (int) $actor->id_company)]],
            [],
            ['teams' => 'teams', 'teams.*' => 'team'],
        );

        $actor->syncPivot($actor->teams(), $data['teams']);

        return $this->backWithSuccess('Tus teams se actualizaron.');
    }
}
