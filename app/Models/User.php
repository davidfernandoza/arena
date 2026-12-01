<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Searchable;
use App\Models\Concerns\SyncsSoftDeletePivots;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property int $id_company
 * @property string $full_name
 * @property string $email
 * @property CarbonImmutable|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property CarbonImmutable|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['id_company', 'full_name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, RecordsActivity, Searchable, SoftDeletes, SyncsSoftDeletePivots, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Qué hace (simple):
     * - Dice si el usuario es "de plataforma": puede ver y administrar todas las empresas.
     *
     * Paso a paso:
     * - Revisa si tiene el permiso Role::PLATFORM_PERMISSION (companies.view-all).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - bool: true si es usuario de plataforma.
     *
     * Quién llama a este método y para qué:
     * - CompanyScope y scopeVisibleTo(): no filtrar por empresa.
     * - Policies y Form Requests: permitir otra empresa o roles de plataforma.
     *
     * A quién llama este método y para qué:
     * - User::can(): revisa el permiso vía Spatie.
     */
    public function isPlatformUser(): bool
    {
        return $this->can(Role::PLATFORM_PERMISSION);
    }

    /**
     * Qué hace (simple):
     * - Dice si este usuario y otro pertenecen a la misma empresa, o si este es de plataforma.
     *
     * Paso a paso:
     * - Si es de plataforma, siempre true.
     * - Si no, compara id_company.
     *
     * Parámetros:
     * - $companyId: empresa del registro que se quiere tocar.
     *
     * Retorna:
     * - bool: true si puede trabajar sobre registros de esa empresa.
     *
     * Quién llama a este método y para qué:
     * - UserPolicy, TeamPolicy: impedir tocar registros de otra empresa.
     *
     * A quién llama este método y para qué:
     * - isPlatformUser(): saber si puede ver todas las empresas.
     */
    public function canAccessCompany(int $companyId): bool
    {
        return $this->isPlatformUser() || $this->id_company === $companyId;
    }

    /**
     * Qué hace (simple):
     * - Filtra usuarios que el usuario $actor puede ver: los de su empresa, o todos si
     *   es de plataforma. User no usa el filtro global por empresa (el login busca por email).
     *
     * Paso a paso:
     * - Si $actor es de plataforma no filtra.
     * - Si no, agrega where id_company = empresa del actor.
     *
     * Parámetros:
     * - $query: consulta de usuarios.
     * - $actor: usuario que está consultando.
     *
     * Retorna:
     * - void: modifica la consulta.
     *
     * Quién llama a este método y para qué:
     * - UserController::index() y TeamController::index(): listar usuarios y opciones de miembros.
     *
     * A quién llama este método y para qué:
     * - isPlatformUser(): decide si filtra.
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisibleTo(Builder $query, User $actor): void
    {
        $query->when(! $actor->isPlatformUser(), fn (Builder $query) => $query->where('id_company', $actor->id_company));
    }

    /**
     * Qué hace (simple):
     * - Devuelve la empresa a la que pertenece el usuario. Es la base del
     *   aislamiento multi empresa: el usuario solo ve datos de su empresa.
     *
     * Paso a paso:
     * - Usa la columna id_company para buscar la empresa.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - BelongsTo<Company>: relación con la empresa del usuario.
     *
     * Quién llama a este método y para qué:
     * - Aún no tiene callers directos; se usará en los CRUDs para filtrar datos por empresa.
     *
     * A quién llama este método y para qué:
     * - Model::belongsTo(): arma la relación inversa con la llave id_company.
     *
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'id_company');
    }

    /**
     * Qué hace (simple):
     * - Devuelve los teams a los que pertenece el usuario. Los teams le dan
     *   acceso a los proyectos y tareas asociados.
     *
     * Paso a paso:
     * - Cruza la tabla pivote user_in_team (id_user -> id_team).
     * - Incluye created_at/updated_at del pivote.
     * - Ignora las filas del pivote borradas con soft delete.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - BelongsToMany<Team>: relación muchos a muchos con los teams.
     *
     * Quién llama a este método y para qué:
     * - DatabaseSeeder::run(): mete al usuario super-administrador en el team "Desarrollo".
     *
     * A quién llama este método y para qué:
     * - Model::belongsToMany(): arma la relación con la tabla user_in_team.
     *
     * @return BelongsToMany<Team, $this>
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'user_in_team', 'id_user', 'id_team')
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }
}
