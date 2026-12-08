<script setup lang="ts">
/**
 * Cantidad de miembros de un team ("3 miembros"). Al pasar el puntero por el número se
 * ve un title con solo el primer nombre de cada miembro ("Ana, Juan, María").
 * Se usa en la pantalla Teams, en el paso "Teams" del asistente y en el selector de
 * teams (MultiSelect). compact = ícono + número, para etiquetas pequeñas.
 */
import { UsersRound } from '@lucide/vue';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        /** Nombres completos de los miembros. */
        names: string[];
        /** Versión corta (ícono + número) para etiquetas. */
        compact?: boolean;
    }>(),
    { compact: false },
);

// Primer nombre = primera palabra del nombre completo. Si el nombre viene marcado como
// el usuario con sesión ("Ana Pérez (Yo)"), se conserva la marca: "Ana (Yo)".
const ME = ' (Yo)';
const firstNames = computed(() =>
    props.names
        .map((name) => {
            const first = name.trim().split(/\s+/u)[0] ?? '';

            return first && name.endsWith(ME) ? `${first}${ME}` : first;
        })
        .filter(Boolean)
        .join(', '),
);
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center gap-1 text-muted-foreground"
        :class="{ 'cursor-help': names.length }"
        :title="firstNames || 'Sin miembros'"
    >
        <template v-if="compact">
            <UsersRound class="size-3" />{{ names.length }}
        </template>
        <template v-else>
            {{ names.length }}
            {{ names.length === 1 ? 'miembro' : 'miembros' }}
        </template>
    </span>
</template>
