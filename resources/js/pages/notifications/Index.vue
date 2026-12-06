<script setup lang="ts">
/**
 * Módulo "Notificaciones" (bloque A): todos los avisos de la persona, paginados, con
 * filtros (solo no leídas, tipo, proyecto). Clic = ir a la tarea (queda leído);
 * botón para marcar leído / no leído; "Marcar todas como leídas".
 */
import { Head, Link, router } from '@inertiajs/vue3';
import { CheckCheck, Mail, MailOpen } from '@lucide/vue';
import NotificationController from '@/actions/App/Http/Controllers/NotificationController';
import DataTable from '@/components/common/DataTable.vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useUrlQuery } from '@/composables/useUrlQuery';
import type { NotificationRow, Paginated, SelectOption } from '@/types';

defineProps<{
    notifications: Paginated<NotificationRow>;
    filters: { unread?: string | boolean; type?: string; project?: string };
    typeOptions: { value: string; label: string }[];
    projectOptions: SelectOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Notificaciones', href: NotificationController.index() },
        ],
    },
});

const { visit } = useUrlQuery();

const columns = [
    { key: 'message', label: 'Aviso' },
    { key: 'event_label', label: 'Tipo' },
    { key: 'project_name', label: 'Proyecto' },
    { key: 'created_at_diff', label: 'Cuándo' },
    { key: 'actions', label: '' },
];

function toggle(row: NotificationRow): void {
    router.patch(
        NotificationController.toggle.url(row.id),
        { read: !row.is_read },
        { preserveScroll: true },
    );
}

function readAll(): void {
    router.post(
        NotificationController.readAll.url(),
        {},
        { preserveScroll: true },
    );
}

const selectClass =
    'h-9 rounded-md border border-input bg-transparent px-2 text-sm dark:bg-input/30';
</script>

<template>
    <Head title="Notificaciones" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            title="Notificaciones"
            description="Los avisos de tus proyectos. Eliges cómo te llegan en Configuración → Notificaciones."
        />

        <DataTable
            :columns="columns"
            :rows="notifications"
            :searchable="false"
            empty-text="No hay notificaciones con estos filtros."
        >
            <template #toolbar>
                <label class="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        class="size-4 accent-primary"
                        :checked="
                            filters.unread === true ||
                            filters.unread === '1' ||
                            filters.unread === 'true'
                        "
                        @change="
                            visit({
                                unread: ($event.target as HTMLInputElement)
                                    .checked
                                    ? 1
                                    : null,
                                page: null,
                            })
                        "
                    />
                    Solo no leídas
                </label>
                <select
                    :value="filters.type ?? ''"
                    aria-label="Tipo"
                    :class="selectClass"
                    @change="
                        visit({
                            type: ($event.target as HTMLSelectElement).value,
                            page: null,
                        })
                    "
                >
                    <option value="">Todos los tipos</option>
                    <option
                        v-for="option in typeOptions"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
                <select
                    :value="filters.project ?? ''"
                    aria-label="Proyecto"
                    :class="selectClass"
                    @change="
                        visit({
                            project: ($event.target as HTMLSelectElement).value,
                            page: null,
                        })
                    "
                >
                    <option value="">Todos los proyectos</option>
                    <option
                        v-for="option in projectOptions"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
                <Button variant="outline" class="ml-auto" @click="readAll">
                    <CheckCheck /> Marcar todas como leídas
                </Button>
            </template>
            <template #cell-message="{ row }">
                <Link
                    :href="NotificationController.open(row.id)"
                    class="flex items-start gap-2 hover:underline"
                    :class="{ 'font-medium': !row.is_read }"
                >
                    <span
                        class="mt-1.5 size-2 shrink-0 rounded-full"
                        :class="row.is_read ? 'bg-transparent' : 'bg-red-600'"
                    />
                    {{ row.message }}
                </Link>
            </template>
            <template #cell-event_label="{ row }">
                <Badge variant="outline">{{ row.event_label }}</Badge>
            </template>
            <template #cell-project_name="{ row }">
                <span class="text-muted-foreground">{{
                    row.project_name ?? '—'
                }}</span>
            </template>
            <template #cell-actions="{ row }">
                <Button
                    variant="ghost"
                    size="icon"
                    :aria-label="
                        row.is_read
                            ? 'Marcar como no leída'
                            : 'Marcar como leída'
                    "
                    :title="
                        row.is_read
                            ? 'Marcar como no leída'
                            : 'Marcar como leída'
                    "
                    @click="toggle(row)"
                >
                    <Mail v-if="row.is_read" class="size-4" />
                    <MailOpen v-else class="size-4" />
                </Button>
            </template>
        </DataTable>
    </div>
</template>
