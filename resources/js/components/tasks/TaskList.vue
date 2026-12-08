<script setup lang="ts">
/**
 * Vista lista (bloque 0.3): una sección plegable (acordeón) por estado, en el orden
 * del proyecto y aunque esté vacía. Cada sección es una tabla con las columnas que
 * eligió la persona; todos los campos se editan en la misma línea (TaskListRow) y si no
 * caben hay scroll horizontal. El título es la columna más ancha.
 * - Subtareas: van indentadas debajo de su tarea (flecha para mostrarlas), hasta
 *   maxSubtaskDepth niveles (una subtarea puede tener subtareas). Debajo de las subtareas
 *   hay un campo indentado para crear otra con solo el título + Enter.
 * - Al final de cada estado, QuickTaskInput crea una tarea con solo el título + Enter.
 * - "+" del encabezado = formulario completo de nueva tarea en ese estado.
 * - Mover: se arrastra la fila por su agarradera. Soltar sobre una fila = queda antes de
 *   ella (en el estado de esa fila); soltar sobre un estado (encabezado o espacio vacío)
 *   = queda al final de ese estado. Usa la misma ruta "move" del tablero.
 * - Filas alternadas: blanco / celeste (las subtareas toman el color de su tarea).
 */
import { router } from '@inertiajs/vue3';
import { ChevronDown, ChevronRight, Plus } from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import TaskController from '@/actions/App/Http/Controllers/TaskController';
import QuickTaskInput from '@/components/tasks/QuickTaskInput.vue';
import { taskColumnLabels } from '@/components/tasks/taskColumns';
import TaskListRow from '@/components/tasks/TaskListRow.vue';
import type {
    SelectOption,
    StatusRow,
    TaskColumn,
    TaskPriority,
    TaskRow,
} from '@/types';

const props = defineProps<{
    tasks: TaskRow[];
    statuses: StatusRow[];
    columns: TaskColumn[];
    /** Ids de estados plegados. */
    collapsed: number[];
    priorities: { value: TaskPriority; label: string }[];
    memberOptions: SelectOption[];
    teamOptions: SelectOption[];
    taskOptions: SelectOption[];
    canCreate: boolean;
    canUpdate: boolean;
    canDelete: boolean;
    /** Niveles de subtareas permitidos debajo de la tarea principal. */
    maxSubtaskDepth: number;
    /** Nombre del sprint por id de sección (columna Sprint). */
    sprintNames: Map<number, string>;
    /** Sprints elegibles en la columna Sprint (no cerrados). */
    sprintChoices: SelectOption[];
    projectId: number;
    /** Sección de las tareas creadas con el campo rápido (null = no se puede crear rápido). */
    quickGroupId: number | null;
}>();

defineEmits<{
    open: [task: TaskRow];
    openId: [id: number];
    create: [statusId: number];
    toggle: [statusId: number];
}>();

type QuickInput = InstanceType<typeof QuickTaskInput>;

const loadedIds = computed(() => new Set(props.tasks.map((task) => task.id)));

// Subtareas agrupadas por su tarea padre.
const subtasksOf = computed(() => {
    const map = new Map<number, TaskRow[]>();

    for (const task of props.tasks) {
        if (task.id_parent !== null) {
            map.set(task.id_parent, [...(map.get(task.id_parent) ?? []), task]);
        }
    }

    return map;
});

const byId = computed(
    () => new Map(props.tasks.map((task) => [task.id, task] as const)),
);

/** Estado de la tarea principal (la de arriba de todo) de una subtarea. */
function rootStatusOf(task: TaskRow): number {
    let current = task;

    for (let i = 0; i < 10 && current.id_parent !== null; i++) {
        const parent = byId.value.get(current.id_parent);

        if (!parent) {
            break;
        }

        current = parent;
    }

    return current.id_status;
}

// En cada estado van:
// - las tareas principales de ese estado (con sus subtareas debajo, sea cual sea su estado);
// - una subtarea cuyo padre no está en la lista (por los filtros), como tarea normal;
// - una COPIA de cada subtarea de ese estado cuya tarea principal está en otro estado
//   (ej. subtarea cerrada de una tarea "Por hacer": sigue bajo su padre y además se ve en
//   "Cerrado").
// El número del encabezado cuenta todas las tareas y subtareas de ese estado.
const sections = computed(() =>
    props.statuses.map((status) => ({
        status,
        count: props.tasks.filter((task) => task.id_status === status.id)
            .length,
        tasks: props.tasks.filter(
            (task) =>
                task.id_status === status.id &&
                (task.id_parent === null ||
                    !loadedIds.value.has(task.id_parent) ||
                    rootStatusOf(task) !== status.id),
        ),
    })),
);

// --- Subtareas: abiertas y campo para crear ---
const expanded = ref<number[]>([]);
const subtaskInputs: Record<number, QuickInput> = {};

function setSubtaskInput(taskId: number, el: unknown): void {
    if (el) {
        subtaskInputs[taskId] = el as QuickInput;
    }
}

function toggleSubtasks(taskId: number): void {
    expanded.value = expanded.value.includes(taskId)
        ? expanded.value.filter((id) => id !== taskId)
        : [...expanded.value, taskId];
}

type ListRow = {
    key: string;
    kind: 'task' | 'add';
    /** Tarea de la fila (en "add", la tarea a la que se le agrega la subtarea). */
    task: TaskRow;
    depth: number;
    /** Franja celeste: la de su tarea principal. */
    stripe: boolean;
};

/**
 * Arma las filas de un estado: cada tarea y, si está abierta, sus subtareas (recursivo,
 * hasta maxSubtaskDepth niveles) seguidas del campo para crear otra subtarea.
 */
function rowsFor(tasks: TaskRow[]): ListRow[] {
    const rows: ListRow[] = [];

    // La clave lleva el camino: una subtarea puede verse como copia y bajo su padre.
    const walk = (
        task: TaskRow,
        depth: number,
        stripe: boolean,
        path = '',
    ): void => {
        const key = `${path}/${task.id}`;
        rows.push({ key: `t${key}`, kind: 'task', task, depth, stripe });

        if (!expanded.value.includes(task.id)) {
            return;
        }

        for (const child of subtasksOf.value.get(task.id) ?? []) {
            walk(child, depth + 1, stripe, key);
        }

        if (
            props.canCreate &&
            task.groups.length &&
            depth < props.maxSubtaskDepth
        ) {
            rows.push({
                key: `a${key}`,
                kind: 'add',
                task,
                depth: depth + 1,
                stripe,
            });
        }
    };

    tasks.forEach((task, index) => walk(task, 0, index % 2 === 1));

    return rows;
}

function addSubtask(taskId: number): void {
    if (!expanded.value.includes(taskId)) {
        expanded.value = [...expanded.value, taskId];
    }

    void nextTick(() => subtaskInputs[taskId]?.focus());
}

// --- Mover arrastrando (orden o estado) ---
const dragging = ref<TaskRow | null>(null);
const overTask = ref<number | null>(null);
const overStatus = ref<number | null>(null);

function resetDrag(): void {
    dragging.value = null;
    overTask.value = null;
    overStatus.value = null;
}

function dragOverTask(task: TaskRow): void {
    if (dragging.value) {
        overTask.value = task.id;
        overStatus.value = null;
    }
}

function dragOverStatus(statusId: number): void {
    if (dragging.value) {
        overStatus.value = statusId;
        overTask.value = null;
    }
}

/** Suelta la tarea: antes de beforeId (o al final) en el estado statusId. */
function drop(statusId: number, beforeId: number | null): void {
    const task = dragging.value;
    resetDrag();

    if (!task || task.id === beforeId) {
        return;
    }

    router.visit(TaskController.move([props.projectId, task.id]), {
        data: { id_status: statusId, before_id: beforeId },
        preserveScroll: true,
        preserveState: true,
    });
}
</script>

<template>
    <div class="flex flex-col gap-3">
        <section
            v-for="section in sections"
            :key="section.status.id"
            class="rounded-xl border"
            :class="{
                'ring-2 ring-primary':
                    overStatus === section.status.id && overTask === null,
            }"
            @dragover.prevent="dragOverStatus(section.status.id)"
            @drop.prevent="drop(section.status.id, null)"
        >
            <header class="flex items-center gap-2 px-3 py-2">
                <button
                    type="button"
                    class="flex flex-1 items-center gap-2 text-left text-sm font-semibold"
                    :aria-expanded="!collapsed.includes(section.status.id)"
                    @click="$emit('toggle', section.status.id)"
                >
                    <ChevronRight
                        v-if="collapsed.includes(section.status.id)"
                        class="size-4"
                    />
                    <ChevronDown v-else class="size-4" />
                    <span
                        class="size-2.5 rounded-full"
                        :style="{ backgroundColor: section.status.color }"
                    />
                    {{ section.status.name }}
                    <span class="font-normal text-muted-foreground">{{
                        section.count
                    }}</span>
                </button>
                <button
                    v-if="canCreate"
                    type="button"
                    class="rounded p-1 text-muted-foreground hover:bg-muted hover:text-foreground"
                    :aria-label="`Nueva tarea en ${section.status.name}`"
                    :title="`Nueva tarea en ${section.status.name}`"
                    @click="$emit('create', section.status.id)"
                >
                    <Plus class="size-4" />
                </button>
            </header>

            <div v-if="!collapsed.includes(section.status.id)" class="border-t">
                <!-- Si las columnas no caben, scroll horizontal. -->
                <!-- scroll-region: Inertia conserva el scroll horizontal al guardar. -->
                <div
                    v-if="section.tasks.length"
                    class="overflow-x-auto"
                    scroll-region
                >
                    <table class="w-full min-w-max text-sm">
                        <thead class="text-left text-xs text-muted-foreground">
                            <tr>
                                <!-- Agarradera, Ver y Crear subtarea -->
                                <th />
                                <th
                                    v-for="column in columns"
                                    :key="column"
                                    class="px-2 py-2 font-medium whitespace-nowrap"
                                    :class="{
                                        'w-1/4 pl-8': column === 'name',
                                    }"
                                >
                                    {{ taskColumnLabels[column] }}
                                </th>
                                <!-- Borrar -->
                                <th class="w-8" />
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <!-- Filas planas: tareas, sus subtareas (hasta maxSubtaskDepth niveles) y los campos para crear subtareas. -->
                            <template
                                v-for="row in rowsFor(section.tasks)"
                                :key="row.key"
                            >
                                <TaskListRow
                                    v-if="row.kind === 'task'"
                                    :task="row.task"
                                    :project-id="projectId"
                                    :columns="columns"
                                    :statuses="statuses"
                                    :priorities="priorities"
                                    :member-options="memberOptions"
                                    :team-options="teamOptions"
                                    :task-options="taskOptions"
                                    :sprint-names="sprintNames"
                                    :sprint-choices="sprintChoices"
                                    :can-edit="canUpdate"
                                    :can-create="
                                        canCreate && row.depth < maxSubtaskDepth
                                    "
                                    :can-delete="canDelete"
                                    :draggable="canUpdate"
                                    :striped="row.stripe"
                                    :drop-target="overTask === row.task.id"
                                    :dragging="dragging?.id === row.task.id"
                                    :depth="row.depth"
                                    :subtask-count="
                                        subtasksOf.get(row.task.id)?.length ?? 0
                                    "
                                    :expanded="expanded.includes(row.task.id)"
                                    @open="$emit('open', $event)"
                                    @open-parent="$emit('openId', $event)"
                                    @toggle-subtasks="
                                        toggleSubtasks(row.task.id)
                                    "
                                    @add-subtask="addSubtask(row.task.id)"
                                    @drag-start="dragging = $event"
                                    @drag-end="resetDrag"
                                    @dragover.prevent.stop="
                                        dragOverTask(row.task)
                                    "
                                    @drop.prevent.stop="
                                        drop(
                                            row.depth === 0
                                                ? section.status.id
                                                : row.task.id_status,
                                            row.task.id,
                                        )
                                    "
                                />
                                <!-- Campo indentado para crear otra subtarea. -->
                                <tr
                                    v-else
                                    :class="{
                                        'bg-sky-50 dark:bg-sky-950/30':
                                            row.stripe,
                                    }"
                                >
                                    <td
                                        :colspan="columns.length + 2"
                                        class="p-0"
                                    >
                                        <!-- Fijo a la izquierda: no depende del scroll horizontal. -->
                                        <QuickTaskInput
                                            :ref="
                                                (el) =>
                                                    setSubtaskInput(
                                                        row.task.id,
                                                        el,
                                                    )
                                            "
                                            :project-id="projectId"
                                            :status-id="row.task.id_status"
                                            :status-name="row.task.name"
                                            :group-ids="row.task.groups"
                                            :parent-id="row.task.id"
                                            placeholder="Agregar subtarea y presionar Enter"
                                            class="sticky left-0 w-[min(32rem,80vw)]"
                                            :style="{
                                                paddingLeft: `${3 + (row.depth - 1) * 1.5}rem`,
                                            }"
                                        />
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <p
                    v-else-if="!canCreate || quickGroupId === null"
                    class="px-3 py-3 text-sm text-muted-foreground"
                >
                    Sin tareas en este estado.
                </p>
                <!-- Crear rápido: solo el título y Enter (estilo ClickUp). -->
                <QuickTaskInput
                    v-if="canCreate && quickGroupId !== null"
                    :project-id="projectId"
                    :status-id="section.status.id"
                    :status-name="section.status.name"
                    :group-ids="[quickGroupId]"
                    :class="{ 'border-t': section.tasks.length }"
                />
            </div>
        </section>
    </div>
</template>
