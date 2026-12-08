<script setup lang="ts">
/**
 * Nombre de un proyecto, team o persona con su avatar al lado (imagen o iniciales).
 * Personas (kind "user"): avatar redondo (UserAvatar); proyectos y teams: cuadrado.
 * Usar en todo lugar donde se muestre el nombre de un proyecto o team: listas, celdas,
 * badges, encabezados, árboles. sin imagen se ven las iniciales.
 */
import EntityAvatar from '@/components/common/EntityAvatar.vue';
import UserAvatar from '@/components/common/UserAvatar.vue';

withDefaults(
    defineProps<{
        kind: 'project' | 'team' | 'user';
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
        <UserAvatar
            v-if="kind === 'user'"
            :user="{ full_name: name, avatar }"
            :size="size"
        />
        <EntityAvatar v-else :src="avatar" :name="name" :size="size" />
        <span class="truncate">{{ name }}</span>
    </span>
</template>
