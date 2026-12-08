<script setup lang="ts">
/**
 * "+" para crear un sprint nuevo eligiendo el día de inicio.
 *
 * - Pide el día de inicio (por defecto el día en que termina el sprint actual; sin sprint,
 *   hoy; no antes de que empezó el sprint actual).
 * - Muestra cómo queda: fin = inicio + días del sprint, y que el actual se cierra ese día.
 * - Pregunta el grupo de copia ("Copiar sus tareas a"), precargado con el por defecto del
 *   área; vacío = sin copia.
 * - Envía POST /projects/{project}/areas/{area}/sprints (AreaController::startSprint).
 *
 * Lo usan TaskAreasPanel (icono "+") y AreasPanel (botón "+ Sprint").
 */
import { Form } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import AreaController from '@/actions/App/Http/Controllers/AreaController';
import MultiSelect from '@/components/common/MultiSelect.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { formatDate } from '@/lib/dates';
import type { AreaRow, SelectOption } from '@/types';

const props = defineProps<{
    projectId: number;
    area: AreaRow;
    /** Grupos a los que se pueden copiar las tareas (secciones que no son sprints). */
    copyOptions: SelectOption[];
    /** Solo el icono "+" (panel de tareas). */
    compact?: boolean;
}>();

const open = ref(false);

/** Fecha local YYYY-MM-DD. */
const isoDate = (date: Date): string =>
    `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;

const start = ref(isoDate(new Date()));

/** Sprint actual: el de mayor número. */
const current = computed(
    () =>
        [...props.area.groups]
            .filter((group) => group.sprint_number !== null)
            .sort((a, b) => (b.sprint_number ?? 0) - (a.sprint_number ?? 0))[0],
);

const outGroups = ref<number[]>([]);

// Al abrir: inicio = día en que termina el sprint actual (sin sprint, hoy) y el grupo de
// copia por defecto del área (o, si no tiene, el del sprint actual).
watch(open, (isOpen) => {
    if (isOpen) {
        start.value =
            current.value?.end_date?.slice(0, 10) ?? isoDate(new Date());
        outGroups.value = props.area.id_copy_group
            ? [props.area.id_copy_group]
            : [...(current.value?.out_groups ?? [])];
    }
});

const end = computed(() => {
    const [year, month, day] = start.value.split('-').map(Number);

    if (!year || !month || !day) {
        return '';
    }

    return isoDate(
        new Date(year, month - 1, day + (props.area.sprint_days ?? 0)),
    );
});
</script>

<template>
    <Popover v-model:open="open">
        <PopoverTrigger as-child>
            <button
                v-if="compact"
                type="button"
                class="rounded p-0.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                title="Nuevo sprint"
                aria-label="Nuevo sprint"
            >
                <Plus class="size-3.5" />
            </button>
            <Button v-else variant="ghost" size="sm"> <Plus /> Sprint </Button>
        </PopoverTrigger>
        <PopoverContent class="w-72" align="start">
            <Form
                v-slot="{ errors, processing }"
                v-bind="AreaController.startSprint.form([projectId, area.id])"
                class="grid items-start gap-3"
                :options="{ preserveScroll: true }"
                @success="open = false"
            >
                <p class="text-sm font-medium">Nuevo sprint</p>
                <div class="grid gap-2">
                    <Label for="sprint-start">Día de inicio</Label>
                    <Input
                        id="sprint-start"
                        v-model="start"
                        type="date"
                        name="start_date"
                        :min="current?.start_date ?? undefined"
                        required
                    />
                    <InputError :message="errors.start_date ?? errors.area" />
                </div>
                <div class="grid gap-2">
                    <Label>Copiar sus tareas a</Label>
                    <MultiSelect
                        v-model="outGroups"
                        name="out_groups"
                        :options="copyOptions"
                        placeholder="Sin copia"
                        empty-text="No hay grupos para copiar."
                    />
                    <InputError
                        :message="errors.out_groups ?? errors['out_groups.0']"
                    />
                </div>
                <p class="text-xs text-muted-foreground">
                    Termina el {{ formatDate(end) }} ({{ area.sprint_days }}
                    días); los siguientes se calculan desde ahí.
                    <template v-if="current">
                        {{ current.name }} se cierra ese día.
                    </template>
                </p>
                <Button type="submit" size="sm" :disabled="processing">
                    Crear sprint
                </Button>
            </Form>
        </PopoverContent>
    </Popover>
</template>
