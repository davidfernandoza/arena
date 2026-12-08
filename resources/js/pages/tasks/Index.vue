<script setup lang="ts">
/**
 * Tareas de un proyecto (bloque 0): panel de áreas/grupos a la izquierda, lista por
 * estados en acordeón (columnas configurables) o tablero, crear en ventana y detalle
 * en modal grande (?task=ID, enlace compartible).
 */
import { Head, Link, router, setLayoutProps } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import {
    Archive,
    ArrowRightLeft,
    Columns3,
    List,
    Plus,
    Search,
    Settings,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import AreaController from '@/actions/App/Http/Controllers/AreaController';
import PreferenceController from '@/actions/App/Http/Controllers/PreferenceController';
import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
import TaskController from '@/actions/App/Http/Controllers/TaskController';
import EntityName from '@/components/common/EntityName.vue';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
import DataTable from '@/components/common/DataTable.vue';
import FormDialog from '@/components/common/FormDialog.vue';
import ProjectTabs from '@/components/projects/ProjectTabs.vue';
import PriorityBadge from '@/components/tasks/PriorityBadge.vue';
import TaskAreasPanel from '@/components/tasks/TaskAreasPanel.vue';
import TaskBoard from '@/components/tasks/TaskBoard.vue';
import TaskColumnsMenu from '@/components/tasks/TaskColumnsMenu.vue';
import SprintDatesDialog from '@/components/tasks/SprintDatesDialog.vue';
import TaskCreateForm from '@/components/tasks/TaskCreateForm.vue';
import TaskDetail from '@/components/tasks/TaskDetail.vue';
import FilterSelect from '@/components/tasks/FilterSelect.vue';
import type { FilterOption } from '@/components/tasks/FilterSelect.vue';
import TaskList from '@/components/tasks/TaskList.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { usePermissions } from '@/composables/usePermissions';
import { useUrlQuery } from '@/composables/useUrlQuery';
import type {
    ActivityRow,
    AreaRow,
    CommentRow,
    Paginated,
    ProjectRow,
    SelectOption,
    StatusRow,
    TaskColumn,
    TaskFilters,
    TaskPreferences,
    TaskPriority,
    TaskFamily,
    TaskRow,
} from '@/types';

const props = defineProps<{
    project: ProjectRow;
    tasks: TaskRow[];
    oldTasks: Paginated<TaskRow> | null;
    oldCount: number;
    openTask: TaskRow | null;
    taskFamily?: TaskFamily | null;
    comments: CommentRow[];
    mentionOptions: SelectOption[];
    activity: ActivityRow[];
    filters: TaskFilters;
    statuses: StatusRow[];
    areas: AreaRow[];
    maxSubtaskDepth: number;
    priorities: { value: TaskPriority; label: string }[];
    memberOptions: SelectOption[];
    preferences: TaskPreferences;
    allColumns: TaskColumn[];
    userOptions: SelectOption[];
    teamOptions: SelectOption[];
    taskOptions: SelectOption[];
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Proyectos', href: ProjectController.index() },
        {
            title: props.project.name,
            href: TaskController.index(props.project.id),
        },
    ],
});

const { can } = usePermissions();
const { visit } = useUrlQuery();

const view = computed(() => props.filters.view ?? 'list');
const selectedGroup = computed(() =>
    props.filters.group ? Number(props.filters.group) : null,
);
const search = ref(props.filters.search ?? '');
const onSearch = useDebounceFn(() => visit({ search: search.value }), 300);

const priorityLabel = (priority: TaskPriority): string =>
    props.priorities.find((option) => option.value === priority)?.label ??
    priority;
const statusName = (id: number): string =>
    props.statuses.find((status) => status.id === id)?.name ?? '';

// --- Crear tarea (ventana) con grupo/estado ya elegidos ---
const creating = ref(false);
const createGroup = ref<number | null>(null);
const createStatus = ref<number | null>(null);

// Grupo de las tareas creadas rápido (solo título + Enter): el elegido en el menú de
// áreas o el primero del proyecto (en un área sprint, el primero es el sprint actual).
const quickGroupId = computed(
    () => selectedGroup.value ?? props.areas[0]?.groups[0]?.id ?? null,
);

function create(
    groupId: number | null = null,
    statusId: number | null = null,
): void {
    createGroup.value =
        groupId ?? selectedGroup.value ?? props.areas[0]?.groups[0]?.id ?? null;
    createStatus.value = statusId;
    creating.value = true;
}

// --- Detalle (modal grande, ?task=ID) ---
const open = (task: TaskRow): void => visit({ task: task.id });
/** Abre otra tarea por id (tarea principal o subtarea desde el detalle o la tabla). */
const openById = (id: number): void => visit({ task: id });
const closeDetail = (): void => visit({ task: null });

// Columna Sprint: nombre de cada sección que pertenece a un área de sprints.
const sprintNames = computed(
    () =>
        new Map(
            props.areas
                .filter((area) => area.type === 'sprint')
                .flatMap((area) =>
                    area.groups.map((group) => [group.id, group.name] as const),
                ),
        ),
);

// --- Preferencias: columnas y estados plegados (se guardan en la base de datos) ---
const columns = ref<TaskColumn[]>(props.preferences.columns);
const collapsed = ref<number[]>(
    props.preferences.collapsed_statuses ??
        props.statuses
            .filter((status) => status.is_closed)
            .map((status) => status.id),
);

function savePreference(key: string, value: unknown[]): void {
    router.patch(PreferenceController.update.url(), { key, value } as never, {
        preserveScroll: true,
        preserveState: true,
        only: ['preferences'],
    });
}

function changeColumns(value: TaskColumn[]): void {
    columns.value = value;
    savePreference('tasks.columns', value);
}

function toggleStatus(id: number): void {
    collapsed.value = collapsed.value.includes(id)
        ? collapsed.value.filter((item) => item !== id)
        : [...collapsed.value, id];
    savePreference('tasks.collapsed_statuses', collapsed.value);
}

// --- Sprint cerrado elegido con tareas sin cerrar: "Pasar al siguiente sprint" ---
const closedSprint = computed(() => {
    for (const area of props.areas) {
        const index = area.groups.findIndex(
            (group) => group.id === selectedGroup.value,
        );

        if (
            area.type === 'sprint' &&
            index > 0 &&
            (area.groups[index]!.open_tasks_count ?? 0) > 0
        ) {
            return { area, group: area.groups[index]! };
        }
    }

    return null;
});

const oldColumns = [
    { key: 'name', label: 'Nombre' },
    { key: 'id_status', label: 'Estado' },
    { key: 'priority', label: 'Prioridad' },
    { key: 'end_date', label: 'Entrega' },
];

// --- Opciones de los filtros de arriba ---
const closedOptions: FilterOption[] = [
    { value: 'open', label: 'Solo abiertas' },
    { value: 'closed', label: 'Solo cerradas' },
];
const statusOptions = computed<FilterOption[]>(() =>
    props.statuses.map((status) => ({
        value: status.id,
        label: status.name,
        color: status.color,
    })),
);
const priorityOptions = computed<FilterOption[]>(() =>
    props.priorities.map((priority) => ({
        value: priority.value,
        label: priority.label,
        priority: priority.value,
    })),
);
/** Columna Sprint: sprints no cerrados (sin fin o que terminan hoy o después). */
const sprintChoices = computed(() => {
    const today = new Date().toLocaleDateString('en-CA');

    return props.areas
        .filter((area) => area.type === 'sprint')
        .flatMap((area) => area.groups)
        .filter(
            (group) =>
                group.sprint_number !== null &&
                (!group.end_date || group.end_date.slice(0, 10) >= today),
        )
        .map((group) => ({ value: group.id, label: group.name }));
});
const sprintOptions = computed<FilterOption[]>(() =>
    [...sprintNames.value].map(([id, name]) => ({ value: id, label: name })),
);
/** El filtro de sprint solo tiene sentido en "todas las tareas" o en una sección (backlog) que no es un sprint. */
const showSprintFilter = computed(
    () =>
        sprintNames.value.size > 0 &&
        (selectedGroup.value === null ||
            !sprintNames.value.has(selectedGroup.value)),
);
</script>

<template>
    <Head :title="project.name" />

    <div class="px-4 pt-4">
        <ProjectTabs :project-id="project.id" current="tasks" />
    </div>
    <div class="flex flex-col gap-4 p-4 lg:flex-row">
        <aside class="flex shrink-0 flex-col gap-3 lg:w-60">
            <div class="flex items-center justify-between">
                <h2 class="min-w-0 font-semibold">
                    <EntityName
                        kind="project"
                        :name="project.name"
                        :avatar="project.avatar"
                        size="size-6"
                    />
                </h2>
                <Link
                    v-if="can('projects.update')"
                    :href="ProjectController.show(project.id)"
                    class="text-muted-foreground hover:text-foreground"
                    aria-label="Configuración del proyecto"
                >
                    <Settings class="size-4" />
                </Link>
            </div>
            <TaskAreasPanel
                :project-id="project.id"
                :areas="areas"
                :selected-group="selectedGroup"
                @select="(group) => visit({ group })"
            />
        </aside>

        <main class="flex min-w-0 flex-1 flex-col gap-4">
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative w-full max-w-xs">
                    <Search
                        class="absolute top-2.5 left-2.5 size-4 text-muted-foreground"
                    />
                    <Input
                        v-model="search"
                        class="pl-8"
                        placeholder="Buscar tareas..."
                        @input="onSearch"
                    />
                </div>
                <!-- Filtros con lo visual de cada opción: colores, banderas y avatares. -->
                <FilterSelect
                    :options="closedOptions"
                    :value="filters.closed ?? null"
                    all-label="Abiertas y cerradas"
                    label="Abiertas o cerradas"
                    @change="(value) => visit({ closed: value })"
                />
                <FilterSelect
                    :options="statusOptions"
                    :value="filters.status ?? null"
                    kind="status"
                    all-label="Todos los estados"
                    label="Estado"
                    @change="(value) => visit({ status: value })"
                />
                <FilterSelect
                    :options="priorityOptions"
                    :value="filters.priority ?? null"
                    kind="priority"
                    all-label="Todas las prioridades"
                    label="Prioridad"
                    @change="(value) => visit({ priority: value })"
                />
                <FilterSelect
                    :options="userOptions"
                    :value="filters.responsible ?? null"
                    kind="user"
                    all-label="Cualquier responsable"
                    label="Responsable"
                    @change="(value) => visit({ responsible: value })"
                />
                <!-- Sprint (último): solo viendo todas las tareas o una sección que no es sprint. -->
                <FilterSelect
                    v-if="showSprintFilter"
                    :options="sprintOptions"
                    :value="filters.sprint ?? null"
                    all-label="Todos los sprints"
                    label="Sprint"
                    @change="(value) => visit({ sprint: value })"
                />
                <div class="ml-auto flex flex-wrap gap-2">
                    <TaskColumnsMenu
                        v-if="view === 'list'"
                        :columns="columns"
                        :all-columns="allColumns"
                        @change="changeColumns"
                    />
                    <div class="flex rounded-md border p-0.5">
                        <Button
                            size="sm"
                            :variant="view === 'list' ? 'secondary' : 'ghost'"
                            @click="visit({ view: 'list' })"
                            ><List /> Lista</Button
                        >
                        <Button
                            size="sm"
                            :variant="view === 'board' ? 'secondary' : 'ghost'"
                            @click="visit({ view: 'board' })"
                            ><Columns3 /> Tablero</Button
                        >
                    </div>
                    <Button v-if="can('tasks.create')" @click="create()"
                        ><Plus /> Nueva tarea</Button
                    >
                </div>
            </div>

            <Alert v-if="closedSprint && can('groups.update')">
                <ArrowRightLeft />
                <AlertDescription class="flex flex-wrap items-center gap-2">
                    {{ closedSprint.group.name }} ya terminó y tiene
                    {{ closedSprint.group.open_tasks_count }} tareas sin cerrar.
                    <ConfirmDelete
                        :action="
                            AreaController.moveOpenTasks([
                                project.id,
                                closedSprint.area.id,
                                closedSprint.group.id,
                            ])
                        "
                        title="¿Pasar las tareas al sprint actual?"
                        description="Las tareas sin cerrar de este sprint pasan al sprint actual. Las cerradas se quedan aquí."
                        confirm-text="Pasar al siguiente sprint"
                        :destructive="false"
                    >
                        <Button size="sm" variant="outline"
                            >Pasar al siguiente sprint</Button
                        >
                    </ConfirmDelete>
                </AlertDescription>
            </Alert>

            <Alert v-if="oldCount > 0 && view !== 'old'">
                <Archive />
                <AlertDescription class="flex flex-wrap items-center gap-2">
                    Hay {{ oldCount }} tareas más antiguas que no se muestran
                    aquí.
                    <Button
                        variant="link"
                        class="h-auto p-0"
                        @click="visit({ view: 'old' })"
                        >Ver tareas antiguas</Button
                    >
                </AlertDescription>
            </Alert>

            <template v-if="view === 'old'">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold">
                        Tareas antiguas ({{ oldCount }})
                    </h3>
                    <Button
                        variant="outline"
                        size="sm"
                        @click="visit({ view: 'list', page: null })"
                        >Volver a las recientes</Button
                    >
                </div>
                <DataTable
                    v-if="oldTasks"
                    :columns="oldColumns"
                    :rows="oldTasks"
                    :searchable="false"
                    empty-text="No hay tareas antiguas con estos filtros."
                >
                    <template #cell-name="{ row }">
                        <button
                            type="button"
                            class="text-left font-medium hover:underline"
                            @click="open(row)"
                        >
                            {{ row.name }}
                        </button>
                    </template>
                    <template #cell-id_status="{ row }">{{
                        statusName(row.id_status)
                    }}</template>
                    <template #cell-priority="{ row }">
                        <PriorityBadge
                            :priority="row.priority"
                            :label="priorityLabel(row.priority)"
                        />
                    </template>
                </DataTable>
            </template>

            <TaskBoard
                v-else-if="view === 'board'"
                :project-id="project.id"
                :tasks="tasks"
                :statuses="statuses"
                :can-update="can('tasks.update')"
                :can-create="can('tasks.create')"
                :quick-group-id="quickGroupId"
                :priority-label="priorityLabel"
                @open="open"
            />
            <TaskList
                v-else
                :tasks="tasks"
                :statuses="statuses"
                :columns="columns"
                :collapsed="collapsed"
                :priorities="priorities"
                :member-options="memberOptions"
                :team-options="teamOptions"
                :task-options="taskOptions"
                :can-create="can('tasks.create')"
                :can-update="can('tasks.update')"
                :can-delete="can('tasks.delete')"
                :max-subtask-depth="maxSubtaskDepth"
                :sprint-names="sprintNames"
                :sprint-choices="sprintChoices"
                @open-id="openById"
                :project-id="project.id"
                :quick-group-id="quickGroupId"
                @open="open"
                @create="(status) => create(null, status)"
                @toggle="toggleStatus"
            />
        </main>
    </div>

    <FormDialog v-model:open="creating" title="Nueva tarea" size="xl">
        <TaskCreateForm
            v-if="creating"
            :project-id="project.id"
            :default-group-id="createGroup"
            :default-status-id="createStatus"
            :statuses="statuses"
            :areas="areas"
            :priorities="priorities"
            :member-options="memberOptions"
            :team-options="teamOptions"
            :task-options="taskOptions"
            @saved="creating = false"
        />
    </FormDialog>

    <!-- Fecha de cierre después del fin del sprint: reacomodar o quitar fechas. -->
    <SprintDatesDialog />

    <TaskDetail
        v-if="openTask"
        :key="openTask.id"
        :project-id="project.id"
        :task="openTask"
        :statuses="statuses"
        :areas="areas"
        :priorities="priorities"
        :member-options="memberOptions"
        :team-options="teamOptions"
        :task-options="taskOptions"
        :comments="comments"
        :mention-options="mentionOptions"
        :activity="activity"
        :task-family="taskFamily"
        @close="closeDetail"
        @open-task="openById"
    />
</template>
