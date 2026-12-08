<?php

namespace App\Models;

use App\Casts\NameCase;
use App\Enums\AreaType;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\SyncsSoftDeletePivots;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Área de un proyecto: general (ej. Backlog), sprint (cada grupo es un sprint)
 * o document (los grupos son carpetas de documentos).
 * Bloque W: un área de documentos puede ser de la EMPRESA (id_project null). Entonces
 * la ve toda la empresa solo si is_company_wide; si no, solo sus teams y personas.
 * id_company siempre se llena (en áreas de proyecto, con la empresa del proyecto).
 *
 * @property int $id
 * @property int|null $id_project
 * @property int|null $id_company
 * @property string $name
 * @property string|null $description
 * @property AreaType $type
 * @property int|null $sprint_days
 * @property int|null $id_copy_group Grupo de copia por defecto de los sprints nuevos.
 * @property bool $is_company_wide
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['id_project', 'id_company', 'name', 'description', 'type', 'sprint_days', 'id_copy_group', 'is_company_wide'])]
class Area extends Model
{
    use RecordsActivity, SoftDeletes, SyncsSoftDeletePivots;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['name' => NameCase::class, 'type' => AreaType::class, 'sprint_days' => 'integer', 'id_copy_group' => 'integer', 'is_company_wide' => 'boolean'];
    }

    /**
     * Qué hace (simple):
     * - Al crear un área de proyecto, guarda también la empresa del proyecto.
     *
     * Paso a paso:
     * - Evento "creating": si falta id_company y hay id_project, lo copia del proyecto
     *   (sin filtros de empresa, para que funcione en seeders y colas).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - void.
     *
     * Quién llama a este método y para qué:
     * - Eloquent, al arrancar el modelo.
     *
     * A quién llama este método y para qué:
     * - Consulta a Project::withoutGlobalScopes().
     */
    protected static function booted(): void
    {
        static::creating(function (self $area): void {
            if ($area->id_company === null && $area->id_project !== null) {
                $companyId = Project::withoutGlobalScopes()->whereKey($area->id_project)->value('id_company');
                $area->id_company = $companyId !== null ? (int) $companyId : null;
            }
        });
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'id_project');
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'id_company');
    }

    /**
     * Qué hace (simple):
     * - Devuelve los grupos del área (sprints, listas o carpetas según el tipo).
     *
     * Paso a paso:
     * - Busca groups con id_area, el más nuevo al final.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - HasMany<Group>.
     *
     * Quién llama a este método y para qué:
     * - ProjectController::show() y CreateProject.
     *
     * A quién llama este método y para qué:
     * - Model::hasMany().
     *
     * @return HasMany<Group, $this>
     */
    public function groups(): HasMany
    {
        // Sprints del más nuevo al más viejo (bloque 0.4); los demás grupos por creación.
        return $this->hasMany(Group::class, 'id_area')->orderByDesc('sprint_number')->orderBy('id');
    }

    /**
     * Teams con acceso a un área de documentos de la empresa (pivote con soft delete).
     *
     * @return BelongsToMany<Team, $this>
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'area_has_team', 'id_area', 'id_team')
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }

    /**
     * Personas con acceso a un área de documentos de la empresa (pivote con soft delete).
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'area_has_user', 'id_area', 'id_user')
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }

    /**
     * Dice si es un área de documentos de la empresa (sin proyecto).
     */
    public function isCompanyArea(): bool
    {
        return $this->id_project === null;
    }

    /**
     * Qué hace (simple):
     * - Dice si una persona puede entrar a esta área.
     *
     * Paso a paso:
     * - Área de proyecto: la ve quien ve el proyecto (como siempre).
     * - Área de la empresa: debe poder entrar a esa empresa y además cumplir
     *   scopeCompanyAreasVisibleTo() (misma regla que el listado).
     *
     * Parámetros:
     * - $user: persona a revisar.
     *
     * Retorna:
     * - bool.
     *
     * Quién llama a este método y para qué:
     * - Group::isVisibleTo() (archivos y carpetas), controladores de documentos.
     *
     * A quién llama este método y para qué:
     * - Project::isVisibleTo(), scopeCompanyAreasVisibleTo().
     */
    public function isVisibleTo(User $user): bool
    {
        if (! $this->isCompanyArea()) {
            $project = Project::query()->find($this->id_project);

            return $project !== null && $project->isVisibleTo($user);
        }

        return self::query()->whereKey($this->id)->companyAreasVisibleTo($user)->exists();
    }

    /**
     * Qué hace (simple):
     * - Filtra las áreas de documentos de la empresa que una persona puede ver.
     *
     * Paso a paso:
     * - Solo áreas sin proyecto, de tipo documentos.
     * - Si no es de plataforma: solo de su empresa.
     * - Con documents.view-all (administra los documentos de la empresa): todas.
     * - Si no: las marcadas "visible para toda la empresa", o donde está asignada ella
     *   o uno de sus teams.
     *
     * Parámetros:
     * - $query: consulta de áreas.
     * - $user: persona.
     *
     * Retorna:
     * - void (modifica la consulta).
     *
     * Quién llama a este método y para qué:
     * - isVisibleTo(), CompanyDocumentController y FileLink::scopeVisibleTo().
     *
     * A quién llama este método y para qué:
     * - User::isPlatformUser(), User::teams().
     *
     * @param  Builder<Area>  $query
     */
    public function scopeCompanyAreasVisibleTo(Builder $query, User $user): void
    {
        $query->whereNull('id_project')->where('type', AreaType::Document);

        if (! $user->isPlatformUser()) {
            $query->where('id_company', $user->id_company);
        }

        if ($user->can('documents.view-all')) {
            return;
        }

        $teamIds = $user->teams()->select('teams.id');

        $query->where(function (Builder $query) use ($user, $teamIds): void {
            $query->where('is_company_wide', true)
                ->orWhereHas('users', fn (Builder $users) => $users->whereKey($user->id))
                ->orWhereHas('teams', fn (Builder $teams) => $teams->whereIn('teams.id', $teamIds));
        });
    }
}
