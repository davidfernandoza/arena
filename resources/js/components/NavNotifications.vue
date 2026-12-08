<script setup lang="ts">
/**
 * Botón "Notificaciones" fijo al fondo del menú lateral, separado de los módulos (va en
 * SidebarFooter, encima de la persona). Muestra cuántos avisos sin leer hay
 * (prop compartida unreadNotifications). Sin permiso: cada uno ve los suyos.
 */
import { Link, usePage } from '@inertiajs/vue3';
import { Bell } from '@lucide/vue';
import { computed } from 'vue';
import NotificationController from '@/actions/App/Http/Controllers/NotificationController';
import {
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';

const page = usePage();
const { isCurrentUrl } = useCurrentUrl();
const unread = computed(() => Number(page.props.unreadNotifications ?? 0));
const href = NotificationController.index();
</script>

<template>
    <SidebarMenu>
        <SidebarMenuItem data-tour="Notificaciones">
            <SidebarMenuButton
                as-child
                :is-active="isCurrentUrl(href)"
                tooltip="Notificaciones"
            >
                <Link :href="href">
                    <Bell />
                    <span>Notificaciones</span>
                </Link>
            </SidebarMenuButton>
            <SidebarMenuBadge v-if="unread > 0">
                {{ unread > 99 ? '99+' : unread }}
            </SidebarMenuBadge>
        </SidebarMenuItem>
    </SidebarMenu>
</template>
