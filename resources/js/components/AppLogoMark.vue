<script setup lang="ts">
/**
 * Ícono de Arena dentro de su caja índigo (variante "ícono app" de la identidad
 * visual). El tamaño de la caja se pasa por class (por defecto size-8).
 */
import AppLogoIcon from '@/components/AppLogoIcon.vue';
</script>

<template>
    <div
        class="flex aspect-square size-8 shrink-0 items-center justify-center rounded-md bg-brand-500 text-white"
    >
        <AppLogoIcon class="size-[58%] fill-current" />
    </div>
</template>
