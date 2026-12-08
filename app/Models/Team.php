<?php

namespace App\Models;

use App\Casts\NameCase;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasAvatar;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Searchable;
use App\Models\Concerns\SyncsSoftDeletePivots;
use Carbon\CarbonImmutable;
use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $id_company
 * @property string $name
 * @property int|null $id_avatar_file
 * @property bool $is_default team por defecto de la empresa (no se borra)
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['id_company', 'name'])]
class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use BelongsToCompany, HasAvatar, HasFactory, RecordsActivity, Searchable, SoftDeletes, SyncsSoftDeletePivots;

    /**
     * Nombres normalizados al guardar (ver App\Casts\NameCase).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => NameCase::class.':first',
            'is_default' => 'boolean',
        ];
    }

    /**
     * Qué hace (simple):
     * - Devuelve los usuarios que son miembros de este team.
     *
     * Paso a paso:
     * - Cruza la tabla pivote user_in_team (id_team -> id_user).
     * - Incluye created_at/updated_at del pivote.
     * - Ignora las filas del pivote borradas con soft delete.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - BelongsToMany<User>: relación muchos a muchos con los miembros.
     *
     * Quién llama a este método y para qué:
     * - TeamController: listar y sincronizar miembros del team.
     *
     * A quién llama este método y para qué:
     * - Model::belongsToMany(): arma la relación con la tabla user_in_team.
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_in_team', 'id_team', 'id_user')
            ->withPivot('is_leader')
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }

    /**
     * Qué hace (simple):
     * - Devuelve el líder del team (como lista de 0 o 1 usuario).
     *
     * Paso a paso:
     * - Toma los miembros activos (users()) con is_leader = true en user_in_team.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - BelongsToMany<User>: relación filtrada al líder.
     *
     * Quién llama a este método y para qué:
     * - SelectOptions::teams() y ProjectController::show(): mostrar los líderes de los
     *   teams de un proyecto.
     *
     * A quién llama este método y para qué:
     * - users() + wherePivot().
     *
     * @return BelongsToMany<User, $this>
     */
    public function leaders(): BelongsToMany
    {
        return $this->users()->wherePivot('is_leader', true);
    }

    /**
     * Qué hace (simple):
     * - Devuelve las invitaciones pendientes (aún sin aceptar) que meten a alguien en este team.
     *   Esas personas todavía no son usuarios, pero ya cuentan como miembros "en camino".
     *
     * Paso a paso:
     * - Cruza invitation_has_team (id_team -> id_invitation), ignorando vínculos borrados.
     * - Deja solo las invitaciones sin aceptar (Invitation::pending()).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - BelongsToMany<Invitation>: invitaciones pendientes del team.
     *
     * Quién llama a este método y para qué:
     * - memberNames() (cargada con MEMBER_RELATIONS): contar miembros al elegir teams.
     *
     * A quién llama este método y para qué:
     * - belongsToMany() + Invitation::pending().
     *
     * @return BelongsToMany<Invitation, $this>
     */
    public function pendingInvitations(): BelongsToMany
    {
        return $this->belongsToMany(Invitation::class, 'invitation_has_team', 'id_team', 'id_invitation')
            ->withTimestamps()
            ->wherePivotNull('deleted_at')
            ->whereNull('invitations.accepted_at');
    }

    /**
     * Relaciones a precargar antes de llamar a memberNames() (evita una consulta por team).
     */
    public const MEMBER_RELATIONS = ['users:id,full_name', 'pendingInvitations:id,full_name'];

    /**
     * Qué hace (simple):
     * - Lista los nombres de quienes están en el team: miembros que ya entraron y personas
     *   invitadas al team que todavía no aceptan.
     *
     * Paso a paso:
     * - Toma los nombres de users (miembros activos); marca al usuario con sesión con "(Yo)".
     * - Agrega los nombres de pendingInvitations (invitados sin aceptar).
     *
     * Parámetros:
     * - $meId: id del usuario con sesión (opcional); su nombre lleva " (Yo)" al lado.
     *   Usa las relaciones precargadas con MEMBER_RELATIONS.
     *
     * Retorna:
     * - list<string>: nombres completos, primero los miembros y luego los invitados.
     *
     * Quién llama a este método y para qué:
     * - SelectOptions::teams() y OnboardingController::show(): "N miembros" con title al
     *   elegir los teams de un proyecto (MemberCount).
     *
     * A quién llama este método y para qué:
     * - Relaciones users() y pendingInvitations().
     *
     * @return list<string>
     */
    public function memberNames(?int $meId = null): array
    {
        return [
            ...$this->users->map(fn (User $user): string => $user->id === $meId ? $user->full_name.' (Yo)' : $user->full_name)->all(),
            ...$this->pendingInvitations->pluck('full_name')->all(),
        ];
    }

    /**
     * Qué hace (simple):
     * - Marca a un miembro como líder del team y quita la marca a todos los demás, así el
     *   team nunca queda con dos líderes. Con null el team queda sin líder.
     *
     * Paso a paso:
     * - Busca quién era líder antes (para la auditoría).
     * - Apaga is_leader en todas las filas del team (también las borradas, para que un
     *   miembro que vuelva no regrese siendo líder).
     * - Prende is_leader solo en la fila activa del usuario elegido.
     * - Si cambió el líder, lo registra en la auditoría como cambio de la relación "leader".
     *
     * Parámetros:
     * - $userId: id del miembro líder, o null para dejar el team sin líder.
     *
     * Retorna:
     * - void: actualiza user_in_team.
     *
     * Quién llama a este método y para qué:
     * - TeamController::store() / update(), después de sincronizar los miembros.
     *
     * A quién llama este método y para qué:
     * - pivotQuery() (SyncsSoftDeletePivots) y logRelationChange() (RecordsActivity).
     */
    public function setLeader(?int $userId): void
    {
        $relation = $this->users();

        $before = $this->pivotQuery($relation)->whereNull('deleted_at')->where('is_leader', true)
            ->pluck('id_user')->map(fn (mixed $id): int => (int) $id)->all();

        $this->pivotQuery($relation)->where('is_leader', true)->update(['is_leader' => false]);

        $after = [];

        if ($userId !== null) {
            $updated = $this->pivotQuery($relation)->whereNull('deleted_at')->where('id_user', $userId)->update(['is_leader' => true]);
            $after = $updated > 0 ? [$userId] : [];
        }

        $this->logRelationChange('leader', array_values(array_diff($after, $before)), array_values(array_diff($before, $after)));
    }
}
