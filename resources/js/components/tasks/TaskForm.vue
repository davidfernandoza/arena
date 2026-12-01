<script setup lang="ts">
/**
 * Formulario para crear o editar una tarea (va dentro del panel lateral).
 */
import { Form } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import TaskController from '@/actions/App/Http/Controllers/TaskController';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
import MultiSelect from '@/components/common/MultiSelect.vue';
import SelectField from '@/components/common/SelectField.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { usePermissions } from '@/composables/usePermissions';
import type {
    AreaRow,
    SelectOption,
    StatusRow,
    TaskPriority,
    TaskRow,
} from '@/types';

const props = defineProps<{
    projectId: number;
    task: TaskRow | null;
    defaultGroupId: number | null;
    statuses: StatusRow[];
    areas: AreaRow[];
    priorities: { value: TaskPriority; label: string }[];
    userOptions: SelectOption[];
    teamOptions: SelectOption[];
    taskOptions: SelectOption[];
}>();

const emit = defineEmits<{ saved: []; deleted: [] }>();

const { can } = usePermissions();

const status = ref<number | null>(
    props.task?.id_status ?? props.statuses[0]?.id ?? null,
);
const groups = ref<number[]>(
    props.task?.groups ?? (props.defaultGroupId ? [props.defaultGroupId] : []),
);
const responsibles = ref<number[]>(
    props.task?.responsibles.map((user) => user.id) ?? [],
);
const watchers = ref<number[]>(
    props.task?.watchers.map((user) => user.id) ?? [],
);
const teams = ref<number[]>(props.task?.teams ?? []);
const dependencies = ref<number[]>(props.task?.dependencies ?? []);

const statusOptions = computed(() =>
    props.statuses.map((item) => ({ value: item.id, label: item.name })),
);
const groupOptions = computed(() =>
    props.areas.flatMap((area) =>
        area.groups.map((group) => ({
            value: group.id,
            label: `${area.name} / ${group.name}`,
        })),
    ),
);
const dependencyOptions = computed(() =>
    props.taskOptions.filter((option) => option.value !== props.task?.id),
);

const action = computed(() =>
    props.task
        ? TaskController.update.form([props.projectId, props.task.id])
        : TaskController.store.form(props.projectId),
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
            <Label for="task-name">Nombre</Label>
            <Input
                id="task-name"
                name="name"
                :default-value="task?.name"
                required
            />
            <InputError :message="errors.name" />
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div class="grid gap-2">
                <Label for="task-status">Estado</Label>
                <SelectField
                    id="task-status"
                    v-model="status"
                    name="id_status"
                    :options="statusOptions"
                />
                <InputError :message="errors.id_status" />
            </div>
            <div class="grid gap-2">
                <Label for="task-priority">Prioridad</Label>
                <select
                    id="task-priority"
                    name="priority"
                    class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm dark:bg-input/30"
                >
                    <option
                        v-for="priority in priorities"
                        :key="priority.value"
                        :value="priority.value"
                        :selected="
                            (task?.priority ?? 'normal') === priority.value
                        "
                    >
                        {{ priority.label }}
                    </option>
                </select>
                <InputError :message="errors.priority" />
            </div>
        </div>

        <div class="grid grid-cols-3 gap-4">
            <div class="grid gap-2">
                <Label for="task-start">Inicio</Label>
                <Input
                    id="task-start"
                    type="date"
                    name="start_date"
                    :default-value="task?.start_date ?? ''"
                />
                <InputError :message="errors.start_date" />
            </div>
            <div class="grid gap-2">
                <Label for="task-end">Entrega</Label>
                <Input
                    id="task-end"
                    type="date"
                    name="end_date"
                    :default-value="task?.end_date ?? ''"
                />
                <InputError :message="errors.end_date" />
            </div>
            <div class="grid gap-2">
                <Label for="task-hours">Horas</Label>
                <Input
                    id="task-hours"
                    type="number"
                    min="0"
                    name="hours"
                    :default-value="task?.hours ?? ''"
                />
                <InputError :message="errors.hours" />
            </div>
        </div>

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
            <Label>Responsables</Label>
            <MultiSelect
                v-model="responsibles"
                name="responsibles"
                :options="userOptions"
                placeholder="Elegir responsables"
            />
            <InputError :message="errors['responsibles.0']" />
        </div>

        <div class="grid gap-2">
            <Label>Personas vinculadas</Label>
            <MultiSelect
                v-model="watchers"
                name="watchers"
                :options="userOptions"
                placeholder="Elegir personas"
            />
            <p class="text-xs text-muted-foreground">
                Pueden ver la tarea aunque no estén en el team del proyecto.
            </p>
            <InputError :message="errors['watchers.0']" />
        </div>

        <div class="grid gap-2">
            <Label>Teams</Label>
            <MultiSelect
                v-model="teams"
                name="teams"
                :options="teamOptions"
                placeholder="Elegir teams"
            />
            <InputError :message="errors['teams.0']" />
        </div>

        <div class="grid gap-2">
            <Label>Depende de</Label>
            <MultiSelect
                v-model="dependencies"
                name="dependencies"
                :options="dependencyOptions"
                placeholder="Elegir tareas"
            />
            <InputError
                :message="errors.dependencies ?? errors['dependencies.0']"
            />
        </div>

        <div class="grid gap-2">
            <Label for="task-description">Descripción</Label>
            <Textarea
                id="task-description"
                name="description"
                rows="5"
                :default-value="task?.description ?? ''"
            />
            <InputError :message="errors.description" />
        </div>

        <p v-if="task?.creator" class="text-xs text-muted-foreground">
            Creada por {{ task.creator.full_name }}
        </p>

        <div class="flex gap-2">
            <Button type="submit" class="flex-1" :disabled="processing"
                >Guardar</Button
            >
            <ConfirmDelete
                v-if="task && can('tasks.delete')"
                :action="TaskController.destroy([projectId, task.id])"
                title="¿Eliminar esta tarea?"
                @deleted="emit('deleted')"
            >
                <Button
                    type="button"
                    variant="outline"
                    aria-label="Eliminar tarea"
                >
                    <Trash2 class="text-destructive" />
                </Button>
            </ConfirmDelete>
        </div>
    </Form>
</template>
