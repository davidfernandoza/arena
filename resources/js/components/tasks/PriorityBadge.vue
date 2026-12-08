<script setup lang="ts">
/**
 * Prioridad con su bandera de color (como ClickUp): urgente roja, alta naranja,
 * normal azul, baja gris. Con iconOnly se ve solo la bandera (title con el nombre).
 */
import { Flag } from '@lucide/vue';
import type { TaskPriority } from '@/types';

withDefaults(
    defineProps<{
        priority: TaskPriority;
        label: string;
        iconOnly?: boolean;
    }>(),
    { iconOnly: false },
);
</script>

<script lang="ts">
/** Color de la bandera de cada prioridad (también lo usa PriorityPicker). */
export const priorityColors: Record<TaskPriority, string> = {
    urgente: 'text-red-600',
    alta: 'text-orange-500',
    normal: 'text-sky-500',
    baja: 'text-slate-400',
    borrar: 'text-slate-300',
};
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 text-xs whitespace-nowrap"
        :title="label"
    >
        <Flag
            class="size-3.5 shrink-0 fill-current"
            :class="priorityColors[priority]"
        />
        <span
            v-if="!iconOnly"
            :class="{ 'line-through': priority === 'borrar' }"
            >{{ label }}</span
        >
    </span>
</template>
