<script setup lang="ts">
/**
 * Vista lista: tareas agrupadas por estado (como ClickUp). Clic en una tarea = editar.
 */
import { computed } from 'vue';
import TaskCard from '@/components/tasks/TaskCard.vue';
import type { StatusRow, TaskPriority, TaskRow } from '@/types';

const props = defineProps<{
    tasks: TaskRow[];
    statuses: StatusRow[];
    priorityLabel: (priority: TaskPriority) => string;
}>();

defineEmits<{ open: [task: TaskRow] }>();

const sections = computed(() =>
    props.statuses
        .map((status) => ({
            status,
            tasks: props.tasks.filter((task) => task.id_status === status.id),
        }))
        .filter((section) => section.tasks.length > 0),
);
</script>

<template>
    <div class="flex flex-col gap-4">
        <p
            v-if="sections.length === 0"
            class="rounded-xl border p-8 text-center text-sm text-muted-foreground"
        >
            No hay tareas con estos filtros.
        </p>
        <section
            v-for="section in sections"
            :key="section.status.id"
            class="flex flex-col gap-2"
        >
            <h3 class="flex items-center gap-2 text-sm font-semibold">
                <span
                    class="size-2.5 rounded-full"
                    :style="{ backgroundColor: section.status.color }"
                />
                {{ section.status.name }}
                <span class="font-normal text-muted-foreground">{{
                    section.tasks.length
                }}</span>
            </h3>
            <ul class="divide-y rounded-xl border">
                <li v-for="task in section.tasks" :key="task.id">
                    <button
                        type="button"
                        class="w-full px-4 py-3 text-left hover:bg-muted/50"
                        @click="$emit('open', task)"
                    >
                        <TaskCard
                            :task="task"
                            :priority-label="priorityLabel"
                        />
                    </button>
                </li>
            </ul>
        </section>
    </div>
</template>
