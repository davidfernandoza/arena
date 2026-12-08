<script setup lang="ts">
/**
 * Recorrido guiado (tutorial paso a paso) por el menú del sistema.
 *
 * Qué hace:
 * - Oscurece la pantalla y resalta el elemento del paso (data-tour="<id>"), con una
 *   tarjeta al lado: título, explicación, "Anterior", "Siguiente" y "Saltar".
 * - Abre el menú lateral mientras dura (en celular, el menú desplegable).
 * - Salta los pasos cuyo elemento no existe (módulos sin permiso).
 * - Esc cierra; flechas izquierda/derecha cambian de paso.
 *
 * Quién lo usa: AppSidebarLayout / AppHeaderLayout. Lo inicia WelcomeDialog o
 * "Ver recorrido" del menú de la persona (useTour().start()).
 */
import { useEventListener } from '@vueuse/core';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { useSidebar } from '@/components/ui/sidebar';
import { tourSteps, useTour } from '@/composables/useTour';
import type { TourStep } from '@/composables/useTour';

const { active, stop } = useTour();
// AppHeaderLayout no tiene menú lateral (sin contexto): el recorrido funciona igual.
const sidebar = (() => {
    try {
        return useSidebar();
    } catch {
        return null;
    }
})();

const steps = ref<TourStep[]>([]);
const index = ref(0);
const rect = ref<DOMRect | null>(null);
let frame = 0;

const step = computed(() => steps.value[index.value]);
const isLast = computed(() => index.value === steps.value.length - 1);

const findTarget = (target?: string): Element | null =>
    target ? document.querySelector(`[data-tour="${target}"]`) : null;

/** Sigue la posición del elemento (el menú se anima al abrirse). */
function track(): void {
    const element = findTarget(step.value?.target);
    rect.value = element ? element.getBoundingClientRect() : null;
    frame = requestAnimationFrame(track);
}

watch(
    active,
    (isActive) => {
        cancelAnimationFrame(frame);

        if (!isActive) {
            return;
        }

        if (sidebar?.isMobile.value) {
            sidebar.setOpenMobile(true);
        } else if (sidebar) {
            sidebar.open.value = true;
        }

        // Solo los pasos que existen en pantalla para esta persona.
        steps.value = tourSteps.filter(
            (item) => !item.target || findTarget(item.target) !== null,
        );
        index.value = 0;
        track();
    },
    { immediate: true },
);

onBeforeUnmount(() => cancelAnimationFrame(frame));

function next(): void {
    if (isLast.value) {
        stop();
    } else {
        index.value++;
        findTarget(step.value?.target)?.scrollIntoView({ block: 'nearest' });
    }
}

function previous(): void {
    if (index.value > 0) {
        index.value--;
    }
}

useEventListener(document, 'keydown', (event: KeyboardEvent) => {
    if (!active.value) {
        return;
    }

    if (event.key === 'Escape') {
        stop();
    } else if (event.key === 'ArrowRight') {
        next();
    } else if (event.key === 'ArrowLeft') {
        previous();
    }
});

const PAD = 6;
const CARD_WIDTH = 320;

/** Recuadro resaltado (la sombra gigante oscurece el resto). */
const highlightStyle = computed(() =>
    rect.value
        ? {
              top: `${rect.value.top - PAD}px`,
              left: `${rect.value.left - PAD}px`,
              width: `${rect.value.width + PAD * 2}px`,
              height: `${rect.value.height + PAD * 2}px`,
          }
        : null,
);

/** Tarjeta a la derecha del elemento (o centrada si no hay elemento / no cabe). */
const cardStyle = computed(() => {
    const r = rect.value;

    if (!r || r.right + 16 + CARD_WIDTH > window.innerWidth) {
        return r
            ? {
                  top: `${Math.min(r.bottom + 12, window.innerHeight - 220)}px`,
                  left: '50%',
                  transform: 'translateX(-50%)',
              }
            : {
                  top: '50%',
                  left: '50%',
                  transform: 'translate(-50%, -50%)',
              };
    }

    return {
        top: `${Math.max(12, Math.min(r.top - 8, window.innerHeight - 220))}px`,
        left: `${r.right + 16}px`,
    };
});
</script>

<template>
    <Teleport to="body">
        <div
            v-if="active && step"
            data-tour-ui
            class="fixed inset-0 z-[100]"
            role="dialog"
            aria-modal="true"
            :aria-label="step.title"
        >
            <!-- Fondo: sin elemento, oscurece todo; con elemento, la sombra del recuadro. -->
            <div v-if="!highlightStyle" class="absolute inset-0 bg-black/50" />
            <div
                v-else
                class="pointer-events-none absolute rounded-lg ring-2 ring-primary transition-all duration-200"
                :style="{
                    ...highlightStyle,
                    boxShadow: '0 0 0 9999px rgb(0 0 0 / 0.5)',
                }"
            />
            <div
                class="absolute grid gap-3 rounded-lg border bg-popover p-4 text-popover-foreground shadow-lg"
                :style="{ ...cardStyle, width: `${CARD_WIDTH}px` }"
            >
                <div class="grid gap-1">
                    <p class="text-xs text-muted-foreground">
                        Paso {{ index + 1 }} de {{ steps.length }}
                    </p>
                    <h2 class="text-base font-semibold">{{ step.title }}</h2>
                    <p class="text-sm text-muted-foreground">
                        {{ step.text }}
                    </p>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <Button
                        v-if="!isLast"
                        variant="ghost"
                        size="sm"
                        @click="stop"
                        >Saltar</Button
                    >
                    <span v-else />
                    <div class="flex gap-2">
                        <Button
                            v-if="index > 0"
                            variant="outline"
                            size="sm"
                            @click="previous"
                            >Anterior</Button
                        >
                        <Button size="sm" @click="next">{{
                            isLast ? 'Terminar' : 'Siguiente'
                        }}</Button>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>
