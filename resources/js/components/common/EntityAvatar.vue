<script setup lang="ts">
/**
 * Avatar cuadrado (bordes redondeados) de un proyecto, team o empresa: su imagen, o las
 * iniciales del nombre en índigo si se guardó sin imagen. El tamaño se pasa con la prop
 * "size" (por defecto size-8). El ícono por defecto solo se ve en el campo para elegir
 * la imagen (ImageCropField), no al mostrar el registro ya guardado.
 */
import { getInitials } from '@/composables/useInitials';

withDefaults(
    defineProps<{
        /** URL de la imagen o null. */
        src?: string | null;
        /** Nombre (texto alternativo y de donde salen las iniciales). */
        name: string;
        /** Clase de tamaño (ej. size-5, size-7, size-12). */
        size?: string;
    }>(),
    { src: null, size: 'size-8' },
);
</script>

<template>
    <span
        :class="size"
        class="@container flex shrink-0 items-center justify-center overflow-hidden rounded-md border bg-secondary"
    >
        <img v-if="src" :src="src" :alt="name" class="size-full object-cover" />
        <span
            v-else
            class="text-[40cqw] leading-none font-semibold text-brand-500 dark:text-brand-300"
            :aria-label="name"
            >{{ getInitials(name) }}</span
        >
    </span>
</template>
