<?php

namespace App\Models;

use App\Casts\NameCase;
use App\Enums\AttributeType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Campo de un formulario dinámico (ver App\Enums\AttributeType).
 *
 * @property int $id
 * @property int $id_form
 * @property int|null $id_model_attribute
 * @property string $name
 * @property string|null $description
 * @property AttributeType $type
 * @property bool $is_required
 * @property int $position
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['id_form', 'id_model_attribute', 'name', 'description', 'type', 'is_required', 'position'])]
class Attribute extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['name' => NameCase::class, 'type' => AttributeType::class, 'is_required' => 'boolean', 'position' => 'integer'];
    }

    /**
     * @return BelongsTo<Form, $this>
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class, 'id_form');
    }

    /**
     * @return BelongsTo<ModelAttribute, $this>
     */
    public function modelAttribute(): BelongsTo
    {
        return $this->belongsTo(ModelAttribute::class, 'id_model_attribute');
    }

    /**
     * @return HasMany<Option, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(Option::class, 'id_attribute')->orderBy('id');
    }
}
