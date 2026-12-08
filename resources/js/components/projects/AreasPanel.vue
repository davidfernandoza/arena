<script setup lang="ts">
/**
 * Áreas de un proyecto y sus grupos (listas, sprints o carpetas), con las
 * dependencias entre grupos ("copiar tareas a").
 */
import { Form } from '@inertiajs/vue3';
import { FolderPlus, Pencil, Plus, SkipForward, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import AreaController from '@/actions/App/Http/Controllers/AreaController';
import GroupController from '@/actions/App/Http/Controllers/GroupController';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
import FormDialog from '@/components/common/FormDialog.vue';
import MultiSelect from '@/components/common/MultiSelect.vue';
import InputError from '@/components/InputError.vue';
import NewSprintButton from '@/components/projects/NewSprintButton.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useFormDialog } from '@/composables/useFormDialog';
import { usePermissions } from '@/composables/usePermissions';
import type { AreaRow, AreaType, GroupRow } from '@/types';

const props = defineProps<{
    projectId: number;
    areas: AreaRow[];
    areaTypes: { value: AreaType; label: string }[];
}>();

/** Hoy (YYYY-MM-DD, hora local): inicio por defecto del primer sprint. */
const today = (() => {
    const now = new Date();

    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
})();

const { can } = usePermissions();

const typeLabel = (type: AreaType): string =>
    props.areaTypes.find((option) => option.value === type)?.label ?? type;

/**
 * El sprint actual de un área de sprints es el de mayor número.
 */
const isCurrentSprint = (area: AreaRow, group: GroupRow): boolean =>
    area.type === 'sprint' &&
    group.sprint_number !== null &&
    group.sprint_number ===
        Math.max(...area.groups.map((item) => item.sprint_number ?? 0));

const allGroups = computed(() => props.areas.flatMap((area) => area.groups));
/** Grupos de copia para sprints: secciones que no son sprints. */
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
const groupName = (id: number): string =>
    allGroups.value.find((group) => group.id === id)?.name ?? '';

// Área
const areaSheet = useFormDialog<AreaRow>();
const areaType = ref<AreaType>('general');

watch(areaSheet.open, (isOpen) => {
    if (isOpen) {
        areaType.value = areaSheet.editing.value?.type ?? 'general';
    }
});

const areaAction = computed(() =>
    areaSheet.editing.value
        ? AreaController.update.form([
              props.projectId,
              areaSheet.editing.value.id,
          ])
        : AreaController.store.form(props.projectId),
);

// Grupo
const groupSheet = useFormDialog<GroupRow>();
const groupArea = ref<AreaRow | null>(null);
const outGroups = ref<number[]>([]);

function newGroup(area: AreaRow): void {
    groupArea.value = area;
    groupSheet.create();
}

function editGroup(area: AreaRow, group: GroupRow): void {
    groupArea.value = area;
    groupSheet.edit(group);
}

watch(groupSheet.open, (isOpen) => {
    if (isOpen) {
        outGroups.value = groupSheet.editing.value?.out_groups ?? [];
    }
});

const outGroupOptions = computed(() =>
    allGroups.value
        .filter((group) => group.id !== groupSheet.editing.value?.id)
        .map((group) => ({ value: group.id, label: group.name })),
);

const groupAction = computed(() =>
    groupSheet.editing.value
        ? GroupController.update.form([
              props.projectId,
              groupSheet.editing.value.id,
          ])
        : GroupController.store.form(props.projectId),
);
</script>

<template>
    <div class="flex flex-col gap-4">
        <div class="flex items-center justify-between gap-2">
            <p class="text-sm text-muted-foreground">
                Las áreas ordenan las tareas en grupos: listas generales,
                sprints o carpetas de documentos.
            </p>
            <Button v-if="can('areas.create')" @click="areaSheet.create">
                <Plus /> Nueva área
            </Button>
        </div>

        <section
            v-for="area in areas"
            :key="area.id"
            class="flex flex-col gap-3 rounded-xl border p-4"
        >
            <header class="flex flex-wrap items-center gap-2">
                <h3 class="font-semibold">{{ area.name }}</h3>
                <Badge variant="outline">{{ typeLabel(area.type) }}</Badge>
                <span
                    v-if="area.type === 'sprint'"
                    class="text-sm text-muted-foreground"
                >
                    Sprints de {{ area.sprint_days }} días
                </span>
                <div class="ml-auto flex gap-1">
                    <!-- "+ Sprint": pide el día de inicio; el actual se cierra ese día. -->
                    <NewSprintButton
                        v-if="area.type === 'sprint' && can('groups.update')"
                        :project-id="projectId"
                        :area="area"
                        :copy-options="copyOptions"
                    />
                    <Button
                        v-if="can('groups.create') && area.type !== 'sprint'"
                        variant="ghost"
                        size="sm"
                        @click="newGroup(area)"
                    >
                        <FolderPlus /> Grupo
                    </Button>
                    <Button
                        v-if="can('areas.update')"
                        variant="ghost"
                        size="icon"
                        aria-label="Editar área"
                        @click="areaSheet.edit(area)"
                    >
                        <Pencil />
                    </Button>
                    <ConfirmDelete
                        v-if="can('areas.delete')"
                        :action="AreaController.destroy([projectId, area.id])"
                        title="¿Eliminar esta área?"
                        description="Sus grupos dejarán de mostrarse."
                    >
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label="Eliminar área"
                        >
                            <Trash2 class="text-destructive" />
                        </Button>
                    </ConfirmDelete>
                </div>
            </header>

            <p
                v-if="area.type === 'sprint' && area.groups.length === 0"
                class="text-sm text-muted-foreground"
            >
                Los sprints se crean automáticamente, o con «+ Sprint».
            </p>

            <ul v-if="area.groups.length" class="divide-y rounded-lg border">
                <li
                    v-for="group in area.groups"
                    :key="group.id"
                    class="flex flex-wrap items-center gap-2 px-3 py-2 text-sm"
                >
                    <span class="font-medium">{{ group.name }}</span>
                    <Badge v-if="isCurrentSprint(area, group)">Actual</Badge>
                    <span v-if="group.start_date" class="text-muted-foreground">
                        {{ group.start_date }} → {{ group.end_date }}
                    </span>
                    <span
                        v-if="group.out_groups.length"
                        class="text-muted-foreground"
                    >
                        · copia tareas a:
                        {{ group.out_groups.map(groupName).join(', ') }}
                    </span>
                    <div class="ml-auto flex gap-1">
                        <ConfirmDelete
                            v-if="
                                can('groups.update') &&
                                isCurrentSprint(area, group)
                            "
                            :action="
                                AreaController.closeSprint([
                                    projectId,
                                    area.id,
                                    group.id,
                                ])
                            "
                            title="¿Cerrar este sprint ahora?"
                            description="Se crea el siguiente sprint desde hoy y las tareas abiertas pasan a él."
                            confirm-text="Cerrar sprint"
                            :destructive="false"
                        >
                            <Button variant="ghost" size="sm">
                                <SkipForward /> Cerrar sprint
                            </Button>
                        </ConfirmDelete>
                        <Button
                            v-if="can('groups.update')"
                            variant="ghost"
                            size="icon"
                            aria-label="Editar grupo"
                            @click="editGroup(area, group)"
                        >
                            <Pencil />
                        </Button>
                        <ConfirmDelete
                            v-if="can('groups.delete')"
                            :action="
                                GroupController.destroy([projectId, group.id])
                            "
                            title="¿Eliminar este grupo?"
                        >
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label="Eliminar grupo"
                            >
                                <Trash2 class="text-destructive" />
                            </Button>
                        </ConfirmDelete>
                    </div>
                </li>
            </ul>
        </section>
    </div>

    <FormDialog
        v-model:open="areaSheet.open.value"
        :title="areaSheet.editing.value ? 'Editar área' : 'Nueva área'"
    >
        <Form
            :key="areaSheet.editing.value?.id ?? 'new'"
            v-bind="areaAction"
            class="flex flex-col gap-4"
            v-slot="{ errors, processing }"
            @success="areaSheet.close"
        >
            <div class="grid gap-2">
                <Label for="area-name">Nombre</Label>
                <Input
                    id="area-name"
                    name="name"
                    :default-value="areaSheet.editing.value?.name"
                    required
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="area-type">Tipo</Label>
                <select
                    id="area-type"
                    v-model="areaType"
                    :name="areaSheet.editing.value ? undefined : 'type'"
                    :disabled="!!areaSheet.editing.value"
                    class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm disabled:opacity-50 dark:bg-input/30"
                >
                    <option
                        v-for="type in areaTypes"
                        :key="type.value"
                        :value="type.value"
                    >
                        {{ type.label }}
                    </option>
                </select>
                <p
                    v-if="areaSheet.editing.value"
                    class="text-xs text-muted-foreground"
                >
                    El tipo no se puede cambiar después de crear el área.
                </p>
                <InputError :message="errors.type" />
            </div>

            <div v-if="areaType === 'sprint'" class="grid gap-2">
                <Label for="area-sprint-days">Días de cada sprint</Label>
                <Input
                    id="area-sprint-days"
                    type="number"
                    min="1"
                    name="sprint_days"
                    :default-value="areaSheet.editing.value?.sprint_days ?? 14"
                    required
                />
                <InputError :message="errors.sprint_days" />
            </div>

            <!-- Día de inicio del Sprint 1 (solo al crear); desde ahí se calculan los demás. -->
            <div
                v-if="areaType === 'sprint' && !areaSheet.editing.value"
                class="grid gap-2"
            >
                <Label for="area-sprint-start">Inicio del primer sprint</Label>
                <Input
                    id="area-sprint-start"
                    type="date"
                    name="sprint_start"
                    :default-value="today"
                    required
                />
                <InputError :message="errors.sprint_start" />
            </div>

            <!-- Grupo de copia por defecto: todo sprint nuevo del área copia sus tareas ahí. -->
            <div v-if="areaType === 'sprint'" class="grid gap-2">
                <Label for="area-copy-group">Grupo de copia por defecto</Label>
                <select
                    id="area-copy-group"
                    name="id_copy_group"
                    class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm dark:bg-input/30"
                    :value="areaSheet.editing.value?.id_copy_group ?? ''"
                >
                    <option value="">Sin copia</option>
                    <option
                        v-for="option in copyOptions"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
                <p class="text-xs text-muted-foreground">
                    Cada sprint nuevo copia sus tareas a este grupo (se puede
                    cambiar al crear el sprint).
                </p>
                <InputError :message="errors.id_copy_group" />
            </div>

            <div class="grid gap-2">
                <Label for="area-description">Descripción</Label>
                <Textarea
                    id="area-description"
                    name="description"
                    :default-value="areaSheet.editing.value?.description ?? ''"
                />
                <InputError :message="errors.description" />
            </div>

            <Button type="submit" :disabled="processing">Guardar</Button>
        </Form>
    </FormDialog>

    <FormDialog
        v-model:open="groupSheet.open.value"
        :title="
            groupSheet.editing.value
                ? 'Editar grupo'
                : `Nuevo grupo en ${groupArea?.name ?? ''}`
        "
    >
        <Form
            :key="groupSheet.editing.value?.id ?? `new-${groupArea?.id}`"
            v-bind="groupAction"
            class="flex flex-col gap-4"
            v-slot="{ errors, processing }"
            @success="groupSheet.close"
        >
            <input
                v-if="!groupSheet.editing.value"
                type="hidden"
                name="id_area"
                :value="groupArea?.id"
            />
            <InputError :message="errors.id_area" />

            <div class="grid gap-2">
                <Label for="group-name">Nombre</Label>
                <Input
                    id="group-name"
                    name="name"
                    :default-value="groupSheet.editing.value?.name"
                    required
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="group-description">Descripción</Label>
                <Textarea
                    id="group-description"
                    name="description"
                    :default-value="groupSheet.editing.value?.description ?? ''"
                />
                <InputError :message="errors.description" />
            </div>

            <div class="grid gap-2">
                <Label>Copiar sus tareas a</Label>
                <MultiSelect
                    v-model="outGroups"
                    name="out_groups"
                    :options="outGroupOptions"
                    placeholder="Elegir grupos"
                />
                <p class="text-xs text-muted-foreground">
                    Toda tarea que entre a este grupo también quedará registrada
                    en estos grupos.
                </p>
                <InputError
                    :message="errors.out_groups ?? errors['out_groups.0']"
                />
            </div>

            <Button type="submit" :disabled="processing">Guardar</Button>
        </Form>
    </FormDialog>
</template>
