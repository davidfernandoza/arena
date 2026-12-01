<script setup lang="ts">
/**
 * Lista de archivos adjuntos: miniatura en imágenes, enlace para abrir/descargar
 * (por la app, nunca URL pública) y botón eliminar si hay permiso.
 */
import { FileText, Trash2 } from '@lucide/vue';
import FileController from '@/actions/App/Http/Controllers/FileController';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
import { Button } from '@/components/ui/button';
import { usePermissions } from '@/composables/usePermissions';
import type { FileRow } from '@/types';

defineProps<{ files: FileRow[] }>();

const { can } = usePermissions();
</script>

<template>
    <ul v-if="files.length" class="flex flex-wrap gap-2">
        <li
            v-for="file in files"
            :key="file.id"
            class="group flex max-w-full items-center gap-2 rounded-lg border bg-background px-2 py-1 text-sm"
        >
            <img
                v-if="file.is_image"
                :src="file.url"
                :alt="file.name"
                class="size-8 rounded object-cover"
                loading="lazy"
            />
            <FileText v-else class="size-4 shrink-0 text-muted-foreground" />
            <a
                :href="file.url"
                target="_blank"
                rel="noopener"
                class="truncate hover:underline"
                >{{ file.name }}</a
            >
            <ConfirmDelete
                v-if="can('files.delete')"
                :action="FileController.destroy(file.id)"
                title="¿Eliminar este archivo?"
            >
                <Button
                    variant="ghost"
                    size="icon"
                    class="size-6"
                    :aria-label="`Eliminar ${file.name}`"
                >
                    <Trash2 class="size-3.5 text-destructive" />
                </Button>
            </ConfirmDelete>
        </li>
    </ul>
</template>
