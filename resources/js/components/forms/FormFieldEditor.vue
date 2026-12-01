<script setup lang="ts">
/**
 * Formulario para crear o editar un campo de un formulario dinámico, con editor de
 * opciones (tipo "lista de opciones") y elección de catálogo (tipo "lista de registros").
 */
import { Form } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import FormFieldController from '@/actions/App/Http/Controllers/FormFieldController';
import SelectField from '@/components/common/SelectField.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { FormFieldRow, FormFieldType, SelectOption } from '@/types';

const props = defineProps<{
    formId: number;
    field: FormFieldRow | null;
    nextPosition: number;
    fieldTypes: { value: FormFieldType; label: string }[];
    modelAttributes: SelectOption[];
}>();

const emit = defineEmits<{ saved: [] }>();

const type = ref<FormFieldType>(props.field?.type ?? 'text');
const modelAttribute = ref<number | null>(
    props.field?.id_model_attribute ?? null,
);
const options = ref<{ id: number | null; name: string }[]>(
    props.field?.options.map((option) => ({
        id: option.id,
        name: option.name,
    })) ?? [{ id: null, name: '' }],
);

const action = computed(() =>
    props.field
        ? FormFieldController.update.form([props.formId, props.field.id])
        : FormFieldController.store.form(props.formId),
);
</script>

<template>
    <Form
        v-bind="action"
        class="flex flex-col gap-4"
        v-slot="{ errors, processing }"
        @success="emit('saved')"
    >
        <div class="grid gap-2">
            <Label for="field-name">Pregunta</Label>
            <Input
                id="field-name"
                name="name"
                :default-value="field?.name"
                required
            />
            <InputError :message="errors.name" />
        </div>

        <div class="grid gap-2">
            <Label for="field-type">Tipo de respuesta</Label>
            <select
                id="field-type"
                v-model="type"
                name="type"
                class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm dark:bg-input/30"
            >
                <option
                    v-for="option in fieldTypes"
                    :key="option.value"
                    :value="option.value"
                >
                    {{ option.label }}
                </option>
            </select>
            <p
                v-if="type === 'task_name'"
                class="text-xs text-muted-foreground"
            >
                Quien llena el formulario lo ve como un campo de texto normal;
                su respuesta completa el nombre de la tarea.
            </p>
            <InputError :message="errors.type" />
        </div>

        <div v-if="type === 'model_attribute'" class="grid gap-2">
            <Label for="field-model">Lista de</Label>
            <SelectField
                id="field-model"
                v-model="modelAttribute"
                name="id_model_attribute"
                :options="modelAttributes"
            />
            <InputError :message="errors.id_model_attribute" />
        </div>

        <fieldset v-if="type === 'options'" class="grid gap-2">
            <legend class="mb-2 text-sm font-medium">Opciones</legend>
            <div
                v-for="(option, index) in options"
                :key="index"
                class="flex gap-2"
            >
                <input
                    v-if="option.id"
                    type="hidden"
                    :name="`options[${index}][id]`"
                    :value="option.id"
                />
                <Input
                    v-model="option.name"
                    :name="`options[${index}][name]`"
                    :aria-label="`Opción ${index + 1}`"
                    required
                />
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    :aria-label="`Quitar opción ${index + 1}`"
                    :disabled="options.length === 1"
                    @click="options.splice(index, 1)"
                >
                    <Trash2 />
                </Button>
            </div>
            <Button
                type="button"
                variant="outline"
                size="sm"
                class="self-start"
                @click="options.push({ id: null, name: '' })"
            >
                <Plus /> Agregar opción
            </Button>
            <InputError :message="errors.options ?? errors['options.0.name']" />
        </fieldset>

        <div class="grid gap-2">
            <Label for="field-description">Ayuda (opcional)</Label>
            <Textarea
                id="field-description"
                name="description"
                :default-value="field?.description ?? ''"
            />
        </div>

        <div class="grid grid-cols-2 items-end gap-4">
            <label class="flex items-center gap-2 text-sm">
                <input
                    type="checkbox"
                    name="is_required"
                    value="1"
                    :checked="field?.is_required"
                    class="size-4 accent-primary"
                />
                Obligatorio
            </label>
            <div class="grid gap-2">
                <Label for="field-position">Orden</Label>
                <Input
                    id="field-position"
                    type="number"
                    min="0"
                    name="position"
                    :default-value="field?.position ?? nextPosition"
                />
            </div>
        </div>

        <Button type="submit" :disabled="processing">Guardar campo</Button>
    </Form>
</template>
