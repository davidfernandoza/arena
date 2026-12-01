<script setup lang="ts">
/**
 * Botón para copiar el link de un formulario.
 */
import { useClipboard } from '@vueuse/core';
import { Check, Link2 } from '@lucide/vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{ url: string }>();
const { copy, copied } = useClipboard({ legacy: true });
</script>

<template>
    <Button type="button" variant="outline" size="sm" @click="copy(props.url)">
        <Check v-if="copied" /> <Link2 v-else />
        {{ copied ? 'Copiado' : 'Copiar link' }}
    </Button>
</template>
