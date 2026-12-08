<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogoMark from '@/components/AppLogoMark.vue';
import AppWordmark from '@/components/AppWordmark.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
    /** Más ancho (max-w-2xl) para formularios en 2 columnas (ej. aceptar invitación). */
    wide?: boolean;
}>();
</script>

<template>
    <div
        class="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10"
    >
        <div class="w-full" :class="wide ? 'max-w-2xl' : 'max-w-sm'">
            <div class="flex flex-col gap-8">
                <div class="flex flex-col items-center gap-4">
                    <Link
                        :href="home()"
                        class="flex flex-col items-center gap-2 font-medium"
                    >
                        <span class="mb-1 flex items-center gap-2.5">
                            <AppLogoMark class="size-10 rounded-lg" />
                            <AppWordmark
                                class="text-3xl text-brand-950 dark:text-white"
                            />
                        </span>
                        <span class="sr-only">{{ title }}</span>
                    </Link>
                    <div class="space-y-2 text-center">
                        <h1 class="text-2xl font-bold">{{ title }}</h1>
                        <p class="text-center text-sm text-muted-foreground">
                            {{ description }}
                        </p>
                    </div>
                </div>
                <slot />
            </div>
        </div>
    </div>
</template>
