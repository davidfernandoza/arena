<script setup lang="ts">
/**
 * Encabezado del menú lateral (identidad visual): logo de la empresa del usuario
 * (bloque V) o, si la empresa no tiene logo, sus iniciales. Sin empresa (plataforma)
 * se ve el ícono de Arena en su caja índigo. Al lado: "arena" y el nombre de la empresa.
 *
 * Con empresa, el logo es una tarjeta que gira: cada cierto tiempo se da vuelta y muestra
 * el ícono de Arena un momento. Con el puntero (o el dedo) encima de cualquier parte del
 * encabezado (logo, "arena" o nombre) se queda en Arena; al quitarlo vuelve al de la empresa. Con "reducir movimiento" del sistema no gira sola.
 */
import { usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import AppLogoMark from '@/components/AppLogoMark.vue';
import AppWordmark from '@/components/AppWordmark.vue';
import EntityAvatar from '@/components/common/EntityAvatar.vue';

const page = usePage();
const company = computed(() => page.props.auth.user?.company ?? null);

// Tiempos del giro automático: cada cuánto gira y cuánto se queda mostrando Arena.
const EVERY_MS = 8000;
const SHOW_ARENA_MS = 2500;

const hovered = ref(false);
const autoFlipped = ref(false);
// Arena visible: con el puntero encima, o durante el giro automático.
const showArena = computed(() => hovered.value || autoFlipped.value);

let interval: ReturnType<typeof setInterval> | undefined;
let timeout: ReturnType<typeof setTimeout> | undefined;

onMounted(() => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    interval = setInterval(() => {
        // Con el puntero encima ya se ve Arena: no se mezcla con el giro automático.
        if (hovered.value) {
            return;
        }

        autoFlipped.value = true;
        timeout = setTimeout(() => (autoFlipped.value = false), SHOW_ARENA_MS);
    }, EVERY_MS);
});

onBeforeUnmount(() => {
    clearInterval(interval);
    clearTimeout(timeout);
});

/** Al quitar el puntero vuelve el logo de la empresa (cancela un giro automático en curso). */
function leave(): void {
    hovered.value = false;
    autoFlipped.value = false;
    clearTimeout(timeout);
}
</script>

<template>
    <!-- Todo el encabezado (logo, "arena" y nombre) activa el giro al pasar el puntero o el dedo. -->
    <div
        class="flex min-w-0 flex-1 items-center gap-2"
        @pointerenter="hovered = true"
        @pointerleave="leave"
    >
        <div v-if="company" class="size-8 shrink-0 perspective-[600px]">
            <div
                class="relative size-full transition-transform duration-700 ease-in-out transform-3d motion-reduce:transition-none"
                :class="showArena ? 'rotate-y-180' : 'rotate-y-0'"
            >
                <!-- Frente: logo (o iniciales) de la empresa. -->
                <EntityAvatar
                    :src="company.logo"
                    :name="company.name"
                    class="absolute inset-0 backface-hidden"
                />
                <!-- Reverso: ícono de Arena. -->
                <AppLogoMark
                    class="absolute inset-0 rotate-y-180 backface-hidden"
                    aria-hidden="true"
                />
            </div>
        </div>
        <AppLogoMark v-else />
        <div class="ml-1 grid flex-1 text-left">
            <AppWordmark class="mb-0.5 truncate text-[15px]" />
            <span
                v-if="company"
                class="truncate text-xs leading-tight text-muted-foreground"
                >{{ company.name }}</span
            >
        </div>
    </div>
</template>
