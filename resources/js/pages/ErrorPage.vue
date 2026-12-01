<script setup lang="ts">
/**
 * Página de error en español. Muestra el código de la petición para que el usuario
 * lo comparta con soporte (con él se encuentra el error en los logs y en Sentry).
 */
import { Head } from '@inertiajs/vue3';
import { useClipboard } from '@vueuse/core';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';

const props = defineProps<{
    status: number;
    requestId: string | null;
}>();

const messages: Record<number, { title: string; description: string }> = {
    403: {
        title: 'No tienes permiso',
        description:
            'No puedes ver o hacer esto. Si crees que es un error, pide acceso a un administrador.',
    },
    404: {
        title: 'No encontramos esta página',
        description:
            'Puede que el enlace esté mal o que el contenido se haya eliminado.',
    },
    429: {
        title: 'Demasiadas solicitudes',
        description: 'Espera un momento e inténtalo de nuevo.',
    },
    500: {
        title: 'Algo salió mal',
        description:
            'Tuvimos un problema. Ya quedó registrado; si se repite, comparte el código con soporte.',
    },
    503: {
        title: 'Estamos en mantenimiento',
        description: 'Volvemos en unos minutos.',
    },
};

const message = computed(() => messages[props.status] ?? messages[500]);
const { copy, copied } = useClipboard({ legacy: true });
</script>

<template>
    <Head :title="message.title" />

    <main
        class="flex min-h-screen flex-col items-center justify-center gap-4 bg-muted/40 p-6 text-center"
    >
        <AppLogoIcon class="size-10 fill-current text-muted-foreground" />
        <p class="text-sm font-semibold text-muted-foreground">
            Error {{ status }}
        </p>
        <h1 class="text-2xl font-semibold">{{ message.title }}</h1>
        <p class="max-w-md text-muted-foreground">{{ message.description }}</p>
        <button
            v-if="requestId"
            type="button"
            class="rounded-md border bg-background px-3 py-1 font-mono text-xs hover:bg-muted"
            :title="'Copiar código'"
            @click="copy(requestId)"
        >
            {{ copied ? 'Código copiado' : `Código: ${requestId}` }}
        </button>
        <Button as-child><a :href="dashboard.url()">Ir al inicio</a></Button>
    </main>
</template>
