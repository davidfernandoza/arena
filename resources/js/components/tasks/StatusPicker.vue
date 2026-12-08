<script setup lang="ts">
/**
 * Selector de estado con el punto de color de cada estado (en el botón y en cada opción).
 * Se usa al crear (con name, envía un input oculto), en el detalle y en la fila de la
 * lista (edición en la misma línea). Mismo patrón que PriorityPicker.
 */
import { Check } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import type { StatusRow } from '@/types';

const props = withDefaults(
    defineProps<{
        statuses: StatusRow[];
        /** Nombre del input oculto (formularios). */
        name?: string;
        id?: string;
        /** Botón sin borde (detalle y lista). */
        ghost?: boolean;
        disabled?: boolean;
    }>(),
    { name: undefined, id: undefined, ghost: false, disabled: false },
);

const value = defineModel<number | null>({ default: null });
const emit = defineEmits<{ change: [value: number] }>();
const open = ref(false);

const current = computed(() =>
    props.statuses.find((status) => status.id === value.value),
);

function choose(statusId: number): void {
    open.value = false;

    if (statusId !== value.value) {
        value.value = statusId;
        emit('change', statusId);
    }
}
</script>

<template>
    <input v-if="name" type="hidden" :name="name" :value="value ?? ''" />
    <Popover v-model:open="open">
        <PopoverTrigger as-child>
            <Button
                :id="id"
                type="button"
                :variant="ghost ? 'ghost' : 'outline'"
                :size="ghost ? 'sm' : 'default'"
                class="justify-start gap-1.5 font-normal"
                :class="ghost ? 'h-7 px-2' : 'w-full'"
                :disabled="disabled"
                aria-label="Estado"
                @click.stop
            >
                <span
                    class="size-2 shrink-0 rounded-full"
                    :style="{ backgroundColor: current?.color }"
                />
                {{ current?.name ?? '—' }}
            </Button>
        </PopoverTrigger>
        <PopoverContent class="w-48 p-1" align="start" @click.stop>
            <button
                v-for="status in statuses"
                :key="status.id"
                type="button"
                class="flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-sm hover:bg-muted"
                @click="choose(status.id)"
            >
                <span
                    class="size-2.5 shrink-0 rounded-full"
                    :style="{ backgroundColor: status.color }"
                />
                {{ status.name }}
                <Check v-if="status.id === value" class="ml-auto size-4" />
            </button>
        </PopoverContent>
    </Popover>
</template>
