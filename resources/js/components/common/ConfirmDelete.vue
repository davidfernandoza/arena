<script setup lang="ts">
/**
 * Botón + diálogo de confirmación para borrar un registro (o confirmar otra acción
 * importante con destructive=false).
 * Recibe la ruta de Wayfinder (ej. destroy(team)) y la ejecuta al confirmar.
 */
import { router } from '@inertiajs/vue3';
import type { UrlMethodPair } from '@inertiajs/core';
import { ref } from 'vue';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';

const props = withDefaults(
    defineProps<{
        action: UrlMethodPair;
        title?: string;
        description?: string;
        confirmText?: string;
        destructive?: boolean;
    }>(),
    {
        title: '¿Eliminar este registro?',
        description:
            'Esta acción se puede revertir solo restaurando el registro.',
        confirmText: 'Eliminar',
        destructive: true,
    },
);

const emit = defineEmits<{ deleted: [] }>();

const processing = ref(false);

function confirm(): void {
    router.visit(props.action, {
        preserveScroll: true,
        onStart: () => (processing.value = true),
        onSuccess: () => emit('deleted'),
        onFinish: () => (processing.value = false),
    });
}
</script>

<template>
    <AlertDialog>
        <AlertDialogTrigger as-child>
            <slot />
        </AlertDialogTrigger>
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>{{ title }}</AlertDialogTitle>
                <AlertDialogDescription>{{
                    description
                }}</AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel>Cancelar</AlertDialogCancel>
                <AlertDialogAction
                    :class="
                        destructive
                            ? 'bg-destructive text-white hover:bg-destructive/90'
                            : ''
                    "
                    :disabled="processing"
                    @click="confirm"
                >
                    {{ confirmText }}
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
