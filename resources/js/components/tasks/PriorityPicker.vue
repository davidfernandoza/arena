<script setup lang="ts">
/**
 * Selector de prioridad con banderas de color. Se usa al crear (con name, envía un input
 * oculto), en el detalle y en la fila de la lista (edición en la misma línea).
 */
import { Check } from '@lucide/vue';
import { computed, ref } from 'vue';
import PriorityBadge from '@/components/tasks/PriorityBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import type { TaskPriority } from '@/types';

const props = withDefaults(
    defineProps<{
        priorities: { value: TaskPriority; label: string }[];
        /** Nombre del input oculto (formularios). */
        name?: string;
        id?: string;
        /** Botón sin borde (detalle y lista). */
        ghost?: boolean;
    }>(),
    { name: undefined, id: undefined, ghost: false },
);

const value = defineModel<TaskPriority>({ default: 'normal' });
const emit = defineEmits<{ change: [value: TaskPriority] }>();
const open = ref(false);

const label = computed(
    () =>
        props.priorities.find((priority) => priority.value === value.value)
            ?.label ?? value.value,
);

function choose(priority: TaskPriority): void {
    open.value = false;

    if (priority !== value.value) {
        value.value = priority;
        emit('change', priority);
    }
}
</script>

<template>
    <input v-if="name" type="hidden" :name="name" :value="value" />
    <Popover v-model:open="open">
        <PopoverTrigger as-child>
            <Button
                :id="id"
                type="button"
                :variant="ghost ? 'ghost' : 'outline'"
                :size="ghost ? 'sm' : 'default'"
                class="justify-start font-normal"
                :class="ghost ? 'h-7 px-2' : 'w-full'"
                aria-label="Prioridad"
                @click.stop
            >
                <PriorityBadge :priority="value" :label="label" />
            </Button>
        </PopoverTrigger>
        <PopoverContent class="w-44 p-1" align="start" @click.stop>
            <button
                v-for="priority in priorities"
                :key="priority.value"
                type="button"
                class="flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-sm hover:bg-muted"
                @click="choose(priority.value)"
            >
                <PriorityBadge
                    :priority="priority.value"
                    :label="priority.label"
                    class="text-sm"
                />
                <Check v-if="priority.value === value" class="ml-auto size-4" />
            </button>
        </PopoverContent>
    </Popover>
</template>
