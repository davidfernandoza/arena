<script setup lang="ts">
/**
 * Un campo del formulario tal como lo ve quien lo llena: etiqueta, ayuda, control según
 * el tipo y error. Lo usan la página pública (FormFill) y la vista previa del
 * constructor (bloque G), así las dos se ven igual.
 */
import FileDropInput from '@/components/files/FileDropInput.vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { FillField } from '@/types';

withDefaults(
    defineProps<{
        field: FillField;
        error?: string;
        /** Prefijo de los id para no repetirlos si hay dos copias en la página. */
        idPrefix?: string;
    }>(),
    { error: undefined, idPrefix: 'field' },
);

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm dark:bg-input/30';
</script>

<template>
    <div class="flex flex-col gap-2 rounded-xl border bg-background p-6">
        <Label :for="`${idPrefix}-${field.id}`" class="text-base">
            {{ field.name }}
            <span
                v-if="field.is_required"
                class="text-destructive"
                aria-label="obligatorio"
                >*</span
            >
        </Label>
        <p v-if="field.description" class="text-sm text-muted-foreground">
            {{ field.description }}
        </p>

        <Input
            v-if="field.type === 'text'"
            :id="`${idPrefix}-${field.id}`"
            :name="`answers[${field.id}]`"
            :required="field.is_required"
        />
        <Textarea
            v-else-if="field.type === 'long_text'"
            :id="`${idPrefix}-${field.id}`"
            :name="`answers[${field.id}]`"
            rows="4"
            :required="field.is_required"
        />
        <Input
            v-else-if="field.type === 'number'"
            :id="`${idPrefix}-${field.id}`"
            type="number"
            step="any"
            :name="`answers[${field.id}]`"
            :required="field.is_required"
        />
        <Input
            v-else-if="field.type === 'date'"
            :id="`${idPrefix}-${field.id}`"
            type="date"
            :name="`answers[${field.id}]`"
            :required="field.is_required"
        />
        <div v-else-if="field.type === 'boolean'" class="flex gap-4 text-sm">
            <label class="flex items-center gap-2">
                <input
                    type="radio"
                    :name="`answers[${field.id}]`"
                    value="1"
                    :required="field.is_required"
                    class="accent-primary"
                />
                Sí
            </label>
            <label class="flex items-center gap-2">
                <input
                    type="radio"
                    :name="`answers[${field.id}]`"
                    value="0"
                    class="accent-primary"
                />
                No
            </label>
        </div>
        <select
            v-else-if="
                field.type === 'options' || field.type === 'model_attribute'
            "
            :id="`${idPrefix}-${field.id}`"
            :name="`answers[${field.id}]`"
            :required="field.is_required"
            :class="selectClass"
        >
            <option value="">Seleccionar...</option>
            <option
                v-for="option in field.options"
                :key="option.value"
                :value="option.value"
            >
                {{ option.label }}
            </option>
        </select>
        <FileDropInput
            v-else-if="field.type === 'bin'"
            :name="`answers[${field.id}][]`"
        />

        <InputError :message="error" />
    </div>
</template>
