<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import { Archive, Columns3, List, Plus, Search, Settings } from '@lucide/vue';
import { computed, ref } from 'vue';
import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
import ProjectTabs from '@/components/projects/ProjectTabs.vue';
import TaskController from '@/actions/App/Http/Controllers/TaskController';
import DataTable from '@/components/common/DataTable.vue';
import FormSheet from '@/components/common/FormSheet.vue';
import PriorityBadge from '@/components/tasks/PriorityBadge.vue';
import TaskBoard from '@/components/tasks/TaskBoard.vue';
import TaskComments from '@/components/tasks/TaskComments.vue';
import ActivityItem from '@/components/activity/ActivityItem.vue';
import FileList from '@/components/files/FileList.vue';
import FileUploader from '@/components/files/FileUploader.vue';
import TaskForm from '@/components/tasks/TaskForm.vue';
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
    TaskFilters,
    TaskPriority,
    TaskRow,
} from '@/types';

const props = defineProps<{
    project: ProjectRow;
    tasks: TaskRow[];
    oldTasks: Paginated<TaskRow> | null;
    oldCount: number;
    openTask: TaskRow | null;
    comments: CommentRow[];
    mentionOptions: SelectOption[];
    activity: ActivityRow[];
    filters: TaskFilters;
    statuses: StatusRow[];
    areas: AreaRow[];
    priorities: { value: TaskPriority; label: string }[];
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
// El panel muestra la tarea de la URL (?task=ID, enlace compartible) o una tarea nueva.
const creating = ref(false);
const editing = computed(() => (creating.value ? null : props.openTask));
const sheetOpen = computed({
    get: () => creating.value || props.openTask !== null,
    set: (value: boolean) => {
        if (!value) {
            close();
        }
    },
});

function create(): void {
    creating.value = true;
}

function edit(task: TaskRow): void {
    creating.value = false;
    visit({ task: task.id });
}

function close(): void {
    creating.value = false;

    if (props.openTask) {
        visit({ task: null });
    }
}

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

const oldColumns = [
    { key: 'name', label: 'Nombre' },
    { key: 'id_status', label: 'Estado' },
    { key: 'priority', label: 'Prioridad' },
    { key: 'end_date', label: 'Entrega' },
];

const selectClass =
    'h-9 rounded-md border border-input bg-transparent px-2 text-sm dark:bg-input/30';
</script>

<template>
    <Head :title="project.name" />

    <div class="px-4 pt-4">
        <ProjectTabs :project-id="project.id" current="tasks" />
    </div>
    <div class="flex flex-col gap-4 p-4 lg:flex-row">
        <aside class="flex shrink-0 flex-col gap-3 lg:w-56">
            <div class="flex items-center justify-between">
                <h2 class="truncate font-semibold">{{ project.name }}</h2>
                <Link
                    v-if="can('projects.update')"
                    :href="ProjectController.show(project.id)"
                    class="text-muted-foreground hover:text-foreground"
                    aria-label="Configuración del proyecto"
                >
                    <Settings class="size-4" />
                </Link>
            </div>
            <nav class="flex flex-col gap-3 text-sm">
                <button
                    type="button"
                    class="rounded-md px-2 py-1 text-left hover:bg-muted"
                    :class="{ 'bg-muted font-medium': selectedGroup === null }"
                    @click="visit({ group: null })"
                >
                    Todas mis tareas
                </button>
                <div
                    v-for="area in areas"
                    :key="area.id"
                    class="flex flex-col gap-1"
                >
                    <span
                        class="px-2 text-xs font-semibold text-muted-foreground uppercase"
                        >{{ area.name }}</span
                    >
                    <button
                        v-for="group in area.groups"
                        :key="group.id"
                        type="button"
                        class="truncate rounded-md px-2 py-1 text-left hover:bg-muted"
                        :class="{
                            'bg-muted font-medium': selectedGroup === group.id,
                        }"
                        @click="visit({ group: group.id })"
                    >
                        {{ group.name }}
                    </button>
                </div>
            </nav>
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
                <select
                    :class="selectClass"
                    :value="filters.closed ?? ''"
                    aria-label="Abiertas o cerradas"
                    @change="
                        visit({
                            closed: ($event.target as HTMLSelectElement).value,
                        })
                    "
                >
                    <option value="">Abiertas y cerradas</option>
                    <option value="open">Solo abiertas</option>
                    <option value="closed">Solo cerradas</option>
                </select>
                <select
                    :class="selectClass"
                    :value="filters.status ?? ''"
                    aria-label="Estado"
                    @change="
                        visit({
                            status: ($event.target as HTMLSelectElement).value,
                        })
                    "
                >
                    <option value="">Todos los estados</option>
                    <option
                        v-for="status in statuses"
                        :key="status.id"
                        :value="status.id"
                    >
                        {{ status.name }}
                    </option>
                </select>
                <select
                    :class="selectClass"
                    :value="filters.priority ?? ''"
                    aria-label="Prioridad"
                    @change="
                        visit({
                            priority: ($event.target as HTMLSelectElement)
                                .value,
                        })
                    "
                >
                    <option value="">Todas las prioridades</option>
                    <option
                        v-for="priority in priorities"
                        :key="priority.value"
                        :value="priority.value"
                    >
                        {{ priority.label }}
                    </option>
                </select>
                <select
                    :class="selectClass"
                    :value="filters.responsible ?? ''"
                    aria-label="Responsable"
                    @change="
                        visit({
                            responsible: ($event.target as HTMLSelectElement)
                                .value,
                        })
                    "
                >
                    <option value="">Cualquier responsable</option>
                    <option
                        v-for="user in userOptions"
                        :key="user.value"
                        :value="user.value"
                    >
                        {{ user.label }}
                    </option>
                </select>

                <div class="ml-auto flex gap-2">
                    <div class="flex rounded-md border p-0.5">
                        <Button
                            size="sm"
                            :variant="view === 'list' ? 'secondary' : 'ghost'"
                            @click="visit({ view: 'list' })"
                        >
                            <List /> Lista
                        </Button>
                        <Button
                            size="sm"
                            :variant="view === 'board' ? 'secondary' : 'ghost'"
                            @click="visit({ view: 'board' })"
                        >
                            <Columns3 /> Tablero
                        </Button>
                    </div>
                    <Button v-if="can('tasks.create')" @click="create"
                        ><Plus /> Nueva tarea</Button
                    >
                </div>
            </div>

            <Alert v-if="oldCount > 0 && view !== 'old'">
                <Archive />
                <AlertDescription class="flex flex-wrap items-center gap-2">
                    Hay {{ oldCount }} tareas más antiguas que no se muestran
                    aquí.
                    <Button
                        variant="link"
                        class="h-auto p-0"
                        @click="visit({ view: 'old' })"
                    >
                        Ver tareas antiguas
                    </Button>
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
                    >
                        Volver a las recientes
                    </Button>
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
                            @click="edit(row)"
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
                :priority-label="priorityLabel"
                @open="edit"
            />
            <TaskList
                v-else
                :tasks="tasks"
                :statuses="statuses"
                :priority-label="priorityLabel"
                @open="edit"
            />
        </main>
    </div>

    <FormSheet
        v-model:open="sheetOpen"
        :title="editing ? 'Editar tarea' : 'Nueva tarea'"
    >
        <TaskForm
            :key="editing?.id ?? 'new'"
            :project-id="project.id"
            :task="editing"
            :default-group-id="selectedGroup ?? areas[0]?.groups[0]?.id ?? null"
            :statuses="statuses"
            :areas="areas"
            :priorities="priorities"
            :user-options="userOptions"
            :team-options="teamOptions"
            :task-options="taskOptions"
            @saved="close"
            @deleted="close"
        />
        <section
            v-if="editing?.responses?.length"
            class="mt-6 flex flex-col gap-3 border-t pt-4"
        >
            <h3 class="font-semibold">Respuestas del formulario</h3>
            <dl class="flex flex-col gap-3 text-sm">
                <div
                    v-for="response in editing.responses"
                    :key="response.id"
                    class="flex flex-col gap-1"
                >
                    <dt class="text-muted-foreground">{{ response.field }}</dt>
                    <dd class="whitespace-pre-wrap">{{ response.value }}</dd>
                    <FileList :files="response.files" />
                </div>
            </dl>
        </section>
        <section v-if="editing" class="mt-6 flex flex-col gap-3 border-t pt-4">
            <h3 class="font-semibold">Archivos</h3>
            <FileList :files="editing.files ?? []" />
            <FileUploader
                v-if="can('files.create')"
                :key="`files-${editing.id}`"
                :project-id="project.id"
                owner-type="task"
                :owner-id="editing.id"
            />
        </section>
        <TaskComments
            v-if="editing"
            :key="`comments-${editing.id}`"
            class="mt-6"
            :project-id="project.id"
            :task-id="editing.id"
            :comments="comments"
            :mention-options="mentionOptions"
        />
        <section
            v-if="editing && activity.length"
            class="mt-6 flex flex-col gap-3 border-t pt-4"
        >
            <h3 class="font-semibold">Actividad</h3>
            <ActivityItem
                v-for="item in activity"
                :key="item.id"
                :activity="item"
            />
        </section>
    </FormSheet>
</template>
