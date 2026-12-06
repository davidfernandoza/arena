<script setup lang="ts">
/**
 * Menú "Columnas" de la lista de tareas (bloque 0.3): mostrar/ocultar columnas y
 * cambiar su orden con flechas subir/bajar. El título siempre se muestra.
 * Emite la nueva lista; la página la guarda en las preferencias de la persona.
 */
import { ArrowDown, ArrowUp, Columns3 } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { taskColumnLabels } from '@/components/tasks/taskColumns';
import type { TaskColumn } from '@/types';

const props = defineProps<{
    /** Columnas visibles, en orden. */
    columns: TaskColumn[];
    /** Todas las columnas posibles (orden por defecto). */
    allColumns: TaskColumn[];
}>();

const emit = defineEmits<{ change: [columns: TaskColumn[]] }>();

// Visibles primero (en su orden) y después las ocultas.
const rows = computed(() => [
    ...props.columns,
    ...props.allColumns.filter((column) => !props.columns.includes(column)),
]);

function toggle(column: TaskColumn): void {
    if (column === 'name') {
        return;
    }

    emit(
        'change',
        props.columns.includes(column)
            ? props.columns.filter((item) => item !== column)
            : [...props.columns, column],
    );
}

function move(column: TaskColumn, step: -1 | 1): void {
    const list = [...props.columns];
    const index = list.indexOf(column);
    const target = index + step;

    if (index < 0 || target < 0 || target >= list.length) {
        return;
    }

    [list[index], list[target]] = [list[target]!, list[index]!];
    emit('change', list);
}
</script>

<template>
    <Popover>
        <PopoverTrigger as-child>
            <Button variant="outline" size="sm"><Columns3 /> Columnas</Button>
        </PopoverTrigger>
        <PopoverContent align="end" class="w-64 p-2">
            <ul class="flex flex-col gap-0.5 text-sm">
                <li
                    v-for="column in rows"
                    :key="column"
                    class="flex items-center gap-2 rounded px-1 py-0.5 hover:bg-muted"
                >
                    <label class="flex flex-1 items-center gap-2">
                        <input
                            type="checkbox"
                            class="size-4 accent-primary"
                            :checked="columns.includes(column)"
                            :disabled="column === 'name'"
                            @change="toggle(column)"
                        />
                        {{ taskColumnLabels[column] }}
                    </label>
                    <template v-if="columns.includes(column)">
                        <button
                            type="button"
                            class="rounded p-0.5 text-muted-foreground hover:text-foreground disabled:opacity-30"
                            :aria-label="`Subir ${taskColumnLabels[column]}`"
                            :disabled="columns.indexOf(column) === 0"
                            @click="move(column, -1)"
                        >
                            <ArrowUp class="size-3.5" />
                        </button>
                        <button
                            type="button"
                            class="rounded p-0.5 text-muted-foreground hover:text-foreground disabled:opacity-30"
                            :aria-label="`Bajar ${taskColumnLabels[column]}`"
                            :disabled="
                                columns.indexOf(column) === columns.length - 1
                            "
                            @click="move(column, 1)"
                        >
                            <ArrowDown class="size-3.5" />
                        </button>
                    </template>
                </li>
            </ul>
        </PopoverContent>
    </Popover>
</template>
