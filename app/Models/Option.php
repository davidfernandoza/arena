<?php

namespace App\Models;

use App\Casts\NameCase;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Opción seleccionable de un campo tipo "options".
 *
 * @property int $id
 * @property int $id_attribute
 * @property string $name
 * @property string|null $description
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['id_attribute', 'name', 'description'])]
class Option extends Model
{
    use SoftDeletes;

    /**
     * Nombres normalizados al guardar (ver App\Casts\NameCase).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => NameCase::class,
        ];
    }
}
