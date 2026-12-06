<?php

namespace App\Http\Controllers;

use App\Actions\Files\ReplaceImage;
use App\Http\Requests\OnboardingCompanyRequest;
use App\Http\Resources\InvitationResource;
use App\Models\Company;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\Team;
use App\Models\User;
use App\Support\SelectOptions;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Asistente de la empresa nueva (solo para quien la registró, hasta que lo termine):
 * 1) nombre de la empresa, 2) teams, 3) invitar usuarios, 4) proyectos.
 * Los pasos 2 a 4 guardan con las rutas normales (teams.store, invitations.store,
 * projects.store); aquí solo se muestra el paso, se avanza y se termina.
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

        $teams = Team::query()->where('id_company', $company->id)->withCount('users')->orderBy('name')->get(['id', 'name']);

        return Inertia::render('onboarding/Index', [
            'company' => ['id' => $company->id, 'name' => $company->name, 'logo' => $company->logoUrl(), 'reached_step' => $company->onboarding_step],
            'steps' => array_map(fn ($name): array => ['key' => (string) $name, 'label' => __('onboarding.steps.'.$name)], $steps),
            'step' => $step,
            'teams' => $teams->map(fn (Team $team): array => ['id' => $team->id, 'name' => $team->name, 'users_count' => (int) $team->getAttribute('users_count')]),
            'invitations' => InvitationResource::collection(
                Invitation::query()->where('id_company', $company->id)->pending()->with(['role:id,name', 'teams:id,name'])->latest('id')->get(),
            ),
            'projects' => Project::query()->where('id_company', $company->id)->latest('id')->get(['id', 'name']),
            'roleOptions' => SelectOptions::roles($actor),
            'teamOptions' => $teams->map(fn (Team $team): array => ['value' => $team->id, 'label' => $team->name])->values(),
        ]);
    }

    /**
     * Qué hace (simple):
     * - Paso 1: cambia el nombre temporal de la empresa, guarda el logo (opcional) y pasa al paso 2.
     *
     * Paso a paso:
     * - OnboardingCompanyRequest valida que sea el dueño y que el nombre no exista.
     * - Guarda el nombre y avanza el paso alcanzado a 2 (si iba antes).
     * - ReplaceImage guarda o quita el logo.
     *
     * Parámetros:
     * - $request: name, logo, remove_logo.
     * - $replaceImage: acción que guarda el logo.
     * - $actor: dueño de la empresa.
     *
     * Retorna:
     * - RedirectResponse: al paso 2.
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
        abort_if($company === null, 403);

        DB::transaction(function () use ($request, $replaceImage, $company): void {
            $company->name = $request->string('name')->toString();
            $this->advance($company, 2);
            $replaceImage->handle($company, 'id_logo_file', $request->file('logo'), $request->boolean('remove_logo'));
        });

        return redirect()->route('onboarding.show', ['step' => 2]);
    }

    /**
     * Qué hace (simple):
     * - Pasa del paso actual al siguiente (los pasos 2 a 4 se pueden dejar vacíos).
     *
     * Paso a paso:
     * - Revisa que la persona deba hacer el asistente.
     * - Calcula el siguiente paso (sin pasarse del último) y lo guarda como alcanzado.
     *
     * Parámetros:
     * - $request: "step" = paso en el que está la persona.
     * - $actor: dueño de la empresa.
     *
     * Retorna:
     * - RedirectResponse: al siguiente paso.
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
        // El paso 1 (nombre de la empresa) no se salta: se avanza guardándolo.
        abort_if($company === null || $company->onboarding_step < 2, 403);

        $last = count(Config::array('arena.onboarding_steps'));
        $current = min(max($request->integer('step', 1), 2), $company->onboarding_step);
        $next = min($current + 1, $last);

        $this->advance($company, $next);

        return redirect()->route('onboarding.show', ['step' => $next]);
    }

    /**
     * Qué hace (simple):
     * - Termina el asistente: la empresa queda lista y la persona entra a Arena.
     *
     * Paso a paso:
     * - Revisa que la persona deba hacer el asistente y que haya llegado al último paso.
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
     * - show(), updateCompany(), next(), finish().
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
}
