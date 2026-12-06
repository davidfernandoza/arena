<?php

namespace App\Models;

use App\Enums\RoleType;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\SyncsSoftDeletePivots;
use App\Models\Scopes\CompanyScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;

/**
 * Invitación por correo para unirse a una empresa. La cuenta se crea al aceptarla.
 * Solo se guarda el hash del token; el token en claro viaja únicamente en el correo.
 * Cancelar = soft delete.
 *
 * @property int $id
 * @property int $id_company
 * @property int $id_role
 * @property int|null $invited_by
 * @property string $full_name
 * @property string $email
 * @property string $token_hash
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $accepted_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read Company|null $company
 * @property-read Role|null $role
 */
#[Fillable(['id_company', 'id_role', 'invited_by', 'full_name', 'email', 'expires_at'])]
#[Hidden(['token_hash'])]
class Invitation extends Model
{
    use BelongsToCompany, RecordsActivity, SoftDeletes, SyncsSoftDeletePivots;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    /**
     * Qué hace (simple):
     * - Crea un token nuevo para el enlace, guarda solo su hash y renueva el vencimiento.
     *   Toca seguridad: el token en claro solo se devuelve aquí para ponerlo en el correo.
     *
     * Paso a paso:
     * - Genera un texto aleatorio de 64 caracteres.
     * - Guarda su hash SHA-256 en token_hash (el enlace anterior deja de servir).
     * - Pone el vencimiento en hoy + config('arena.invitations.expire_days').
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - string: token en claro para armar el enlace del correo (no se guarda en ningún lado).
     *
     * Quién llama a este método y para qué:
     * - SendInvitation::handle(): al crear o reenviar una invitación.
     *
     * A quién llama este método y para qué:
     * - Str::random(): token impredecible.
     * - hashToken(): calcula el hash que se guarda.
     */
    public function issueToken(): string
    {
        $token = Str::random(64);

        $this->token_hash = self::hashToken($token);
        $this->expires_at = CarbonImmutable::now()->addDays(Config::integer('arena.invitations.expire_days'));

        return $token;
    }

    /**
     * Qué hace (simple):
     * - Calcula el hash con el que se guarda y se busca un token de invitación.
     *
     * Paso a paso:
     * - Aplica SHA-256 al token.
     *
     * Parámetros:
     * - $token: token en claro que viene en el enlace.
     *
     * Retorna:
     * - string: hash de 64 caracteres.
     *
     * Quién llama a este método y para qué:
     * - issueToken(): guardar el hash.
     * - findUsable(): buscar la invitación del enlace.
     *
     * A quién llama este método y para qué:
     * - hash(): función de PHP.
     */
    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Qué hace (simple):
     * - Busca la invitación de un enlace y la devuelve solo si todavía sirve.
     *   Toca seguridad: es la puerta para crear cuentas por invitación.
     *
     * Paso a paso:
     * - Busca por el hash del token, sin el filtro de empresa (quien abre el enlace no
     *   ha iniciado sesión). Las canceladas (soft delete) no aparecen.
     * - Descarta si ya fue aceptada o venció.
     * - Descarta si la empresa está desactivada o borrada.
     * - Descarta si el rol ya no existe o dejó de ser de compañía.
     *
     * Parámetros:
     * - $token: token en claro del enlace.
     *
     * Retorna:
     * - Invitation|null: la invitación válida, o null si el enlace ya no sirve.
     *
     * Quién llama a este método y para qué:
     * - InvitationAcceptController::show() y AcceptInvitation::handle(): validar el enlace.
     *
     * A quién llama este método y para qué:
     * - hashToken(): calcular el hash a buscar.
     */
    public static function findUsable(string $token): ?self
    {
        $invitation = self::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->with(['company', 'role'])
            ->where('token_hash', self::hashToken($token))
            ->first();

        if ($invitation === null
            || $invitation->accepted_at !== null
            || $invitation->expires_at->isPast()
            || ! $invitation->company instanceof Company
            || ! $invitation->company->is_active
            || ! $invitation->role instanceof Role
            || $invitation->role->type !== RoleType::Company) {
            return null;
        }

        return $invitation;
    }

    /**
     * Qué hace (simple):
     * - Filtra las invitaciones pendientes: no aceptadas (las vencidas también se listan
     *   para poder reenviarlas).
     *
     * Paso a paso:
     * - Agrega accepted_at IS NULL a la consulta.
     *
     * Parámetros:
     * - $query: consulta en construcción.
     *
     * Retorna:
     * - void: modifica la consulta.
     *
     * Quién llama a este método y para qué:
     * - UserController::index() y OnboardingController::show(): listar invitaciones pendientes.
     * - InvitationRequest: no invitar dos veces el mismo correo en la misma empresa.
     *
     * A quién llama este método y para qué:
     * - Builder::whereNull().
     *
     * @param  Builder<self>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->whereNull('accepted_at');
    }

    /**
     * Qué hace (simple):
     * - Devuelve el rol que tendrá la persona al aceptar.
     *
     * Paso a paso:
     * - Relaciona id_role con la tabla de roles.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - BelongsTo<Role>: relación con el rol.
     *
     * Quién llama a este método y para qué:
     * - findUsable(), AcceptInvitation, InvitationResource: validar y mostrar el rol.
     *
     * A quién llama este método y para qué:
     * - Model::belongsTo().
     *
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'id_role');
    }

    /**
     * Qué hace (simple):
     * - Devuelve los teams en los que entrará la persona al aceptar.
     *
     * Paso a paso:
     * - Usa el pivote invitation_has_team, ignorando vínculos borrados (soft delete).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - BelongsToMany<Team>: teams de la invitación.
     *
     * Quién llama a este método y para qué:
     * - SendInvitation (guardar), AcceptInvitation (pasar los teams al usuario), InvitationResource.
     *
     * A quién llama este método y para qué:
     * - Model::belongsToMany().
     *
     * @return BelongsToMany<Team, $this>
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'invitation_has_team', 'id_invitation', 'id_team')
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }
}
