<script setup lang="ts">
/**
 * Panel izquierdo de la pantalla de tareas (bloques 0.3 y 0.4): áreas plegables con
 * sus grupos indentados.
 * - "+" en el área: nuevo grupo (o "Nuevo sprint" en el área de sprints = cerrar el
 *   actual y abrir el siguiente, sin mover tareas).
 * - "+" al pasar sobre un grupo: nueva tarea en ese grupo.
 * - Sprints: del más nuevo al más viejo, "Actual" arriba, fechas para humanos,
 *   "quedan N días" y bombita roja con tareas sin cerrar en sprints ya cerrados.
 */
import { Form } from '@inertiajs/vue3';
import { ChevronDown, ChevronRight, Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import GroupController from '@/actions/App/Http/Controllers/GroupController';
import FormDialog from '@/components/common/FormDialog.vue';
import InputError from '@/components/InputError.vue';
import NewSprintButton from '@/components/projects/NewSprintButton.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { usePermissions } from '@/composables/usePermissions';
import { daysLeft, formatRange } from '@/lib/dates';
import type { AreaRow, GroupRow } from '@/types';

const props = defineProps<{
    projectId: number;
    areas: AreaRow[];
    selectedGroup: number | null;
}>();

const emit = defineEmits<{
    select: [groupId: number | null];
}>();

const { can } = usePermissions();

/** Grupos de copia para sprints nuevos: secciones que no son sprints. */
const copyOptions = computed(() =>
    props.areas
        .filter((area) => area.type !== 'sprint')
        .flatMap((area) =>
            area.groups.map((group) => ({
                value: group.id,
                label: `${area.name} / ${group.name}`,
            })),
        ),
);
const folded = ref<number[]>([]);
const newGroupArea = ref<AreaRow | null>(null);
const groupDialog = ref(false);

function toggleArea(id: number): void {
    folded.value = folded.value.includes(id)
        ? folded.value.filter((item) => item !== id)
        : [...folded.value, id];
}

function addGroup(area: AreaRow): void {
    newGroupArea.value = area;
    groupDialog.value = true;
}

/** El sprint actual es el primero (vienen ordenados del más nuevo al más viejo). */
const isCurrent = (area: AreaRow, group: GroupRow): boolean =>
    area.type === 'sprint' && area.groups[0]?.id === group.id;
</script>

<template>
    <nav class="flex flex-col gap-3 text-sm">
        <button
            type="button"
            class="rounded-md px-2 py-1 text-left hover:bg-muted"
            :class="{ 'bg-muted font-medium': selectedGroup === null }"
            @click="emit('select', null)"
        >
            Todas mis tareas
        </button>

        <div v-for="area in areas" :key="area.id" class="flex flex-col gap-0.5">
            <div class="flex items-center gap-1 px-1">
                <button
                    type="button"
                    class="flex flex-1 items-center gap-1 text-xs font-semibold text-muted-foreground uppercase hover:text-foreground"
                    :aria-expanded="!folded.includes(area.id)"
                    @click="toggleArea(area.id)"
                >
                    <ChevronRight
                        v-if="folded.includes(area.id)"
                        class="size-3.5"
                    />
                    <ChevronDown v-else class="size-3.5" />
                    <span class="truncate">{{ area.name }}</span>
                </button>

                <NewSprintButton
                    v-if="area.type === 'sprint' && can('groups.update')"
                    :project-id="projectId"
                    :area="area"
                    :copy-options="copyOptions"
                    compact
                />
                <button
                    v-else-if="area.type !== 'sprint' && can('groups.create')"
                    type="button"
                    class="rounded p-0.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                    :title="`Nuevo grupo en ${area.name}`"
                    :aria-label="`Nuevo grupo en ${area.name}`"
                    @click="addGroup(area)"
                >
                    <Plus class="size-3.5" />
                </button>
            </div>

            <template v-if="!folded.includes(area.id)">
                <div
                    v-for="group in area.groups"
                    :key="group.id"
                    class="group/item flex items-center rounded-md pl-4 hover:bg-muted"
                    :class="{
                        'bg-muted font-medium': selectedGroup === group.id,
                    }"
                >
                    <button
                        type="button"
                        class="flex min-w-0 flex-1 flex-col py-1 text-left"
                        @click="emit('select', group.id)"
                    >
                        <span class="flex items-center gap-1.5">
                            <span class="truncate">{{ group.name }}</span>
                            <span
                                v-if="isCurrent(area, group)"
                                class="rounded bg-primary px-1 text-[10px] text-primary-foreground"
                                >Actual</span
                            >
                            <span
                                v-else-if="
                                    group.sprint_number !== null &&
                                    (group.open_tasks_count ?? 0) > 0
                                "
                                class="rounded-full bg-destructive px-1.5 text-[10px] text-white"
                                :title="`${group.open_tasks_count} tareas sin cerrar`"
                            >
                                {{ group.open_tasks_count }}
                            </span>
                        </span>
                        <span
                            v-if="group.sprint_number !== null"
                            class="text-xs font-normal text-muted-foreground"
                        >
                            {{ formatRange(group.start_date, group.end_date) }}
                            <template
                                v-if="isCurrent(area, group) && group.end_date"
                            >
                                · quedan {{ daysLeft(group.end_date) }} días
                            </template>
                        </span>
                    </button>
                </div>
            </template>
        </div>
    </nav>

    <FormDialog
        v-model:open="groupDialog"
        :title="`Nuevo grupo en ${newGroupArea?.name ?? ''}`"
    >
        <Form
            v-if="newGroupArea"
            :key="newGroupArea.id"
            v-bind="GroupController.store.form(projectId)"
            class="flex flex-col gap-4"
            v-slot="{ errors, processing }"
            @success="groupDialog = false"
        >
            <input type="hidden" name="id_area" :value="newGroupArea.id" />
            <div class="grid gap-2">
                <Label for="new-group-name">Nombre</Label>
                <Input id="new-group-name" name="name" required />
                <InputError :message="errors.name ?? errors.id_area" />
            </div>
            <Button type="submit" :disabled="processing">Crear grupo</Button>
        </Form>
    </FormDialog>
</template>
