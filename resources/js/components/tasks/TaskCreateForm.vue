<script setup lang="ts">
/**
 * Crear tarea (bloque 0.1), dentro de la ventana FormDialog:
 * 1) título grande en negrita, 2) descripción con formato, luego el resto.
 * Las imágenes dentro de la descripción se pueden poner cuando la tarea ya existe
 * (en el detalle); al crear, los archivos se suben después en el detalle.
 */
import { Form } from '@inertiajs/vue3';
import { defineAsyncComponent, computed, ref } from 'vue';
import TaskController from '@/actions/App/Http/Controllers/TaskController';
import MultiSelect from '@/components/common/MultiSelect.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import type { AreaRow, SelectOption, StatusRow, TaskPriority } from '@/types';

// El editor (TipTap) es pesado: se descarga solo cuando se necesita.
const RichTextEditor = defineAsyncComponent(
    () => import('@/components/editor/RichTextEditor.vue'),
);

const props = defineProps<{
    projectId: number;
    /** Grupo y estado ya elegidos (ej. "+" sobre un grupo o una sección de estado). */
    defaultGroupId: number | null;
    defaultStatusId: number | null;
    statuses: StatusRow[];
    areas: AreaRow[];
    priorities: { value: TaskPriority; label: string }[];
    memberOptions: SelectOption[];
    teamOptions: SelectOption[];
    taskOptions: SelectOption[];
}>();

const emit = defineEmits<{ saved: [] }>();

const description = ref('');
const groups = ref<number[]>(
    props.defaultGroupId ? [props.defaultGroupId] : [],
);
const watchers = ref<number[]>([]);
const teams = ref<number[]>([]);
const dependencies = ref<number[]>([]);

// Los sprints cerrados no se ofrecen como destino de una tarea nueva.
const groupOptions = computed(() =>
    props.areas.flatMap((area) => {
        const current = area.type === 'sprint' ? area.groups[0]?.id : null;

        return area.groups
            .filter((group) => area.type !== 'sprint' || group.id === current)
            .map((group) => ({
                value: group.id,
                label: `${area.name} / ${group.name}`,
            }));
    }),
);

const fieldClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm dark:bg-input/30';
</script>

<template>
    <Form
        v-bind="TaskController.store.form(projectId)"
        class="flex flex-col gap-4"
        v-slot="{ errors, processing }"
        @success="emit('saved')"
    >
        <div class="grid gap-1">
            <input
                name="name"
                required
                v-focus
                aria-label="Título de la tarea"
                placeholder="Título de la tarea"
                class="w-full border-0 bg-transparent px-0 text-2xl font-bold outline-none placeholder:text-muted-foreground/60"
            />
            <InputError :message="errors.name" />
        </div>

        <div class="grid gap-2">
            <Label>Descripción</Label>
            <RichTextEditor v-model="description" name="description" />
            <p class="text-xs text-muted-foreground">
                Las imágenes dentro del texto se agregan cuando la tarea ya está
                creada.
            </p>
            <InputError :message="errors.description" />
        </div>

        <div class="grid items-start gap-4 sm:grid-cols-3">
            <div class="grid gap-2">
                <Label for="task-status">Estado</Label>
                <select id="task-status" name="id_status" :class="fieldClass">
                    <option
                        v-for="status in statuses"
                        :key="status.id"
                        :value="status.id"
                        :selected="
                            status.id === (defaultStatusId ?? statuses[0]?.id)
                        "
                    >
                        {{ status.name }}
                    </option>
                </select>
                <InputError :message="errors.id_status" />
            </div>
            <div class="grid gap-2">
                <Label for="task-priority">Prioridad</Label>
                <select id="task-priority" name="priority" :class="fieldClass">
                    <option
                        v-for="priority in priorities"
                        :key="priority.value"
                        :value="priority.value"
                        :selected="priority.value === 'normal'"
                    >
                        {{ priority.label }}
                    </option>
                </select>
                <InputError :message="errors.priority" />
            </div>
            <div class="grid gap-2">
                <Label for="task-responsible">Responsable</Label>
                <select
                    id="task-responsible"
                    name="id_responsible"
                    :class="fieldClass"
                >
                    <option value="">Sin responsable</option>
                    <option
                        v-for="member in memberOptions"
                        :key="member.value"
                        :value="member.value"
                    >
                        {{ member.label }}
                    </option>
                </select>
                <InputError :message="errors.id_responsible" />
            </div>
        </div>

        <div class="grid items-start gap-4 sm:grid-cols-3">
            <div class="grid gap-2">
                <Label for="task-start">Inicio</Label>
                <input
                    id="task-start"
                    type="date"
                    name="start_date"
                    :class="fieldClass"
                />
                <InputError :message="errors.start_date" />
            </div>
            <div class="grid gap-2">
                <Label for="task-end">Entrega</Label>
                <input
                    id="task-end"
                    type="date"
                    name="end_date"
                    :class="fieldClass"
                />
                <InputError :message="errors.end_date" />
            </div>
            <div class="grid gap-2">
                <Label for="task-hours">Horas</Label>
                <input
                    id="task-hours"
                    type="number"
                    min="0"
                    name="hours"
                    :class="fieldClass"
                />
                <InputError :message="errors.hours" />
            </div>
        </div>

        <div class="grid items-start gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label>Grupos</Label>
                <MultiSelect
                    v-model="groups"
                    name="groups"
                    :options="groupOptions"
                    placeholder="Elegir grupos"
                />
                <InputError :message="errors.groups ?? errors['groups.0']" />
            </div>
            <div class="grid gap-2">
                <Label>Personas vinculadas</Label>
                <MultiSelect
                    v-model="watchers"
                    name="watchers"
                    :options="memberOptions"
                    placeholder="Elegir personas"
                    empty-text="Solo personas de los teams del proyecto."
                />
                <InputError :message="errors['watchers.0']" />
            </div>
            <div class="grid gap-2">
                <Label>Teams</Label>
                <MultiSelect
                    v-model="teams"
                    name="teams"
                    :options="teamOptions"
                    avatar-kind="team"
                    placeholder="Elegir teams"
                />
                <InputError :message="errors['teams.0']" />
            </div>
            <div class="grid gap-2">
                <Label>Depende de</Label>
                <MultiSelect
                    v-model="dependencies"
                    name="dependencies"
                    :options="taskOptions"
                    placeholder="Elegir tareas"
                />
                <InputError
                    :message="errors.dependencies ?? errors['dependencies.0']"
                />
            </div>
        </div>

        <p class="text-xs text-muted-foreground">
            Responsable y personas vinculadas: solo gente de los teams del
            proyecto.
        </p>

        <Button type="submit" :disabled="processing">Crear tarea</Button>
    </Form>
</template>
