<script setup lang="ts">
/**
 * Encabezado del menú lateral (identidad visual): logo de la empresa del usuario
 * (bloque V) o el ícono de Arena en su caja índigo, con "arena" y el nombre de la empresa.
 */
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogoMark from '@/components/AppLogoMark.vue';
import AppWordmark from '@/components/AppWordmark.vue';

const page = usePage();
const company = computed(() => page.props.auth.user?.company ?? null);
</script>

<template>
    <img
        v-if="company?.logo"
        :src="company.logo"
        :alt="`Logo de ${company.name}`"
        class="size-8 shrink-0 rounded-md object-cover"
    />
    <AppLogoMark v-else />
    <div class="ml-1 grid flex-1 text-left">
        <AppWordmark class="mb-0.5 truncate text-[15px]" />
        <span
            v-if="company"
            class="truncate text-xs leading-tight text-muted-foreground"
            >{{ company.name }}</span
        >
    </div>
</template>
