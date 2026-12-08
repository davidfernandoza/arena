<script setup lang="ts">
/**
 * Vista tablero (kanban): una columna por estado, ordenadas por position.
 * Arrastrar una tarjeta:
 * - sobre otra tarjeta → queda justo antes de ella (sirve para reordenar en la misma columna);
 * - sobre el espacio libre de una columna → queda al final.
 * Al final de cada columna, QuickTaskInput crea una tarea con solo el título + Enter.
 */
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import TaskController from '@/actions/App/Http/Controllers/TaskController';
import QuickTaskInput from '@/components/tasks/QuickTaskInput.vue';
import TaskCard from '@/components/tasks/TaskCard.vue';
import type { StatusRow, TaskPriority, TaskRow } from '@/types';

const props = defineProps<{
    projectId: number;
    tasks: TaskRow[];
    statuses: StatusRow[];
    canUpdate: boolean;
    canCreate: boolean;
    /** Grupo de las tareas creadas con el campo rápido (null = no se puede crear rápido). */
    quickGroupId: number | null;
    priorityLabel: (priority: TaskPriority) => string;
}>();

defineEmits<{ open: [task: TaskRow] }>();

const dragging = ref<TaskRow | null>(null);
const overStatus = ref<number | null>(null);
const overTask = ref<number | null>(null);

const columns = computed(() =>
    props.statuses.map((status) => ({
        status,
        tasks: props.tasks.filter((task) => task.id_status === status.id),
    })),
);

function reset(): void {
    dragging.value = null;
    overStatus.value = null;
    overTask.value = null;
}

function drop(statusId: number, beforeId: number | null): void {
    const task = dragging.value;
    reset();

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
    <div class="flex gap-4 overflow-x-auto pb-2">
        <section
            v-for="column in columns"
            :key="column.status.id"
            class="flex min-h-40 w-72 shrink-0 flex-col gap-2 rounded-xl bg-muted/40 p-2"
            :class="{
                'ring-2 ring-primary':
                    overStatus === column.status.id && overTask === null,
            }"
            @dragover.prevent="overStatus = column.status.id"
            @dragleave.self="overStatus = null"
            @drop.prevent="drop(column.status.id, null)"
        >
            <h3 class="flex items-center gap-2 px-2 pt-1 text-sm font-semibold">
                <span
                    class="size-2.5 rounded-full"
                    :style="{ backgroundColor: column.status.color }"
                />
                {{ column.status.name }}
                <span class="font-normal text-muted-foreground">{{
                    column.tasks.length
                }}</span>
            </h3>
            <button
                v-for="task in column.tasks"
                :key="task.id"
                type="button"
                :draggable="canUpdate"
                class="rounded-lg border bg-background p-3 text-left shadow-xs hover:border-primary/40"
                :class="{
                    'border-t-4 border-t-primary':
                        overTask === task.id && dragging?.id !== task.id,
                    'opacity-50': dragging?.id === task.id,
                }"
                @dragstart="dragging = task"
                @dragend="reset"
                @dragover.prevent.stop="
                    overStatus = column.status.id;
                    overTask = task.id;
                "
                @dragleave="overTask = null"
                @drop.prevent.stop="drop(column.status.id, task.id)"
                @click="$emit('open', task)"
            >
                <TaskCard :task="task" :priority-label="priorityLabel" />
            </button>
            <!-- Crear rápido al final de la columna: solo el título y Enter. -->
            <QuickTaskInput
                v-if="canCreate && quickGroupId !== null"
                :project-id="projectId"
                :status-id="column.status.id"
                :status-name="column.status.name"
                :group-ids="[quickGroupId]"
            />
        </section>
    </div>
</template>
