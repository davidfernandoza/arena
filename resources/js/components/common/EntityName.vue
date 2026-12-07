<script setup lang="ts">
/**
 * Nombre de un proyecto o team con su avatar al lado (imagen o ícono por defecto).
 * Usar en todo lugar donde se muestre el nombre de un proyecto o team: listas, celdas,
 * badges, encabezados, árboles. kind decide el ícono por defecto.
 */
import { FolderKanban, UsersRound } from '@lucide/vue';
import EntityAvatar from '@/components/common/EntityAvatar.vue';

withDefaults(
    defineProps<{
        kind: 'project' | 'team';
        name: string;
        /** URL del avatar o null/undefined (se ve el ícono por defecto). */
        avatar?: string | null;
        /** Tamaño de la miniatura (clase size-*). */
        size?: string;
    }>(),
    { avatar: null, size: 'size-5' },
);
</script>

<template>
    <span class="inline-flex min-w-0 items-center gap-1.5 align-middle">
        <EntityAvatar
            :src="avatar"
            :name="name"
            :icon="kind === 'project' ? FolderKanban : UsersRound"
            :size="size"
        />
        <span class="truncate">{{ name }}</span>
    </span>
</template>
