<script setup lang="ts">
/**
 * Encabezado del menú lateral: logo de la empresa del usuario (bloque V) o el
 * ícono de Arena, con el nombre de la app y de la empresa.
 */
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';

const page = usePage();
const name = page.props.name;
const company = computed(() => page.props.auth.user?.company ?? null);
</script>

<template>
    <img
        v-if="company?.logo"
        :src="company.logo"
        :alt="`Logo de ${company.name}`"
        class="size-8 shrink-0 rounded-md object-cover"
    />
    <div
        v-else
        class="flex aspect-square size-8 items-center justify-center rounded-md bg-sidebar-primary text-sidebar-primary-foreground"
    >
        <AppLogoIcon class="size-5 fill-current text-white dark:text-black" />
    </div>
    <div class="ml-1 grid flex-1 text-left text-sm">
        <span class="mb-0.5 truncate leading-tight font-semibold">{{
            name
        }}</span>
        <span
            v-if="company"
            class="truncate text-xs leading-tight text-muted-foreground"
            >{{ company.name }}</span
        >
    </div>
</template>
