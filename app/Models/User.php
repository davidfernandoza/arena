<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property int $id_company
 * @property string $full_name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['id_company', 'full_name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, SoftDeletes, TwoFactorAuthenticatable;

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
     * - DatabaseSeeder::run(): mete al usuario administrador en el team "Desarrollo".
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
