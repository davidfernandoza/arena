<script setup lang="ts">
/**
 * Panel lateral (como ClickUp) para crear o editar un registro.
 * El formulario va en el slot; se abre/cierra con v-model:open.
 */
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';

defineProps<{
    title: string;
    description?: string;
}>();

const open = defineModel<boolean>('open', { required: true });
</script>

<template>
    <Sheet v-model:open="open">
        <SheetContent
            class="flex w-full flex-col gap-0 overflow-y-auto sm:max-w-lg"
        >
            <SheetHeader>
                <SheetTitle>{{ title }}</SheetTitle>
                <SheetDescription v-if="description">{{
                    description
                }}</SheetDescription>
            </SheetHeader>
            <div class="px-4 pb-4">
                <slot />
            </div>
        </SheetContent>
    </Sheet>
</template>
