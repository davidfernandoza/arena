<script setup lang="ts">
/**
 * Resumen de una tarea (se usa en la lista y en el tablero): nombre, prioridad,
 * fecha de entrega y responsables.
 */
import { CalendarDays } from '@lucide/vue';
import UserAvatar from '@/components/common/UserAvatar.vue';
import PriorityBadge from '@/components/tasks/PriorityBadge.vue';
import { formatDate } from '@/lib/dates';
import { useMe } from '@/composables/useMe';
import type { TaskPriority, TaskRow } from '@/types';

const { withMe } = useMe();

defineProps<{
    task: TaskRow;
    priorityLabel: (priority: TaskPriority) => string;
}>();
</script>

<template>
    <div class="flex min-w-0 flex-col gap-1">
        <span class="truncate font-medium">{{ task.name }}</span>
        <div
            class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground"
        >
            <PriorityBadge
                :priority="task.priority"
                :label="priorityLabel(task.priority)"
            />
            <span v-if="task.end_date" class="inline-flex items-center gap-1">
                <CalendarDays class="size-3.5" />
                {{ formatDate(task.end_date) }}
            </span>
            <span
                v-if="task.responsible"
                class="inline-flex min-w-0 items-center gap-1"
            >
                <UserAvatar :user="task.responsible" size="size-5" />
                <span class="truncate">{{
                    withMe(task.responsible.full_name, task.responsible.id)
                }}</span>
            </span>
        </div>
    </div>
</template>
