<script setup lang="ts">
/**
 * Foto de perfil redonda de una persona; si no tiene foto muestra sus iniciales.
 * Se usa en listas, comentarios y responsables de tareas (bloque V).
 */
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/composables/useInitials';

withDefaults(
    defineProps<{
        user: { full_name: string; avatar?: string | null };
        /** Clases de tamaño (ej. "size-6"). */
        size?: string;
    }>(),
    { size: 'size-8' },
);

const { getInitials } = useInitials();
</script>

<template>
    <Avatar :class="[size, 'shrink-0 overflow-hidden rounded-full']">
        <AvatarImage
            v-if="user.avatar"
            :src="user.avatar"
            :alt="user.full_name"
        />
        <AvatarFallback
            class="rounded-full bg-secondary text-[0.7em] font-semibold text-secondary-foreground"
        >
            {{ getInitials(user.full_name) }}
        </AvatarFallback>
    </Avatar>
</template>
