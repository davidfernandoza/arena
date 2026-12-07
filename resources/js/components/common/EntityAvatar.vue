<script setup lang="ts">
/**
 * Avatar cuadrado (bordes redondeados) de un proyecto o team: su imagen, o un ícono
 * por defecto en índigo si no tiene. El tamaño se pasa con la prop "size" (por defecto size-8).
 * Se usa en listas, encabezados y en el submenú de proyectos del menú lateral.
 */
import type { LucideIcon } from '@lucide/vue';

withDefaults(
    defineProps<{
        /** URL de la imagen o null. */
        src?: string | null;
        /** Nombre (texto alternativo). */
        name: string;
        /** Ícono por defecto cuando no hay imagen. */
        icon: LucideIcon;
        /** Clase de tamaño (ej. size-5, size-7, size-12). */
        size?: string;
    }>(),
    { src: null, size: 'size-8' },
);
</script>

<template>
    <span
        :class="size"
        class="flex shrink-0 items-center justify-center overflow-hidden rounded-md border bg-secondary"
    >
        <img v-if="src" :src="src" :alt="name" class="size-full object-cover" />
        <component
            :is="icon"
            v-else
            class="size-1/2 text-brand-500 dark:text-brand-300"
            :aria-label="name"
        />
    </span>
</template>
