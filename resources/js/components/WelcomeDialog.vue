<script setup lang="ts">
/**
 * Modal de bienvenida: se abre una sola vez por persona, al terminar el registro
 * (prop compartida showWelcome, ver HandleInertiaRequests).
 *
 * - "Hacer el recorrido": marca como visto e inicia el tutorial (AppTour).
 * - "Ahora no" / cerrar: marca como visto (POST /welcome) y no vuelve a salir.
 */
import { router, usePage } from '@inertiajs/vue3';
import { Compass } from '@lucide/vue';
import { ref, watch } from 'vue';
import WelcomeController from '@/actions/App/Http/Controllers/WelcomeController';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useTour } from '@/composables/useTour';

const page = usePage();
const tour = useTour();
const open = ref(false);

watch(
    () =>
        page.props.showWelcome === true &&
        !page.props.auth.user?.must_change_password,
    (show) => {
        open.value = show;
    },
    { immediate: true },
);

function close(startTour: boolean): void {
    open.value = false;
    router.post(
        WelcomeController.store.url(),
        {},
        { preserveScroll: true, preserveState: true, only: ['showWelcome'] },
    );

    if (startTour) {
        tour.start();
    }
}
</script>

<template>
    <Dialog
        :open="open"
        @update:open="(value: boolean) => !value && close(false)"
    >
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle
                    >¡Bienvenido a Arena,
                    {{ page.props.auth.user?.full_name }}!</DialogTitle
                >
                <DialogDescription>
                    Tu cuenta ya está lista. Aquí organizas los proyectos, las
                    tareas, los documentos y los formularios de tu empresa en un
                    solo lugar.
                </DialogDescription>
            </DialogHeader>
            <p class="text-sm text-muted-foreground">
                ¿Quieres un recorrido rápido para ver dónde está cada cosa? Lo
                puedes repetir cuando quieras desde tu menú, en "Ver recorrido".
            </p>
            <DialogFooter class="gap-2">
                <Button variant="ghost" @click="close(false)">Ahora no</Button>
                <Button @click="close(true)">
                    <Compass /> Hacer el recorrido
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
