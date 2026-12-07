<script setup lang="ts">
/**
 * Menú principal del sidebar. Los items con "children" (ej. Proyectos) muestran un
 * submenú desplegable: el nombre lleva al listado y la flecha abre/cierra la lista.
 * El submenú arranca abierto si la página actual es de esa sección.
 * Con el sidebar colapsado (solo íconos) el submenú se oculta y el ícono lleva al listado.
 */
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from '@lucide/vue';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuAction,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
} from '@/components/ui/sidebar';
import EntityAvatar from '@/components/common/EntityAvatar.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavItem } from '@/types';

defineProps<{
    items: NavItem[];
}>();

const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <SidebarGroup class="px-2 py-0">
        <!-- Título a la izquierda; los botones van indentados debajo (pl-3). -->
        <SidebarGroupLabel>Plataforma</SidebarGroupLabel>
        <SidebarMenu class="pl-3 group-data-[collapsible=icon]:pl-0">
            <template v-for="item in items" :key="item.title">
                <Collapsible
                    v-if="item.children?.length"
                    as-child
                    :default-open="isCurrentOrParentUrl(item.href)"
                >
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            as-child
                            :is-active="isCurrentUrl(item.href)"
                            :tooltip="item.title"
                        >
                            <Link :href="item.href">
                                <component :is="item.icon" />
                                <span>{{ item.title }}</span>
                            </Link>
                        </SidebarMenuButton>
                        <CollapsibleTrigger as-child>
                            <SidebarMenuAction
                                class="transition-transform data-[state=open]:rotate-90"
                                :aria-label="`Ver ${item.title.toLowerCase()}`"
                            >
                                <ChevronRight />
                            </SidebarMenuAction>
                        </CollapsibleTrigger>
                        <CollapsibleContent>
                            <!-- Submenú: la línea arranca en la columna del texto del padre. -->
                            <SidebarMenuSub class="mx-0 mr-1 ml-8 px-2">
                                <SidebarMenuSubItem
                                    v-for="child in item.children"
                                    :key="child.title + String(child.href)"
                                >
                                    <SidebarMenuSubButton
                                        as-child
                                        :is-active="isCurrentUrl(child.href)"
                                    >
                                        <Link :href="child.href">
                                            <EntityAvatar
                                                v-if="child.icon"
                                                :src="child.avatar"
                                                :name="child.title"
                                                :icon="child.icon"
                                                size="size-5"
                                            />
                                            <span class="truncate">{{
                                                child.title
                                            }}</span>
                                        </Link>
                                    </SidebarMenuSubButton>
                                </SidebarMenuSubItem>
                            </SidebarMenuSub>
                        </CollapsibleContent>
                    </SidebarMenuItem>
                </Collapsible>

                <SidebarMenuItem v-else>
                    <SidebarMenuButton
                        as-child
                        :is-active="isCurrentUrl(item.href)"
                        :tooltip="item.title"
                    >
                        <Link :href="item.href">
                            <component :is="item.icon" />
                            <span>{{ item.title }}</span>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </template>
        </SidebarMenu>
    </SidebarGroup>
</template>
