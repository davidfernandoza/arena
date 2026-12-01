<?php

namespace App\Models;

use App\Enums\AttributeType;
use App\Models\Concerns\HasFiles;
use App\Models\Contracts\FileOwner;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Respuesta de un campo de formulario, ligada a la tarea creada al enviarlo.
 * - options: id_option. - model_attribute: id del registro elegido en response.
 * - bin: archivos vía HasFiles. - resto: texto en response.
 *
 * @property int $id
 * @property int $id_task
 * @property int|null $id_option
 * @property int $id_attribute
 * @property int|null $id_user
 * @property string|null $response
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['id_task', 'id_option', 'id_attribute', 'id_user', 'response'])]
class Response extends Model implements FileOwner
{
    use HasFiles, SoftDeletes;

    /**
     * @return BelongsTo<Attribute, $this>
     */
    public function attribute(): BelongsTo
    {
        return $this->belongsTo(Attribute::class, 'id_attribute')->withTrashed();
    }

    /**
     * @return BelongsTo<Option, $this>
     */
    public function option(): BelongsTo
    {
        return $this->belongsTo(Option::class, 'id_option')->withTrashed();
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'id_task');
    }

    /**
     * Qué hace (simple):
     * - Devuelve la respuesta en texto legible según el tipo del campo.
     *
     * Paso a paso:
     * - options: nombre de la opción.
     * - model_attribute: valor del registro elegido (ej. nombre del usuario).
     * - boolean: "Sí"/"No".
     * - bin: vacío (se muestran los archivos).
     * - resto: el texto guardado.
     *
     * Parámetros:
     * - Ninguno (usa attribute y option cargados).
     *
     * Retorna:
     * - string.
     *
     * Quién llama a este método y para qué:
     * - ResponseResource (detalle de la tarea).
     *
     * A quién llama este método y para qué:
     * - ModelAttribute::labelFor().
     */
    public function displayValue(): string
    {
        $attribute = $this->attribute;

        return match ($attribute?->type) {
            AttributeType::Options => (string) $this->option?->name,
            AttributeType::ModelAttribute => $attribute->modelAttribute?->labelFor((int) $this->response) ?? '',
            AttributeType::Boolean => $this->response === '1' ? 'Sí' : 'No',
            AttributeType::Bin => '',
            default => (string) $this->response,
        };
    }

    public function projectId(): int
    {
        return (int) Task::withTrashed()->whereKey($this->id_task)->value('id_project');
    }

    public function isVisibleTo(User $user): bool
    {
        $task = Task::query()->find($this->id_task);

        return $task !== null && $task->isVisibleTo($user);
    }

    public function fileOwnerLabel(): string
    {
        return 'Formulario en: '.(Task::withTrashed()->whereKey($this->id_task)->value('name') ?? '');
    }
}
