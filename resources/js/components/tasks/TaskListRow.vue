<script setup lang="ts">
/**
 * Una fila de la lista de tareas con todos los campos editables en la misma línea
 * (guarda cada cambio al momento, sin aviso). Sin permiso de editar se ve solo lectura.
 * - Título: clic = abrir el detalle (ahí se renombra).
 * - Al inicio: agarradera, "Ver" (abre la tarea; ahí se edita) y "Crear subtarea".
 * - Subtareas: flecha para mostrarlas/ocultarlas y botón "+ subtarea" (solo tareas
 *   normales: las subtareas no tienen subtareas).
 * - Personas: responsable primero y vinculados después, solo avatares (TaskPeopleCell).
 * - Agarradera al inicio: arrastrar la fila para cambiar el orden o el estado (TaskList
 *   recibe el "drop" y llama a la ruta move). Borrar va al final de la fila.
 * - Filas alternadas (blanco / celeste) con "striped".
 */
import {
    ChevronDown,
    ChevronRight,
    CornerDownRight,
    Eye,
    GripVertical,
    ListPlus,
    Trash2,
} from '@lucide/vue';
import TaskController from '@/actions/App/Http/Controllers/TaskController';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
import DateRangePicker from '@/components/common/DateRangePicker.vue';
import StatusPicker from '@/components/tasks/StatusPicker.vue';
import { computed, ref, watch } from 'vue';
import EntityName from '@/components/common/EntityName.vue';
import MultiSelect from '@/components/common/MultiSelect.vue';
import PriorityBadge from '@/components/tasks/PriorityBadge.vue';
import PriorityPicker from '@/components/tasks/PriorityPicker.vue';
import TaskPeopleCell from '@/components/tasks/TaskPeopleCell.vue';
import { useMe } from '@/composables/useMe';
import { useTaskInlineEdit } from '@/composables/useTaskInlineEdit';
import { formatDate } from '@/lib/dates';
import type {
    SelectOption,
    StatusRow,
    TaskColumn,
    TaskPriority,
    TaskRow,
} from '@/types';

const props = defineProps<{
    task: TaskRow;
    projectId: number;
    columns: TaskColumn[];
    statuses: StatusRow[];
    priorities: { value: TaskPriority; label: string }[];
    memberOptions: SelectOption[];
    teamOptions: SelectOption[];
    taskOptions: SelectOption[];
    canEdit: boolean;
    canCreate: boolean;
    canDelete: boolean;
    /** Se puede arrastrar para mover (permiso de editar). */
    draggable: boolean;
    /** Fila celeste (alterna con blanco). */
    striped: boolean;
    /** Resalta la fila mientras se arrastra otra encima (se suelta antes de esta). */
    dropTarget: boolean;
    dragging: boolean;
    /** Nombre del sprint por id de sección (columna Sprint). */
    sprintNames: Map<number, string>;
    /** Sprints que se pueden elegir en la columna Sprint (los no cerrados). */
    sprintChoices: SelectOption[];
    /** 0 = tarea principal, 1 = subtarea, 2 = sub-subtarea... (fila indentada). */
    depth: number;
    subtaskCount: number;
    expanded: boolean;
}>();

const emit = defineEmits<{
    open: [task: TaskRow];
    openParent: [id: number];
    toggleSubtasks: [];
    addSubtask: [];
    dragStart: [task: TaskRow];
    dragEnd: [];
}>();

/** Arrastrar desde la agarradera: la imagen que se ve es toda la fila. */
function onDragStart(event: DragEvent): void {
    const row = (event.target as HTMLElement).closest('tr');

    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', String(props.task.id));

        if (row) {
            event.dataTransfer.setDragImage(row, 16, 16);
        }
    }

    emit('dragStart', props.task);
}

const { withMe } = useMe();
const { save } = useTaskInlineEdit(props.projectId, props.task.id);

// --- Listas (teams, dependencias): se guardan al cerrar el selector ---
const teams = ref<number[]>([...props.task.teams]);
const dependencies = ref<number[]>([...props.task.dependencies]);

// Al recargar la tarea (después de guardar) se toman los valores nuevos.
watch(
    () => props.task,
    (task) => {
        teams.value = [...task.teams];
        dependencies.value = [...task.dependencies];
    },
);

function saveList(
    field: 'teams' | 'dependencies',
    value: number[],
    current: number[],
): void {
    const same =
        value.length === current.length &&
        value.every((id) => current.includes(id));

    if (!same) {
        void save({ [field]: value });
    }
}

function saveInput(field: string, event: Event): void {
    const value = (event.target as HTMLInputElement | HTMLSelectElement).value;
    void save({ [field]: value === '' ? null : value });
}

const status = computed(() =>
    props.statuses.find((item) => item.id === props.task.id_status),
);
const priorityLabel = computed(
    () =>
        props.priorities.find((item) => item.value === props.task.priority)
            ?.label ?? props.task.priority,
);
const teamsById = computed(
    () => new Map(props.teamOptions.map((team) => [team.value, team] as const)),
);
const taskNames = computed(
    () =>
        new Map(
            props.taskOptions.map((task) => [task.value, task.label] as const),
        ),
);
const sprintsOfTask = computed(() =>
    props.task.groups
        .map((id) => props.sprintNames.get(id))
        .filter((name): name is string => Boolean(name)),
);
/** Sprint actual de la tarea (la primera sección que es sprint). */
const taskSprint = computed(
    () => props.task.groups.find((id) => props.sprintNames.has(id)) ?? null,
);
/** Opciones: los no cerrados y, si ya está en uno cerrado, también ese. */
const sprintSelectOptions = computed(() =>
    taskSprint.value === null ||
    props.sprintChoices.some((option) => option.value === taskSprint.value)
        ? props.sprintChoices
        : [
              {
                  value: taskSprint.value,
                  label: props.sprintNames.get(taskSprint.value) ?? '',
              },
              ...props.sprintChoices,
          ],
);

/** Cambia el sprint: quita las secciones de sprint y pone la elegida (vacío = sin sprint). */
function changeSprint(event: Event): void {
    const value = (event.target as HTMLSelectElement).value;
    const groups = props.task.groups.filter((id) => !props.sprintNames.has(id));

    void save({ groups: value === '' ? groups : [...groups, Number(value)] });
}

const dependencyOptions = computed(() =>
    props.taskOptions.filter((option) => option.value !== props.task.id),
);

const cellInput =
    'h-7 rounded-md border border-transparent bg-transparent px-1.5 text-sm hover:border-input focus:border-input focus:outline-none';
</script>

<template>
    <tr
        class="group/row hover:bg-muted/60"
        :class="{
            'bg-sky-50 dark:bg-sky-950/30': striped,
            'shadow-[inset_0_2px_0_0_var(--color-primary)]': dropTarget,
            'opacity-50': dragging,
        }"
    >
        <!-- Agarradera para mover (orden o estado), y al lado "Ver" y "Crear subtarea". -->
        <td class="py-1 pr-0 pl-1 align-middle whitespace-nowrap">
            <span class="flex items-center gap-0.5">
                <span
                    v-if="draggable"
                    draggable="true"
                    class="flex cursor-grab rounded p-0.5 text-muted-foreground/60 hover:bg-muted hover:text-foreground active:cursor-grabbing"
                    aria-label="Arrastrar para mover"
                    title="Arrastrar para mover"
                    @dragstart="onDragStart"
                    @dragend="emit('dragEnd')"
                >
                    <GripVertical class="size-4" />
                </span>
                <span v-else class="w-5" />
                <!-- Ver: abre la tarea (ahí se edita). Ver y Crear subtarea se ven siempre. -->
                <button
                    type="button"
                    class="rounded p-1 text-muted-foreground hover:bg-muted hover:text-foreground"
                    aria-label="Ver tarea"
                    title="Ver tarea"
                    @click="emit('open', task)"
                >
                    <Eye class="size-3.5" />
                </button>
                <button
                    v-if="canCreate"
                    type="button"
                    class="rounded p-1 text-muted-foreground hover:bg-muted hover:text-foreground"
                    aria-label="Crear subtarea"
                    title="Crear subtarea"
                    @click="emit('addSubtask')"
                >
                    <ListPlus class="size-3.5" />
                </button>
                <span v-else class="w-[1.375rem]" />
            </span>
        </td>
        <td
            v-for="column in columns"
            :key="column"
            class="px-2 py-1 align-middle"
            :class="{
                'w-1/4': column === 'name',
                'whitespace-nowrap': column !== 'name',
            }"
        >
            <!-- Título: la columna más ancha (~1/4 de la tabla). Ancho fijo para que los
                 nombres largos se corten con "…"; el title muestra el nombre completo. -->
            <div
                v-if="column === 'name'"
                class="flex w-[max(16rem,22vw)] items-center gap-1"
                :style="{ paddingLeft: `${depth * 1.25}rem` }"
            >
                <button
                    v-if="subtaskCount > 0"
                    type="button"
                    class="rounded p-0.5 text-muted-foreground hover:bg-muted"
                    :aria-label="
                        expanded ? 'Ocultar subtareas' : 'Ver subtareas'
                    "
                    @click="emit('toggleSubtasks')"
                >
                    <ChevronDown v-if="expanded" class="size-4" />
                    <ChevronRight v-else class="size-4" />
                </button>
                <span v-else class="w-5 shrink-0" />

                <button
                    type="button"
                    class="min-w-0 truncate text-left font-medium hover:underline"
                    :title="task.name"
                    @click="emit('open', task)"
                >
                    {{ task.name }}
                </button>
                <!-- Subtarea: enlace a su tarea principal. -->
                <button
                    v-if="
                        task.id_parent !== null && taskNames.get(task.id_parent)
                    "
                    type="button"
                    class="flex min-w-0 shrink items-center gap-0.5 truncate text-xs text-muted-foreground hover:text-primary hover:underline"
                    :title="`Subtarea de: ${taskNames.get(task.id_parent)}`"
                    @click="emit('openParent', task.id_parent)"
                >
                    <CornerDownRight class="size-3 shrink-0" />
                    <span class="truncate">{{
                        taskNames.get(task.id_parent)
                    }}</span>
                </button>
                <span
                    v-if="subtaskCount > 0"
                    class="shrink-0 text-xs text-muted-foreground"
                    :title="`${subtaskCount} subtarea(s)`"
                    >{{ subtaskCount }}</span
                >
            </div>

            <!-- Estado -->
            <template v-else-if="column === 'status'">
                <StatusPicker
                    v-if="canEdit"
                    :model-value="task.id_status"
                    :statuses="statuses"
                    ghost
                    @change="(value) => save({ id_status: value })"
                />
                <span v-else class="flex items-center gap-1.5">
                    <span
                        class="size-2 shrink-0 rounded-full"
                        :style="{ backgroundColor: status?.color }"
                    />
                    {{ status?.name }}
                </span>
            </template>

            <!-- Prioridad (bandera de color) -->
            <template v-else-if="column === 'priority'">
                <PriorityPicker
                    v-if="canEdit"
                    :model-value="task.priority"
                    :priorities="priorities"
                    ghost
                    @change="(value) => save({ priority: value })"
                />
                <PriorityBadge
                    v-else
                    :priority="task.priority"
                    :label="priorityLabel"
                />
            </template>

            <!-- Personas: responsable y vinculados, solo avatares -->
            <TaskPeopleCell
                v-else-if="column === 'responsible'"
                :responsible="task.responsible"
                :watchers="task.watchers"
                :member-options="memberOptions"
                :can-edit="canEdit"
                @save="save"
            />

            <!-- Fechas -->
            <template
                v-else-if="column === 'start_date' || column === 'end_date'"
            >
                <!-- Las dos columnas abren el mismo calendario de inicio y cierre. -->
                <DateRangePicker
                    v-if="canEdit"
                    :start="task.start_date"
                    :end="task.end_date"
                    :show="column === 'start_date' ? 'start' : 'end'"
                    ghost
                    @change="save"
                />
                <span v-else>{{ formatDate(task[column]) || '—' }}</span>
            </template>

            <!-- Tiempo para terminar (horas) -->
            <template v-else-if="column === 'hours'">
                <input
                    v-if="canEdit"
                    type="number"
                    min="0"
                    :class="[cellInput, 'w-20']"
                    :value="task.hours ?? ''"
                    placeholder="—"
                    aria-label="Tiempo para terminar (horas)"
                    @change="saveInput('hours', $event)"
                />
                <span v-else>{{ task.hours ?? '—' }}</span>
            </template>

            <!-- Teams -->
            <template v-else-if="column === 'teams'">
                <MultiSelect
                    v-if="canEdit"
                    v-model="teams"
                    ghost
                    :options="teamOptions"
                    avatar-kind="team"
                    placeholder="—"
                    class="min-w-36"
                    @close="saveList('teams', teams, task.teams)"
                />
                <span v-else class="flex gap-2">
                    <template v-for="id in task.teams" :key="id">
                        <EntityName
                            v-if="teamsById.get(id)"
                            kind="team"
                            :name="teamsById.get(id)!.label"
                            :avatar="teamsById.get(id)!.avatar"
                        />
                    </template>
                </span>
            </template>

            <!-- Depende de -->
            <template v-else-if="column === 'dependencies'">
                <MultiSelect
                    v-if="canEdit"
                    v-model="dependencies"
                    ghost
                    :options="dependencyOptions"
                    placeholder="—"
                    class="min-w-36"
                    @close="
                        saveList(
                            'dependencies',
                            dependencies,
                            task.dependencies,
                        )
                    "
                />
                <span v-else>{{
                    task.dependencies
                        .map((id) => taskNames.get(id))
                        .filter(Boolean)
                        .join(', ') || '—'
                }}</span>
            </template>

            <!-- Sprint: se elige el sprint de la tarea (los no cerrados). -->
            <select
                v-else-if="column === 'sprint' && canEdit"
                :class="[cellInput, 'w-full']"
                :value="taskSprint ?? ''"
                aria-label="Sprint"
                @change="changeSprint"
            >
                <option value="">Sin sprint</option>
                <option
                    v-for="option in sprintSelectOptions"
                    :key="option.value"
                    :value="option.value"
                >
                    {{ option.label }}
                </option>
            </select>
            <span
                v-else-if="column === 'sprint'"
                class="text-sm"
                :class="{ 'text-muted-foreground': !sprintsOfTask.length }"
                >{{ sprintsOfTask.join(', ') || '—' }}</span
            >

            <!-- Creador (solo lectura) -->
            <span v-else-if="column === 'creator'">{{
                task.creator
                    ? withMe(task.creator.full_name, task.creator.id)
                    : '—'
            }}</span>
        </td>
        <!-- Borrar: al final de toda la fila. -->
        <td class="w-8 px-1 py-1 text-right align-middle">
            <ConfirmDelete
                v-if="canDelete"
                :action="TaskController.destroy([projectId, task.id])"
                title="¿Eliminar esta tarea?"
                :description="
                    subtaskCount > 0
                        ? 'También se eliminan sus subtareas.'
                        : undefined
                "
            >
                <button
                    type="button"
                    class="rounded p-1 text-muted-foreground opacity-0 group-focus-within/row:opacity-100 group-hover/row:opacity-100 hover:bg-muted hover:text-destructive"
                    aria-label="Eliminar tarea"
                    title="Eliminar tarea"
                >
                    <Trash2 class="size-3.5" />
                </button>
            </ConfirmDelete>
        </td>
    </tr>
</template>
