<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { AlarmClock, CalendarClock, CircleAlert, ListTodo } from '@lucide/vue';
import { computed } from 'vue';
import TaskController from '@/actions/App/Http/Controllers/TaskController';
import EntityName from '@/components/common/EntityName.vue';
import Heading from '@/components/Heading.vue';
import PriorityBadge from '@/components/tasks/PriorityBadge.vue';
import { Badge } from '@/components/ui/badge';
import { dashboard } from '@/routes';
import type { AvatarRef, TaskPriority } from '@/types';

type DashboardTask = {
    id: number;
    name: string;
    priority: TaskPriority;
    priority_label: string;
    end_date: string | null;
    is_overdue: boolean;
    is_due_soon: boolean;
    project: AvatarRef | null;
    status: { name: string; color: string } | null;
};

type DashboardSprint = {
    id: number;
    name: string;
    project: AvatarRef | null;
    start_date: string | null;
    end_date: string | null;
    days_left: number | null;
    open_count: number;
    closed_count: number;
};

defineProps<{
    stats: { open: number; overdue: number; due_soon: number };
    tasks: DashboardTask[];
    sprints: DashboardSprint[];
    due_soon_days: number;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Inicio', href: dashboard() }],
    },
});

const page = usePage();
const firstName = computed(() => page.props.auth.user.full_name.split(' ')[0]);
const roles = computed(() => page.props.auth.user.roles ?? []);

const progress = (sprint: DashboardSprint): number => {
    const total = sprint.open_count + sprint.closed_count;

    return total === 0 ? 0 : Math.round((sprint.closed_count / total) * 100);
};
</script>

<template>
    <Head title="Inicio" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            :title="`Hola, ${firstName}`"
            description="Esto es lo que tienes pendiente."
        >
            <div
                v-if="roles.length"
                class="flex flex-wrap items-center gap-1.5 pt-2"
                aria-label="Tus roles"
            >
                <span class="text-xs text-muted-foreground">{{
                    roles.length > 1 ? 'Tus roles:' : 'Tu rol:'
                }}</span>
                <Badge
                    v-for="role in roles"
                    :key="role"
                    variant="secondary"
                    class="capitalize"
                    >{{ role }}</Badge
                >
            </div>
        </Heading>

        <section class="grid gap-4 sm:grid-cols-3" aria-label="Resumen">
            <div class="flex items-center gap-4 rounded-xl border p-4">
                <ListTodo class="size-8 text-primary" />
                <div>
                    <p class="text-2xl font-semibold">{{ stats.open }}</p>
                    <p class="text-sm text-muted-foreground">
                        Mis tareas abiertas
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-4 rounded-xl border p-4">
                <CircleAlert class="size-8 text-destructive" />
                <div>
                    <p class="text-2xl font-semibold">{{ stats.overdue }}</p>
                    <p class="text-sm text-muted-foreground">Vencidas</p>
                </div>
            </div>
            <div class="flex items-center gap-4 rounded-xl border p-4">
                <AlarmClock class="size-8 text-amber-500" />
                <div>
                    <p class="text-2xl font-semibold">{{ stats.due_soon }}</p>
                    <p class="text-sm text-muted-foreground">
                        Vencen en {{ due_soon_days }} días
                    </p>
                </div>
            </div>
        </section>

        <div class="grid gap-6 lg:grid-cols-[2fr_1fr]">
            <section class="flex flex-col gap-3">
                <h2 class="font-semibold">Mis tareas</h2>
                <p
                    v-if="tasks.length === 0"
                    class="rounded-xl border p-8 text-center text-sm text-muted-foreground"
                >
                    No tienes tareas abiertas como responsable. 🎉
                </p>
                <ul v-else class="divide-y rounded-xl border">
                    <li v-for="task in tasks" :key="task.id">
                        <Link
                            v-if="task.project"
                            :href="
                                TaskController.index(task.project.id, {
                                    query: { task: task.id },
                                })
                            "
                            class="flex flex-wrap items-center gap-x-3 gap-y-1 px-4 py-3 hover:bg-muted/50"
                        >
                            <span class="min-w-0 flex-1 truncate font-medium">{{
                                task.name
                            }}</span>
                            <EntityName
                                kind="project"
                                :name="task.project.name"
                                :avatar="task.project.avatar"
                                size="size-4"
                                class="text-xs text-muted-foreground"
                            />
                            <span
                                v-if="task.status"
                                class="inline-flex items-center gap-1 text-xs"
                            >
                                <span
                                    class="size-2 rounded-full"
                                    :style="{
                                        backgroundColor: task.status.color,
                                    }"
                                />
                                {{ task.status.name }}
                            </span>
                            <PriorityBadge
                                :priority="task.priority"
                                :label="task.priority_label"
                            />
                            <Badge v-if="task.is_overdue" variant="destructive"
                                >Vencida {{ task.end_date }}</Badge
                            >
                            <Badge
                                v-else-if="task.is_due_soon"
                                variant="secondary"
                            >
                                <CalendarClock /> {{ task.end_date }}
                            </Badge>
                            <span
                                v-else-if="task.end_date"
                                class="text-xs text-muted-foreground"
                                >{{ task.end_date }}</span
                            >
                        </Link>
                    </li>
                </ul>
            </section>

            <section class="flex flex-col gap-3">
                <h2 class="font-semibold">Sprints actuales</h2>
                <p
                    v-if="sprints.length === 0"
                    class="rounded-xl border p-6 text-sm text-muted-foreground"
                >
                    Tus proyectos no tienen sprints activos.
                </p>
                <Link
                    v-for="sprint in sprints"
                    :key="sprint.id"
                    :href="
                        sprint.project
                            ? TaskController.index(sprint.project.id, {
                                  query: { group: sprint.id },
                              })
                            : '#'
                    "
                    class="flex flex-col gap-2 rounded-xl border p-4 hover:bg-muted/50"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-medium">{{ sprint.name }}</span>
                        <EntityName
                            v-if="sprint.project"
                            kind="project"
                            :name="sprint.project.name"
                            :avatar="sprint.project.avatar"
                            size="size-4"
                            class="text-xs text-muted-foreground"
                        />
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ sprint.start_date }} → {{ sprint.end_date }}
                        <template v-if="sprint.days_left !== null">
                            · quedan {{ sprint.days_left }} días</template
                        >
                    </p>
                    <div
                        class="h-2 overflow-hidden rounded-full bg-muted"
                        role="progressbar"
                        :aria-valuenow="progress(sprint)"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        :aria-label="`Avance de ${sprint.name}`"
                    >
                        <div
                            class="h-full bg-primary"
                            :style="{ width: `${progress(sprint)}%` }"
                        />
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ sprint.closed_count }} cerradas ·
                        {{ sprint.open_count }} abiertas
                    </p>
                </Link>
            </section>
        </div>
    </div>
</template>
