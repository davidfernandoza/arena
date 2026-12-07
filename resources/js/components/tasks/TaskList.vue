<script setup lang="ts">
/**
 * Vista lista (bloque 0.3): una sección plegable (acordeón) por estado, en el orden
 * del proyecto y aunque esté vacía. Cada sección es una tabla con las columnas que
 * eligió la persona. Clic en una tarea = abrir el detalle. "+" = nueva tarea en ese
 * estado (y en el grupo elegido a la izquierda).
 */
import { ChevronDown, ChevronRight, Plus } from '@lucide/vue';
import { computed } from 'vue';
import EntityName from '@/components/common/EntityName.vue';
import UserAvatar from '@/components/common/UserAvatar.vue';
import PriorityBadge from '@/components/tasks/PriorityBadge.vue';
import { taskColumnLabels } from '@/components/tasks/taskColumns';
import { formatDate } from '@/lib/dates';
import type {
    AreaRow,
    SelectOption,
    StatusRow,
    TaskColumn,
    TaskPriority,
    TaskRow,
} from '@/types';

const props = defineProps<{
    tasks: TaskRow[];
    statuses: StatusRow[];
    columns: TaskColumn[];
    /** Ids de estados plegados. */
    collapsed: number[];
    areas: AreaRow[];
    teamOptions: SelectOption[];
    taskOptions: SelectOption[];
    canCreate: boolean;
    priorityLabel: (priority: TaskPriority) => string;
}>();

defineEmits<{
    open: [task: TaskRow];
    create: [statusId: number];
    toggle: [statusId: number];
}>();

const sections = computed(() =>
    props.statuses.map((status) => ({
        status,
        tasks: props.tasks.filter((task) => task.id_status === status.id),
    })),
);

// Nombres para columnas de ids (grupos, teams, dependencias).
const groupNames = computed(
    () =>
        new Map(
            props.areas.flatMap((area) =>
                area.groups.map((group) => [group.id, group.name] as const),
            ),
        ),
);
// Teams de una tarea con su avatar (columna Teams).
const teamsById = computed(
    () => new Map(props.teamOptions.map((team) => [team.value, team] as const)),
);
const teamsOf = (ids: number[]): SelectOption[] =>
    ids.flatMap((id) => teamsById.value.get(id) ?? []);
const taskNames = computed(
    () =>
        new Map(
            props.taskOptions.map((task) => [task.value, task.label] as const),
        ),
);
const statusOf = (id: number): StatusRow | undefined =>
    props.statuses.find((status) => status.id === id);

const names = (ids: number[], map: Map<number, string>): string =>
    ids
        .map((id) => map.get(id))
        .filter(Boolean)
        .join(', ') || '—';
</script>

<template>
    <div class="flex flex-col gap-3">
        <section
            v-for="section in sections"
            :key="section.status.id"
            class="rounded-xl border"
        >
            <header class="flex items-center gap-2 px-3 py-2">
                <button
                    type="button"
                    class="flex flex-1 items-center gap-2 text-left text-sm font-semibold"
                    :aria-expanded="!collapsed.includes(section.status.id)"
                    @click="$emit('toggle', section.status.id)"
                >
                    <ChevronRight
                        v-if="collapsed.includes(section.status.id)"
                        class="size-4"
                    />
                    <ChevronDown v-else class="size-4" />
                    <span
                        class="size-2.5 rounded-full"
                        :style="{ backgroundColor: section.status.color }"
                    />
                    {{ section.status.name }}
                    <span class="font-normal text-muted-foreground">{{
                        section.tasks.length
                    }}</span>
                </button>
                <button
                    v-if="canCreate"
                    type="button"
                    class="rounded p-1 text-muted-foreground hover:bg-muted hover:text-foreground"
                    :aria-label="`Nueva tarea en ${section.status.name}`"
                    :title="`Nueva tarea en ${section.status.name}`"
                    @click="$emit('create', section.status.id)"
                >
                    <Plus class="size-4" />
                </button>
            </header>

            <div
                v-if="!collapsed.includes(section.status.id)"
                class="overflow-x-auto border-t"
            >
                <table v-if="section.tasks.length" class="w-full text-sm">
                    <thead class="text-left text-xs text-muted-foreground">
                        <tr>
                            <th
                                v-for="column in columns"
                                :key="column"
                                class="px-3 py-2 font-medium whitespace-nowrap"
                            >
                                {{ taskColumnLabels[column] }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr
                            v-for="task in section.tasks"
                            :key="task.id"
                            class="cursor-pointer hover:bg-muted/50"
                            tabindex="0"
                            @click="$emit('open', task)"
                            @keydown.enter="$emit('open', task)"
                        >
                            <td
                                v-for="column in columns"
                                :key="column"
                                class="px-3 py-2 align-middle"
                            >
                                <span
                                    v-if="column === 'name'"
                                    class="font-medium"
                                    >{{ task.name }}</span
                                >
                                <span
                                    v-else-if="column === 'status'"
                                    class="flex items-center gap-1.5 whitespace-nowrap"
                                >
                                    <span
                                        class="size-2 rounded-full"
                                        :style="{
                                            backgroundColor: statusOf(
                                                task.id_status,
                                            )?.color,
                                        }"
                                    />
                                    {{ statusOf(task.id_status)?.name }}
                                </span>
                                <PriorityBadge
                                    v-else-if="column === 'priority'"
                                    :priority="task.priority"
                                    :label="priorityLabel(task.priority)"
                                />
                                <span
                                    v-else-if="column === 'responsible'"
                                    class="flex items-center gap-1.5 whitespace-nowrap"
                                >
                                    <template v-if="task.responsible">
                                        <UserAvatar
                                            :user="task.responsible"
                                            size="size-5"
                                        />
                                        {{ task.responsible.full_name }}
                                    </template>
                                    <span v-else class="text-muted-foreground"
                                        >—</span
                                    >
                                </span>
                                <span
                                    v-else-if="column === 'watchers'"
                                    class="flex -space-x-1"
                                    :title="
                                        task.watchers
                                            .map((user) => user.full_name)
                                            .join(', ')
                                    "
                                >
                                    <UserAvatar
                                        v-for="user in task.watchers"
                                        :key="user.id"
                                        :user="user"
                                        size="size-5 ring-2 ring-background"
                                    />
                                    <span
                                        v-if="!task.watchers.length"
                                        class="text-muted-foreground"
                                        >—</span
                                    >
                                </span>
                                <span
                                    v-else-if="column === 'start_date'"
                                    class="whitespace-nowrap"
                                    >{{
                                        formatDate(task.start_date) || '—'
                                    }}</span
                                >
                                <span
                                    v-else-if="column === 'end_date'"
                                    class="whitespace-nowrap"
                                    >{{
                                        formatDate(task.end_date) || '—'
                                    }}</span
                                >
                                <span v-else-if="column === 'hours'">{{
                                    task.hours ?? '—'
                                }}</span>
                                <span v-else-if="column === 'groups'">{{
                                    names(task.groups, groupNames)
                                }}</span>
                                <span
                                    v-else-if="column === 'teams'"
                                    class="flex flex-wrap gap-x-2 gap-y-1"
                                >
                                    <EntityName
                                        v-for="team in teamsOf(task.teams)"
                                        :key="team.value"
                                        kind="team"
                                        :name="team.label"
                                        :avatar="team.avatar"
                                    />
                                </span>
                                <span v-else-if="column === 'dependencies'">{{
                                    names(task.dependencies, taskNames)
                                }}</span>
                                <span
                                    v-else-if="column === 'creator'"
                                    class="whitespace-nowrap"
                                    >{{ task.creator?.full_name ?? '—' }}</span
                                >
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p v-else class="px-3 py-3 text-sm text-muted-foreground">
                    Sin tareas en este estado.
                </p>
            </div>
        </section>
    </div>
</template>
