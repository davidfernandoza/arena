<script setup lang="ts">
/**
 * Selector de fecha de inicio y de cierre en el mismo calendario.
 *
 * - Primer clic = fecha de inicio; segundo clic = fecha de cierre (el mismo día o uno
 *   después: los días anteriores al inicio quedan bloqueados mientras se elige).
 * - Al elegir el cierre emite "change" con las dos fechas (YYYY-MM-DD) y se cierra.
 * - "Quitar fechas" las deja vacías.
 * - Con startName/endName envía inputs ocultos (formulario de crear tarea).
 * - show: qué muestra el botón ('start', 'end' o 'both'); en la lista hay una columna para
 *   cada fecha y ambas abren este mismo calendario.
 *
 * Lo usan TaskListRow, TaskDetail y TaskCreateForm.
 */
import { CalendarDate, parseDate } from '@internationalized/date';
import type { DateValue } from '@internationalized/date';
import { CalendarDays, ChevronLeft, ChevronRight } from '@lucide/vue';
import {
    RangeCalendarCell,
    RangeCalendarCellTrigger,
    RangeCalendarGrid,
    RangeCalendarGridBody,
    RangeCalendarGridHead,
    RangeCalendarGridRow,
    RangeCalendarHeadCell,
    RangeCalendarHeader,
    RangeCalendarHeading,
    RangeCalendarNext,
    RangeCalendarPrev,
    RangeCalendarRoot,
} from 'reka-ui';
import type { DateRange } from 'reka-ui';
import { computed, ref, shallowRef, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { formatDate } from '@/lib/dates';

const props = withDefaults(
    defineProps<{
        start: string | null;
        end: string | null;
        show?: 'start' | 'end' | 'both';
        startName?: string;
        endName?: string;
        id?: string;
        /** Botón sin borde (lista y detalle). */
        ghost?: boolean;
        disabled?: boolean;
    }>(),
    {
        show: 'both',
        startName: undefined,
        endName: undefined,
        id: undefined,
        ghost: false,
        disabled: false,
    },
);

const emit = defineEmits<{
    change: [value: { start_date: string | null; end_date: string | null }];
}>();

const open = ref(false);
// Valores locales (sirven también para los inputs ocultos del formulario).
const startValue = ref<string | null>(props.start);
const endValue = ref<string | null>(props.end);

watch(
    () => [props.start, props.end],
    ([start, end]) => {
        startValue.value = start ?? null;
        endValue.value = end ?? null;
    },
);

const toDate = (value: string | null): CalendarDate | undefined => {
    try {
        return value ? parseDate(value) : undefined;
    } catch {
        return undefined;
    }
};

const range = shallowRef<DateRange>({
    start: toDate(startValue.value),
    end: toDate(endValue.value),
});
/** Inicio recién elegido, esperando el cierre. */
const pendingStart = shallowRef<DateValue | null>(null);

watch(open, (isOpen) => {
    if (isOpen) {
        range.value = {
            start: toDate(startValue.value),
            end: toDate(endValue.value),
        };
        pendingStart.value = null;
    }
});

/** Mientras se elige el cierre, no se puede antes del inicio. */
const isDateDisabled = (date: DateValue): boolean =>
    pendingStart.value !== null && date.compare(pendingStart.value) < 0;

function onStart(date: DateValue | undefined): void {
    pendingStart.value = date ?? null;
}

function onComplete(value: DateRange): void {
    if (!value.start || !value.end) {
        return;
    }

    pendingStart.value = null;
    commit(value.start.toString(), value.end.toString());
}

function clear(): void {
    commit(null, null);
}

function commit(start: string | null, end: string | null): void {
    open.value = false;

    if (start === startValue.value && end === endValue.value) {
        return;
    }

    startValue.value = start;
    endValue.value = end;
    emit('change', { start_date: start, end_date: end });
}

const label = computed(() => {
    const start = formatDate(startValue.value);
    const end = formatDate(endValue.value);

    if (props.show === 'start') {
        return start || '—';
    }

    if (props.show === 'end') {
        return end || '—';
    }

    return start || end ? `${start || '—'} → ${end || '—'}` : 'Sin fechas';
});
</script>

<template>
    <input
        v-if="startName"
        type="hidden"
        :name="startName"
        :value="startValue ?? ''"
    />
    <input
        v-if="endName"
        type="hidden"
        :name="endName"
        :value="endValue ?? ''"
    />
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
                aria-label="Fechas de inicio y cierre"
                @click.stop
            >
                <CalendarDays class="size-3.5 text-muted-foreground" />
                {{ label }}
            </Button>
        </PopoverTrigger>
        <PopoverContent class="w-auto p-3" align="start" @click.stop>
            <p class="mb-2 text-xs text-muted-foreground">
                {{
                    pendingStart
                        ? 'Ahora elige la fecha de cierre (el mismo día o después).'
                        : 'Elige la fecha de inicio y luego la de cierre.'
                }}
            </p>
            <RangeCalendarRoot
                v-slot="{ grid, weekDays }"
                v-model="range"
                locale="es"
                :week-starts-on="1"
                :is-date-disabled="isDateDisabled"
                fixed-weeks
                @update:start-value="onStart"
                @update:valid-model-value="onComplete"
            >
                <RangeCalendarHeader
                    class="mb-2 flex items-center justify-between"
                >
                    <RangeCalendarPrev
                        class="rounded-md p-1 hover:bg-muted"
                        aria-label="Mes anterior"
                    >
                        <ChevronLeft class="size-4" />
                    </RangeCalendarPrev>
                    <RangeCalendarHeading
                        class="text-sm font-medium capitalize"
                    />
                    <RangeCalendarNext
                        class="rounded-md p-1 hover:bg-muted"
                        aria-label="Mes siguiente"
                    >
                        <ChevronRight class="size-4" />
                    </RangeCalendarNext>
                </RangeCalendarHeader>
                <RangeCalendarGrid
                    v-for="month in grid"
                    :key="month.value.toString()"
                    class="w-full border-collapse"
                >
                    <RangeCalendarGridHead>
                        <RangeCalendarGridRow class="flex">
                            <RangeCalendarHeadCell
                                v-for="day in weekDays"
                                :key="day"
                                class="w-8 text-xs font-normal text-muted-foreground"
                            >
                                {{ day }}
                            </RangeCalendarHeadCell>
                        </RangeCalendarGridRow>
                    </RangeCalendarGridHead>
                    <RangeCalendarGridBody>
                        <RangeCalendarGridRow
                            v-for="(weekDates, index) in month.rows"
                            :key="`week-${index}`"
                            class="mt-1 flex"
                        >
                            <RangeCalendarCell
                                v-for="weekDate in weekDates"
                                :key="weekDate.toString()"
                                :date="weekDate"
                                class="p-0 text-center text-sm"
                            >
                                <RangeCalendarCellTrigger
                                    :day="weekDate"
                                    :month="month.value"
                                    class="flex size-8 items-center justify-center rounded-md hover:bg-muted data-[disabled]:pointer-events-none data-[disabled]:opacity-30 data-[highlighted]:bg-primary/15 data-[outside-view]:text-muted-foreground/50 data-[selected]:bg-primary/15 data-[selection-end]:bg-primary data-[selection-end]:text-primary-foreground data-[selection-start]:bg-primary data-[selection-start]:text-primary-foreground data-[today]:font-semibold data-[today]:underline"
                                />
                            </RangeCalendarCell>
                        </RangeCalendarGridRow>
                    </RangeCalendarGridBody>
                </RangeCalendarGrid>
            </RangeCalendarRoot>
            <div
                class="mt-2 flex items-center justify-between gap-2 border-t pt-2 text-xs text-muted-foreground"
            >
                <span
                    >{{ formatDate(startValue) || '—' }} →
                    {{ formatDate(endValue) || '—' }}</span
                >
                <Button
                    v-if="startValue || endValue"
                    type="button"
                    variant="ghost"
                    size="sm"
                    class="h-7"
                    @click="clear"
                    >Quitar fechas</Button
                >
            </div>
        </PopoverContent>
    </Popover>
</template>
