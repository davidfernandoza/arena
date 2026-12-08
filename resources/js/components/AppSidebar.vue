<script setup lang="ts">
/**
 * Menú lateral. Dentro de un proyecto (/projects/{id}/...) el menú se colapsa solo para
 * dar espacio a las tareas; si se abre, flota encima del contenido (overlay) sin moverlo,
 * y se vuelve a cerrar al hacer clic afuera o al navegar. Al salir del proyecto vuelve
 * como la persona lo tenía (preferencia guardada en la cookie del menú).
 */
import { Link, usePage } from '@inertiajs/vue3';
import { useEventListener } from '@vueuse/core';
import { computed, watch } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavNotifications from '@/components/NavNotifications.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { SIDEBAR_COOKIE_NAME } from '@/components/ui/sidebar/utils';
import { useMainNavigation } from '@/composables/useMainNavigation';
import { dashboard } from '@/routes';

const mainNavItems = useMainNavigation();
const page = usePage();
const { open } = useSidebar();

const inProject = computed(() => /^\/projects\/\d+(\/|\?|$)/.test(page.url));

/** Preferencia de la persona fuera de los proyectos (cookie que guarda el menú). */
const preferredOpen = (): boolean =>
    !document.cookie.includes(`${SIDEBAR_COOKIE_NAME}=false`);

// Entrar o navegar dentro de un proyecto: colapsado. Salir: como lo tenía la persona.
// Se cambia "open" sin tocar la cookie para no pisar su preferencia.
watch(
    () => page.url,
    () => {
        open.value = inProject.value ? false : preferredOpen();
    },
    { immediate: true },
);

// Abierto encima del contenido: clic afuera lo cierra.
useEventListener(document, 'pointerdown', (event: PointerEvent) => {
    const target = event.target as Element | null;

    if (
        inProject.value &&
        open.value &&
        !target?.closest(
            '[data-slot="sidebar"], [data-sidebar="trigger"], [data-reka-popper-content-wrapper], [data-tour-ui]',
        )
    ) {
        open.value = false;
    }
});
</script>

<template>
    <Sidebar collapsible="icon" variant="inset" :overlay="inProject">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <!-- Abajo del todo, fuera de los módulos: notificaciones y la persona. -->
        <SidebarFooter>
            <NavNotifications />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
</template>
