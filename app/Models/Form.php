<?php

namespace App\Models;

use App\Casts\NameCase;
use App\Enums\AttributeType;
use App\Enums\FormType;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\RecordsActivity;
use App\Models\Concerns\Searchable;
use App\Models\Concerns\SyncsSoftDeletePivots;
use App\Models\Scopes\CompanyScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Formulario dinámico. Al llenarse crea una tarea en id_group con id_status.
 * Público: cualquiera con el link (uuid). Cerrado: solo usuarios de user_has_form.
 *
 * @property int $id
 * @property int $id_company
 * @property int $id_group
 * @property int $id_status
 * @property FormType $type
 * @property string $uuid
 * @property string $name
 * @property string|null $description
 * @property string $task_name_base
 * @property int $task_counter
 * @property bool $is_accepting_responses
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['id_company', 'id_group', 'id_status', 'type', 'name', 'description', 'task_name_base', 'is_accepting_responses'])]
class Form extends Model
{
    use BelongsToCompany, RecordsActivity, Searchable, SoftDeletes, SyncsSoftDeletePivots;

    /**
     * Un formulario nuevo recibe respuestas (igual que el default de la columna).
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['is_accepting_responses' => true];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['name' => NameCase::class, 'type' => FormType::class, 'task_counter' => 'integer', 'is_accepting_responses' => 'boolean'];
    }

    /**
     * El uuid del link se crea solo al guardar un formulario nuevo.
     */
    protected static function booted(): void
    {
        static::creating(function (self $form): void {
            $form->uuid = $form->uuid ?: (string) Str::uuid();
        });
    }

    /**
     * Qué hace (simple):
     * - Busca un formulario por el código de su link, sin filtro de empresa (lo pueden
     *   llenar invitados o, si es público, usuarios de otra empresa).
     *
     * Paso a paso:
     * - Quita el CompanyScope y busca por uuid; si no existe responde 404.
     *
     * Parámetros:
     * - $uuid: código del link.
     *
     * Retorna:
     * - Form.
     *
     * Quién llama a este método y para qué:
     * - PublicFormController y SubmitFormRequest.
     *
     * A quién llama este método y para qué:
     * - withoutGlobalScope(CompanyScope::class).
     */
    public static function findForFilling(string $uuid): self
    {
        return self::withoutGlobalScope(CompanyScope::class)->where('uuid', $uuid)->firstOrFail();
    }

    /**
     * @return BelongsTo<Group, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'id_group');
    }

    /**
     * @return BelongsTo<Status, $this>
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class, 'id_status');
    }

    /**
     * Campos del formulario en su orden (se llama fields() porque attributes choca con
     * la propiedad interna $attributes de Eloquent).
     *
     * @return HasMany<Attribute, $this>
     */
    public function fields(): HasMany
    {
        return $this->hasMany(Attribute::class, 'id_form')->orderBy('position')->orderBy('id');
    }

    /**
     * Usuarios que pueden llenar el formulario cerrado.
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_has_form', 'id_form', 'id_user')
            ->withTimestamps()
            ->wherePivotNull('deleted_at');
    }

    /**
     * Qué hace (simple):
     * - Devuelve el proyecto al que van las tareas del formulario (el del grupo destino).
     *
     * Paso a paso:
     * - Sigue grupo → área → proyecto sin filtros de empresa (sirve también para quien
     *   llena un formulario público sin sesión o desde otra empresa).
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - Project.
     *
     * Quién llama a este método y para qué:
     * - SubmitForm (crear la tarea) y FormRequest (validar estado/grupo).
     *
     * A quién llama este método y para qué:
     * - Consultas a Group, Area y Project sin global scopes.
     */
    public function project(): Project
    {
        $areaId = Group::withoutGlobalScopes()->whereKey($this->id_group)->value('id_area');
        $projectId = Area::withoutGlobalScopes()->whereKey($areaId)->value('id_project');

        return Project::withoutGlobalScopes()->whereKey($projectId)->firstOrFail();
    }

    /**
     * Qué hace (simple):
     * - Dice si una persona puede llenar el formulario.
     *
     * Paso a paso:
     * - Público: cualquiera (con o sin sesión).
     * - Cerrado: debe tener sesión y estar en la lista de usuarios permitidos.
     *
     * Parámetros:
     * - $user: persona logueada o null (invitado).
     *
     * Retorna:
     * - bool.
     *
     * Quién llama a este método y para qué:
     * - PublicFormController (mostrar y enviar).
     *
     * A quién llama este método y para qué:
     * - users(): lista de permitidos.
     */
    public function canBeFilledBy(?User $user): bool
    {
        if ($this->type === FormType::Public) {
            return true;
        }

        return $user !== null && $this->users()->whereKey($user->id)->exists();
    }

    /**
     * Qué hace (simple):
     * - Arma la lista de campos tal como la ve quien llena el formulario: nombre,
     *   ayuda, tipo, si es obligatorio y sus opciones. La usan la página pública y la
     *   vista previa del constructor (bloque G), así las dos se ven igual.
     *
     * Paso a paso:
     * - Carga campos con sus opciones y su lista de registros.
     * - El campo "nombre de la tarea" se muestra como texto normal.
     * - Opciones: las del campo. Lista de registros: los de la empresa del formulario.
     *
     * Parámetros:
     * - Ninguno.
     *
     * Retorna:
     * - array de campos {id, name, description, type, is_required, options}.
     *
     * Quién llama a este método y para qué:
     * - PublicFormController::show() (llenar) y FormController::show() (vista previa).
     *
     * A quién llama este método y para qué:
     * - fields(), Attribute::options(), ModelAttribute::optionsFor().
     *
     * @return array<int, array<string, mixed>>
     */
    public function fillFields(): array
    {
        $this->loadMissing(['fields.options', 'fields.modelAttribute']);

        return $this->fields->map(fn (Attribute $field): array => [
            'id' => $field->id,
            'name' => $field->name,
            'description' => $field->description,
            'type' => $field->type === AttributeType::TaskName ? AttributeType::Text->value : $field->type->value,
            'is_required' => $field->is_required,
            'options' => match ($field->type) {
                AttributeType::Options => $field->options->map(fn (Option $option): array => ['value' => $option->id, 'label' => $option->name])->all(),
                AttributeType::ModelAttribute => $field->modelAttribute?->optionsFor($this->id_company) ?? [],
                default => [],
            },
        ])->values()->all();
    }
}
