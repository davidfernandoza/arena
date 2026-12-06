<script setup lang="ts">
/**
 * Muestra texto con formato ya limpiado por el servidor (RichText::sanitize).
 * Solo se usa con HTML que viene de la base de datos sanitizado; nunca con texto
 * escrito por el navegador sin pasar por el servidor.
 */
defineProps<{ html: string | null; emptyText?: string }>();
</script>

<template>
    <!-- eslint-disable-next-line vue/no-v-html -- HTML sanitizado en el servidor (lista blanca). -->
    <div v-if="html" class="rich-text" v-html="html" />
    <p v-else class="text-sm text-muted-foreground">
        {{ emptyText ?? 'Sin descripción.' }}
    </p>
</template>
