<script setup lang="ts">
/**
 * Layout de las páginas sin sesión (login, registro, aceptar invitación...). Incluye el
 * Toaster para mostrar avisos del servidor (ej. "Se cerró la sesión de ...").
 */
import { Toaster } from '@/components/ui/sonner';
import AuthLayout from '@/layouts/auth/AuthSimpleLayout.vue';

const {
    title = '',
    description = '',
    wide = false,
} = defineProps<{
    title?: string;
    description?: string;
    wide?: boolean;
}>();
</script>

<template>
    <AuthLayout :title="title" :description="description" :wide="wide">
        <slot />
    </AuthLayout>
    <Toaster />
</template>
