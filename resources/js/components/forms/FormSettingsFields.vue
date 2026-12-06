<script setup lang="ts">
/**
 * Campos de configuración de un formulario (van dentro de un <Form> de Inertia):
 * empresa (solo plataforma), nombre, descripción con formato (bloque X), tipo, nombre base de la tarea,
 * grupo y estado destino (del mismo proyecto) y personas permitidas si es cerrado.
 */
import { computed, defineAsyncComponent, ref, watch } from 'vue';
import MultiSelect from '@/components/common/MultiSelect.vue';
import SelectField from '@/components/common/SelectField.vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { FormRow, SelectOption } from '@/types';

// El editor (TipTap) es pesado: se descarga solo cuando se necesita.
const RichTextEditor = defineAsyncComponent(
    () => import('@/components/editor/RichTextEditor.vue'),
);

type GroupOption = SelectOption & { project_id: number };
type StatusOption = SelectOption & { project_id: number };

const props = defineProps<{
    form: FormRow | null;
    errors: Record<string, string | undefined>;
    companyOptions: SelectOption[];
    groupOptions: GroupOption[];
    statusOptions: StatusOption[];
    userOptions: SelectOption[];
    formTypes: { value: string; label: string }[];
}>();

const companyId = ref<number | null>(props.form?.id_company ?? null);
const description = ref<string>(props.form?.description ?? '');
const type = ref<string>(props.form?.type ?? 'public');
const groupId = ref<number | null>(props.form?.id_group ?? null);
const statusId = ref<number | null>(props.form?.id_status ?? null);
const users = ref<number[]>(props.form?.users ?? []);

const groups = computed(() =>
    companyId.value === null
        ? props.groupOptions
        : props.groupOptions.filter(
              (group) => group.company_id === companyId.value,
          ),
);
const projectId = computed(
    () =>
        props.groupOptions.find((group) => group.value === groupId.value)
            ?.project_id ?? null,
);
const statuses = computed(() =>
    props.statusOptions.filter(
        (status) => status.project_id === projectId.value,
    ),
);
const people = computed(() =>
    companyId.value === null
        ? props.userOptions
        : props.userOptions.filter(
              (user) => user.company_id === companyId.value,
          ),
);

watch(projectId, () => {
    if (!statuses.value.some((status) => status.value === statusId.value)) {
        statusId.value = statuses.value[0]?.value ?? null;
    }
});
</script>

<template>
    <div v-if="companyOptions.length" class="grid gap-2">
        <Label for="form-company">Empresa</Label>
        <SelectField
            id="form-company"
            v-model="companyId"
            name="id_company"
            :options="companyOptions"
        />
        <InputError :message="errors.id_company" />
    </div>

    <div class="grid gap-2">
        <Label for="form-name">Nombre</Label>
        <Input
            id="form-name"
            name="name"
            :default-value="form?.name"
            required
        />
        <InputError :message="errors.name" />
    </div>

    <div class="grid gap-2">
        <Label>Descripción (la ve quien llena el formulario)</Label>
        <RichTextEditor
            v-model="description"
            name="description"
            placeholder="Explica para qué es el formulario..."
        />
        <InputError :message="errors.description" />
    </div>

    <div class="grid gap-2">
        <Label for="form-type">¿Quién puede llenarlo?</Label>
        <select
            id="form-type"
            v-model="type"
            name="type"
            class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm dark:bg-input/30"
        >
            <option
                v-for="option in formTypes"
                :key="option.value"
                :value="option.value"
            >
                {{ option.label }}
            </option>
        </select>
        <InputError :message="errors.type" />
    </div>

    <div v-if="type === 'closed'" class="grid gap-2">
        <Label>Personas que pueden llenarlo</Label>
        <MultiSelect
            v-model="users"
            name="users"
            :options="people"
            placeholder="Elegir personas"
        />
        <InputError :message="errors['users.0']" />
    </div>

    <div class="grid gap-2">
        <Label for="form-task-base">Nombre base de la tarea</Label>
        <Input
            id="form-task-base"
            name="task_name_base"
            :default-value="form?.task_name_base"
            required
        />
        <p class="text-xs text-muted-foreground">
            Cada envío crea una tarea llamada "Base:respuesta1",
            "Base:respuesta2"… (la respuesta sale del campo "Nombre de la
            tarea", si lo agregas).
        </p>
        <InputError :message="errors.task_name_base" />
    </div>

    <div class="grid gap-2">
        <Label for="form-group">Grupo donde se crea la tarea</Label>
        <SelectField
            id="form-group"
            v-model="groupId"
            name="id_group"
            :options="groups"
            placeholder="Elegir grupo"
        />
        <InputError :message="errors.id_group" />
    </div>

    <div class="grid gap-2">
        <Label for="form-status">Estado inicial de la tarea</Label>
        <SelectField
            id="form-status"
            v-model="statusId"
            name="id_status"
            :options="statuses"
            placeholder="Elegir estado"
        />
        <InputError :message="errors.id_status" />
    </div>
</template>
