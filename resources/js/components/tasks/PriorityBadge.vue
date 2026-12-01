<script setup lang="ts">
/**
 * Etiqueta de prioridad con color (como las banderas de ClickUp).
 */
import { Flag } from '@lucide/vue';
import type { TaskPriority } from '@/types';

defineProps<{
    priority: TaskPriority;
    label: string;
}>();

const colors: Record<TaskPriority, string> = {
    urgente: 'text-red-600',
    alta: 'text-amber-500',
    normal: 'text-sky-500',
    baja: 'text-muted-foreground',
    borrar: 'text-muted-foreground line-through',
};
</script>

<template>
    <span
        class="inline-flex items-center gap-1 text-xs"
        :class="colors[priority]"
    >
        <Flag class="size-3.5" />
        {{ label }}
    </span>
</template>
