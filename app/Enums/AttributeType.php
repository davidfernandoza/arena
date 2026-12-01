<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

/**
 * Tipo de dato de un campo (attribute) de un formulario dinámico.
 * - Options: la respuesta se guarda en responses.id_option.
 * - Bin: la respuesta es un archivo (relación polimórfica con files).
 * - ModelAttribute: lista registros de un modelo según model_attributes (solo formularios cerrados).
 * - TaskName: complementa forms.task_name_base para nombrar la tarea creada (máximo uno).
 */
enum AttributeType: string
{
    use HasLabels;

    case Boolean = 'boolean';
    case Text = 'text';
    case LongText = 'long_text';
    case Number = 'number';
    case Options = 'options';
    case Date = 'date';
    case Bin = 'bin';
    case ModelAttribute = 'model_attribute';
    case TaskName = 'task_name';

    protected static function labelKey(): string
    {
        return 'forms.attribute_types';
    }
}
