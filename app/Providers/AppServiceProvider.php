<?php

namespace App\Providers;

use App\Models\Area;
use App\Models\Comment;
use App\Models\Company;
use App\Models\Form;
use App\Models\Group;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\ProjectNotificationRule;
use App\Models\Response;
use App\Models\Status;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureMorphMap();
        $this->configureRateLimiting();
    }

    /**
     * Qué hace (simple):
     * - Define nombres cortos para los modelos que se guardan en columnas polimórficas
     *   (ej. model_has_roles.model_type = "user", model_has_file.model_name = "task").
     *
     * Paso a paso:
     * - Registra el alias de cada modelo con Relation::enforceMorphMap().
     * - "enforce" hace que falle si un modelo sin alias intenta guardarse así (evita
     *   nombres de clase en la base de datos).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - void: configura Eloquent.
     *
     * Quién llama a este método y para qué:
     * - boot(): al iniciar la aplicación.
     *
     * A quién llama este método y para qué:
     * - Relation::enforceMorphMap(): registra los alias. Cada fase agrega los suyos
     *   (task, comment, group, response).
     */
    protected function configureMorphMap(): void
    {
        Relation::enforceMorphMap([
            'user' => User::class,
            'company' => Company::class,
            'status' => Status::class,
            'area' => Area::class,
            'form' => Form::class,
            'task' => Task::class,
            'comment' => Comment::class,
            'group' => Group::class,
            'response' => Response::class,
            'team' => Team::class,
            'project' => Project::class,
            'invitation' => Invitation::class,
            'project_notification_rule' => ProjectNotificationRule::class,
        ]);
    }

    /**
     * Qué hace (simple):
     * - Limita cuántos formularios públicos se pueden enviar por minuto desde una misma IP
     *   (evita spam y abuso).
     *
     * Paso a paso:
     * - Registra el limitador "forms-public" con config('arena.forms_public_throttle').
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - void.
     *
     * Quién llama a este método y para qué:
     * - boot().
     *
     * A quién llama este método y para qué:
     * - RateLimiter::for() y Limit::perMinute().
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('forms-public', fn (Request $request) => Limit::perMinute(Config::integer('arena.forms_public_throttle'))->by((string) $request->ip()));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // Las props de Inertia llegan planas: un recurso = objeto, una colección = arreglo.
        // Las colecciones paginadas siguen trayendo { data, links, meta }.
        JsonResource::withoutWrapping();

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
