<?php

namespace App\Models;

use App\Casts\NameCase;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Searchable;
use Carbon\CarbonImmutable;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Config;

/**
 * @property int $id
 * @property string $name
 * @property int|null $id_logo_file
 * @property bool $is_active
 * @property int|null $id_owner
 * @property int $onboarding_step
 * @property CarbonImmutable|null $onboarded_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['name', 'is_active'])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory, RecordsActivity, Searchable, SoftDeletes;

    /**
     * Valores por defecto (iguales a los de la base de datos).
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['is_active' => true, 'onboarding_step' => 1];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => NameCase::class.':person',
            'is_active' => 'boolean',
            'onboarding_step' => 'integer',
            'onboarded_at' => 'datetime',
        ];
    }

    /**
     * Qué hace (simple):
     * - Dice si esta persona todavía debe completar el asistente de su empresa.
     *   Solo aplica al que registró la empresa (dueño); los invitados y el
     *   super-administrador nunca entran al asistente.
     *
     * Paso a paso:
     * - Revisa que la empresa no haya terminado el asistente (onboarded_at vacío).
     * - Revisa que la persona sea el dueño (id_owner) y que sea de esta empresa.
     *
     * Parámetros:
     * - $user: persona con sesión iniciada.
     *
     * Retorna:
     * - bool: true si hay que mandarla al asistente.
     *
     * Quién llama a este método y para qué:
     * - EnsureOnboardingIsComplete: redirigir al paso pendiente.
     * - OnboardingController: permitir el asistente solo a quien le corresponde.
     *
     * A quién llama este método y para qué:
     * - Ninguno.
     */
    public function needsOnboardingBy(User $user): bool
    {
        return $this->onboarded_at === null
            && $this->id_owner === $user->id
            && $user->id_company === $this->id;
    }

    /**
     * Qué hace (simple):
     * - Devuelve el nombre del paso actual del asistente (company, teams, users, projects).
     *
     * Paso a paso:
     * - Lee la lista ordenada config('arena.onboarding_steps').
     * - Toma el paso guardado (1 = el primero) y lo limita al rango válido.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - string: nombre del paso.
     *
     * Quién llama a este método y para qué:
     * - OnboardingController::show(): saber qué paso pintar por defecto.
     *
     * A quién llama este método y para qué:
     * - Config::array(): lista de pasos.
     */
    public function onboardingStepName(): string
    {
        $steps = array_values(Config::array('arena.onboarding_steps'));
        $index = max(0, min($this->onboarding_step, count($steps)) - 1);

        return (string) $steps[$index];
    }

    /**
     * Qué hace (simple):
     * - Devuelve el número (1, 2, 3...) de un paso del asistente por su nombre, para no
     *   escribir números fijos en el código (el orden vive en config).
     *
     * Paso a paso:
     * - Busca el nombre en config('arena.onboarding_steps') y suma 1 a su posición.
     *
     * Parámetros:
     * - $name: nombre del paso (profile, company, teams, users, projects).
     *
     * Retorna:
     * - int: número del paso (1 = el primero).
     *
     * Quién llama a este método y para qué:
     * - OnboardingController: saber a qué paso avanzar y cuáles no se pueden saltar.
     *
     * A quién llama este método y para qué:
     * - Config::array(): lista de pasos.
     */
    public static function onboardingStepNumber(string $name): int
    {
        $index = array_search($name, array_values(Config::array('arena.onboarding_steps')), true);

        return $index === false ? 1 : $index + 1;
    }

    /**
     * Qué hace (simple):
     * - Devuelve el usuario que registró la empresa por la página pública (dueño).
     *
     * Paso a paso:
     * - Relaciona id_owner con users.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - BelongsTo<User>: el dueño (puede ser null en empresas creadas por el super-administrador).
     *
     * Quién llama a este método y para qué:
     * - Aún no tiene callers directos; se usará para mostrar quién creó la empresa.
     *
     * A quién llama este método y para qué:
     * - Model::belongsTo().
     *
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_owner');
    }

    /**
     * Qué hace (simple):
     * - Devuelve los usuarios que pertenecen a esta empresa.
     *
     * Paso a paso:
     * - Busca en users los registros cuyo id_company es el id de esta empresa.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - HasMany<User>: relación con los usuarios de la empresa.
     *
     * Quién llama a este método y para qué:
     * - Aún no tiene callers directos; se usará desde el CRUD de usuarios/empresas para listar miembros.
     *
     * A quién llama este método y para qué:
     * - Model::hasMany(): arma la relación uno a muchos con la llave id_company.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'id_company');
    }

    /**
     * Qué hace (simple):
     * - Devuelve los teams (equipos) creados dentro de esta empresa.
     *
     * Paso a paso:
     * - Busca en teams los registros cuyo id_company es el id de esta empresa.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - HasMany<Team>: relación con los teams de la empresa.
     *
     * Quién llama a este método y para qué:
     * - DatabaseSeeder::run(): crea el team "Desarrollo" de Panthera.
     *
     * A quién llama este método y para qué:
     * - Model::hasMany(): arma la relación uno a muchos con la llave id_company.
     *
     * @return HasMany<Team, $this>
     */
    public function teams(): HasMany
    {
        return $this->hasMany(Team::class, 'id_company');
    }

    /**
     * Qué hace (simple):
     * - Devuelve la dirección del logo de la empresa, o null si no tiene.
     *
     * Paso a paso:
     * - Lee id_logo_file sin fallar si la consulta no trajo esa columna.
     * - Arma la ruta companies.logo con ?v=id del archivo (rompe la caché al cambiarlo).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - string|null: URL relativa de la imagen.
     *
     * Quién llama a este método y para qué:
     * - CompanyResource, HandleInertiaRequests (menú lateral) y OnboardingController.
     *
     * A quién llama este método y para qué:
     * - route(): arma la dirección.
     */
    public function logoUrl(): ?string
    {
        $fileId = $this->getAttributes()['id_logo_file'] ?? null;

        return $fileId === null ? null : route('companies.logo', ['company' => $this->id, 'v' => $fileId], false);
    }
}
