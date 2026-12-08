<?php

namespace App\Models;

use App\Actions\Auth\OneTimeCode;
use App\Casts\Lowercase;
use App\Casts\NameCase;
use App\Enums\DocumentType;
use App\Enums\NotificationEvent;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Searchable;
use App\Models\Concerns\SyncsSoftDeletePivots;
use App\Notifications\VerifyEmailCodeNotification;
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
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property int $id_company
 * @property int|null $id_avatar_file
 * @property array<string, mixed>|null $preferences
 * @property string $full_name
 * @property DocumentType|null $document_type
 * @property string|null $document_number
 * @property bool $must_change_password
 * @property string $email
 * @property CarbonImmutable|null $email_verified_at
 * @property CarbonImmutable|null $welcomed_at cuándo vio el modal de bienvenida (null = no lo ha visto).
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property CarbonImmutable|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['id_company', 'full_name', 'document_type', 'document_number', 'email', 'password'])]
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
            'full_name' => NameCase::class.':person',
            'email' => Lowercase::class,
            'email_verified_at' => 'datetime',
            'welcomed_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'preferences' => 'array',
            'document_type' => DocumentType::class,
            'must_change_password' => 'boolean',
        ];
    }

    /**
     * Qué hace (simple):
     * - Cada vez que se guarda el usuario revisa si su contraseña es igual a su número
     *   de documento y lo marca en must_change_password. Toca seguridad (contraseñas).
     *
     * Paso a paso:
     * - Solo revisa si cambió la contraseña o el número de documento (bcrypt es lento;
     *   así no se calcula en cada guardado).
     * - Sin documento la marca queda en false.
     * - Con documento compara el número contra el hash (el cast "hashed" cifra la
     *   contraseña apenas se asigna).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - void: registra el evento "saving" del modelo.
     *
     * Quién llama a este método y para qué:
     * - Eloquent al iniciar el modelo: así seeder, registro, invitación, administración,
     *   cambio y recuperación de contraseña quedan cubiertos sin repetir código.
     *
     * A quién llama este método y para qué:
     * - Hash::check(): saber si la contraseña es el número de documento.
     */
    /**
     * Qué hace (simple):
     * - Envía al correo un código para verificarlo (reemplaza el enlace de Laravel).
     *   Toca seguridad: confirma que la persona es dueña del correo.
     *
     * Paso a paso:
     * - Crea un código nuevo (invalida el anterior).
     * - Envía VerifyEmailCodeNotification con el código.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - void: envía el correo.
     *
     * Quién llama a este método y para qué:
     * - Laravel al registrarse (evento Registered) y Fortify al tocar "Reenviar código".
     *
     * A quién llama este método y para qué:
     * - OneTimeCode::issue(): genera y guarda el código (propósito VERIFY_EMAIL).
     * - notify(): envía el correo.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailCodeNotification(app(OneTimeCode::class)->issue(OneTimeCode::VERIFY_EMAIL, $this)));
    }

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            if (! $user->isDirty(['password', 'document_number'])) {
                return;
            }

            $user->must_change_password = $user->document_number !== null
                && Hash::check($user->document_number, $user->password);
        });
    }

    /**
     * Qué hace (simple):
     * - Devuelve la dirección de la foto de perfil, o null si no tiene.
     *
     * Paso a paso:
     * - Lee id_avatar_file sin fallar si la consulta no trajo esa columna.
     * - Arma la ruta users.avatar con ?v=id del archivo (al cambiar la foto cambia la
     *   dirección y el navegador no muestra la vieja guardada en caché).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - string|null: URL relativa de la imagen.
     *
     * Quién llama a este método y para qué:
     * - toRef(), HandleInertiaRequests (menú de usuario), UserResource.
     *
     * A quién llama este método y para qué:
     * - route(): arma la dirección.
     */
    public function avatarUrl(): ?string
    {
        $fileId = $this->getAttributes()['id_avatar_file'] ?? null;

        return $fileId === null ? null : route('users.avatar', ['user' => $this->id, 'v' => $fileId], false);
    }

    /**
     * Qué hace (simple):
     * - Datos mínimos de la persona para mostrarla en listas: id, nombre y foto.
     *
     * Paso a paso:
     * - Junta id, full_name y avatarUrl().
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - array{id:int,full_name:string,avatar:string|null}.
     *
     * Quién llama a este método y para qué:
     * - TaskResource y CommentResource (responsables, autor, menciones, vistos).
     *
     * A quién llama este método y para qué:
     * - avatarUrl().
     *
     * @return array{id: int, full_name: string, avatar: string|null}
     */
    public function toRef(): array
    {
        return ['id' => $this->id, 'full_name' => $this->full_name, 'avatar' => $this->avatarUrl()];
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
     * - Dice si esta persona debe completar el asistente de su empresa (es el dueño y la
     *   empresa todavía no lo termina).
     *
     * Paso a paso:
     * - Consulta la empresa completa (no usa la relación cargada: HandleInertiaRequests
     *   la carga solo con id y nombre).
     * - Pregunta a Company::needsOnboardingBy().
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - bool: true si hay que llevarla al asistente.
     *
     * Quién llama a este método y para qué:
     * - EnsureOnboardingIsComplete, OnboardingController, OnboardingCompanyRequest y
     *   ProjectController::store(): decidir si aplica el asistente.
     *
     * A quién llama este método y para qué:
     * - onboardingCompany(): la empresa con todas sus columnas.
     */
    public function needsOnboarding(): bool
    {
        return (bool) $this->onboardingCompany()?->needsOnboardingBy($this);
    }

    /**
     * Qué hace (simple):
     * - Devuelve la empresa de la persona con todas sus columnas (consulta directa, así
     *   siempre trae el estado actual del asistente).
     *
     * Paso a paso:
     * - Busca la empresa por id_company.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - Company|null: la empresa (null si fue borrada).
     *
     * Quién llama a este método y para qué:
     * - needsOnboarding() y OnboardingController: datos del asistente.
     *
     * A quién llama este método y para qué:
     * - Company::query()->find().
     */
    public function onboardingCompany(): ?Company
    {
        return Company::query()->find($this->id_company);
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

    /**
     * Qué hace (simple):
     * - Dice por dónde quiere recibir la persona un tipo de aviso: app (campanita) y/o correo.
     *
     * Paso a paso:
     * - Lee users.preferences.notifications.{evento} (lo que eligió en Configuración).
     * - Si no eligió nada, usa config('arena.notifications.default_channels').
     *
     * Parámetros:
     * - $event: tipo de aviso.
     *
     * Retorna:
     * - array{app: bool, mail: bool}.
     *
     * Quién llama a este método y para qué:
     * - ArenaNotification::via() (canales del envío) y NotificationPreferenceController (pantalla).
     *
     * A quién llama este método y para qué:
     * - Config y el arreglo preferences.
     *
     * @return array{app: bool, mail: bool}
     */
    public function notificationChannels(NotificationEvent $event): array
    {
        $default = (array) Config::get("arena.notifications.default_channels.{$event->value}", ['app' => true, 'mail' => false]);
        $chosen = (array) data_get($this->preferences ?? [], "notifications.{$event->value}", []);

        return [
            'app' => (bool) ($chosen['app'] ?? $default['app'] ?? true),
            'mail' => (bool) ($chosen['mail'] ?? $default['mail'] ?? false),
        ];
    }
}
