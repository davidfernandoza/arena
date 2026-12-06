<script setup lang="ts">
/**
 * Ventana (modal) centrada para crear o editar un registro (bloque Y).
 * Reemplaza al antiguo panel lateral FormSheet con la misma interfaz:
 * el formulario va en el slot y se abre/cierra con v-model:open.
 * Si el formulario es largo, la ventana hace scroll por dentro.
 */
import { computed } from 'vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

const props = withDefaults(
    defineProps<{
        title: string;
        description?: string;
        /** Ancho: "md" (normal) o "xl" (formularios con muchas opciones, ej. roles, tareas). */
        size?: 'md' | 'xl';
    }>(),
    { description: undefined, size: 'md' },
);

const open = defineModel<boolean>('open', { required: true });

const width = computed(() =>
    props.size === 'xl' ? 'sm:max-w-2xl' : 'sm:max-w-lg',
);
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            :class="[
                width,
                'flex max-h-[90svh] flex-col gap-4 overflow-hidden',
            ]"
        >
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription v-if="description">{{
                    description
                }}</DialogDescription>
            </DialogHeader>
            <div class="-mx-6 overflow-y-auto px-6 pb-1">
                <slot />
            </div>
        </DialogContent>
    </Dialog>
</template>
