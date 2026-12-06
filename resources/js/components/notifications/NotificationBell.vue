<script setup lang="ts">
/**
 * Campanita (bloque A): muestra cuántos avisos faltan por leer y, al abrirla, los
 * últimos avisos. Clic en uno = se marca leído y lleva a su tarea. "Marcar todas
 * como leídas" y "Ver todas" (módulo Notificaciones).
 */
import { Link, router, usePage } from '@inertiajs/vue3';
import { Bell } from '@lucide/vue';
import { computed, ref } from 'vue';
import NotificationController from '@/actions/App/Http/Controllers/NotificationController';
import { Button } from '@/components/ui/button';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import type { NotificationRow } from '@/types';

const page = usePage();
const unread = computed(() => Number(page.props.unreadNotifications ?? 0));

const items = ref<NotificationRow[]>([]);
const loading = ref(false);

/** Pide los últimos avisos al abrir (JSON, sin recargar la página). */
async function load(open: boolean): Promise<void> {
    if (!open) {
        return;
    }

    loading.value = true;

    try {
        const response = await fetch(NotificationController.recent.url(), {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });

        if (response.ok) {
            const body = (await response.json()) as { data: NotificationRow[] };
            items.value = body.data;
        }
    } finally {
        loading.value = false;
    }
}

function readAll(): void {
    router.post(
        NotificationController.readAll.url(),
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                items.value = items.value.map((item) => ({
                    ...item,
                    is_read: true,
                }));
            },
        },
    );
}
</script>

<template>
    <Popover @update:open="load">
        <PopoverTrigger as-child>
            <Button
                variant="ghost"
                size="icon"
                class="relative"
                :aria-label="
                    unread
                        ? `Notificaciones: ${unread} sin leer`
                        : 'Notificaciones'
                "
            >
                <Bell class="size-5" />
                <span
                    v-if="unread"
                    class="absolute -top-0.5 -right-0.5 flex min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] leading-4 font-semibold text-white"
                    >{{ unread > 99 ? '99+' : unread }}</span
                >
            </Button>
        </PopoverTrigger>
        <PopoverContent align="end" class="w-80 p-0">
            <div class="flex items-center justify-between border-b px-3 py-2">
                <span class="text-sm font-semibold">Notificaciones</span>
                <button
                    v-if="unread"
                    type="button"
                    class="text-xs text-muted-foreground hover:text-foreground hover:underline"
                    @click="readAll"
                >
                    Marcar todas como leídas
                </button>
            </div>
            <p
                v-if="loading && !items.length"
                class="p-4 text-center text-sm text-muted-foreground"
            >
                Cargando...
            </p>
            <p
                v-else-if="!items.length"
                class="p-4 text-center text-sm text-muted-foreground"
            >
                No tienes notificaciones.
            </p>
            <ul v-else class="max-h-96 divide-y overflow-y-auto">
                <li v-for="item in items" :key="item.id">
                    <Link
                        :href="NotificationController.open(item.id)"
                        class="flex gap-2 px-3 py-2 text-sm hover:bg-muted"
                        :class="{ 'bg-primary/5': !item.is_read }"
                    >
                        <span
                            class="mt-1.5 size-2 shrink-0 rounded-full"
                            :class="
                                item.is_read ? 'bg-transparent' : 'bg-red-600'
                            "
                        />
                        <span class="flex min-w-0 flex-col">
                            <span class="line-clamp-2">{{ item.message }}</span>
                            <span class="text-xs text-muted-foreground"
                                >{{ item.project_name ?? item.event_label }} ·
                                {{ item.created_at_diff }}</span
                            >
                        </span>
                    </Link>
                </li>
            </ul>
            <Link
                :href="NotificationController.index()"
                class="block border-t px-3 py-2 text-center text-sm hover:bg-muted"
            >
                Ver todas
            </Link>
        </PopoverContent>
    </Popover>
</template>
