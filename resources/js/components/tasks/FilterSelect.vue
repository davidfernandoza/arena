<script setup lang="ts">
/**
 * Filtro de la barra de arriba de tareas (al lado del buscador) con lo visual de cada
 * opción: punto de color (estados), bandera (prioridades), avatar (personas) o nada.
 *
 * - La primera opción ("Todos los …") quita el filtro (emite null).
 * - Con muchas opciones muestra un buscador.
 * - Emite "change" con el valor elegido (o null).
 *
 * Lo usa pages/tasks/Index.vue.
 */
import { Check, ChevronDown } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import UserAvatar from '@/components/common/UserAvatar.vue';
import PriorityBadge from '@/components/tasks/PriorityBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import type { TaskPriority } from '@/types';

export type FilterOption = {
    value: string | number;
    label: string;
    /** Estados: color del punto. */
    color?: string;
    /** Prioridades: bandera de color. */
    priority?: TaskPriority;
    /** Personas: foto (o iniciales). */
    avatar?: string | null;
};

const props = withDefaults(
    defineProps<{
        options: FilterOption[];
        /** Valor actual (de la URL); vacío = sin filtro. */
        value?: string | number | null;
        allLabel: string;
        /** Nombre del filtro (accesibilidad). */
        label: string;
        kind?: 'status' | 'priority' | 'user' | 'plain';
    }>(),
    { value: null, kind: 'plain' },
);

const emit = defineEmits<{ change: [value: string | number | null] }>();
const open = ref(false);
const query = ref('');

watch(open, () => {
    query.value = '';
});

const selected = computed(() =>
    props.options.find(
        (option) =>
            props.value !== null &&
            props.value !== '' &&
            String(option.value) === String(props.value),
    ),
);

const visible = computed(() => {
    const text = query.value.trim().toLowerCase();

    return text === ''
        ? props.options
        : props.options.filter((option) =>
              option.label.toLowerCase().includes(text),
          );
});

function choose(value: string | number | null): void {
    open.value = false;
    emit('change', value);
}
</script>

<template>
    <Popover v-model:open="open">
        <PopoverTrigger as-child>
            <Button
                variant="outline"
                class="h-9 gap-1.5 px-2 font-normal"
                :class="{ 'border-primary/60 bg-primary/5': selected }"
                :aria-label="label"
            >
                <template v-if="selected">
                    <span
                        v-if="kind === 'status'"
                        class="size-2.5 shrink-0 rounded-full"
                        :style="{ backgroundColor: selected.color }"
                    />
                    <PriorityBadge
                        v-if="kind === 'priority' && selected.priority"
                        :priority="selected.priority"
                        :label="selected.label"
                        icon-only
                    />
                    <UserAvatar
                        v-if="kind === 'user'"
                        :user="{
                            full_name: selected.label,
                            avatar: selected.avatar,
                        }"
                        size="size-5"
                    />
                    <span class="max-w-40 truncate">{{ selected.label }}</span>
                </template>
                <span v-else class="text-muted-foreground">{{ allLabel }}</span>
                <ChevronDown class="size-3.5 text-muted-foreground" />
            </Button>
        </PopoverTrigger>
        <PopoverContent class="w-60 p-1" align="start">
            <input
                v-if="options.length > 8"
                v-model="query"
                type="search"
                placeholder="Buscar…"
                class="mb-1 h-8 w-full rounded-sm border border-input bg-transparent px-2 text-sm outline-none"
                :aria-label="`Buscar en ${label}`"
            />
            <div class="max-h-72 overflow-y-auto">
                <button
                    type="button"
                    class="flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-sm hover:bg-muted"
                    @click="choose(null)"
                >
                    <span class="text-muted-foreground">{{ allLabel }}</span>
                    <Check v-if="!selected" class="ml-auto size-4" />
                </button>
                <button
                    v-for="option in visible"
                    :key="option.value"
                    type="button"
                    class="flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-left text-sm hover:bg-muted"
                    @click="choose(option.value)"
                >
                    <span
                        v-if="kind === 'status'"
                        class="size-2.5 shrink-0 rounded-full"
                        :style="{ backgroundColor: option.color }"
                    />
                    <PriorityBadge
                        v-if="kind === 'priority' && option.priority"
                        :priority="option.priority"
                        :label="option.label"
                        icon-only
                    />
                    <UserAvatar
                        v-if="kind === 'user'"
                        :user="{
                            full_name: option.label,
                            avatar: option.avatar,
                        }"
                        size="size-5"
                    />
                    <span class="min-w-0 flex-1 truncate">{{
                        option.label
                    }}</span>
                    <Check
                        v-if="selected?.value === option.value"
                        class="size-4 shrink-0"
                    />
                </button>
                <p
                    v-if="!visible.length"
                    class="px-2 py-3 text-center text-xs text-muted-foreground"
                >
                    Sin resultados.
                </p>
            </div>
        </PopoverContent>
    </Popover>
</template>
