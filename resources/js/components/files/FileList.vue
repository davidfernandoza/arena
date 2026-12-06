<script setup lang="ts">
/**
 * Lista de archivos adjuntos: miniatura en imágenes, clic en el nombre = verlo en
 * línea en una ventana grande (bloque W), botón descargar y eliminar si hay permiso.
 * Todo por la app (files.show), nunca URL pública.
 */
import { Download, FileText, Trash2 } from '@lucide/vue';
import { defineAsyncComponent, ref } from 'vue';
import FileController from '@/actions/App/Http/Controllers/FileController';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
import { Button } from '@/components/ui/button';
import { usePermissions } from '@/composables/usePermissions';
import type { FileRow } from '@/types';

// El visor carga sus librerías (Word, Excel, Markdown) solo cuando se abre.
const DocumentViewer = defineAsyncComponent(
    () => import('@/components/files/DocumentViewer.vue'),
);

defineProps<{ files: FileRow[] }>();

const { can } = usePermissions();
const viewing = ref<FileRow | null>(null);
const viewerOpen = ref(false);

function view(file: FileRow): void {
    viewing.value = file;
    viewerOpen.value = true;
}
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
            <button
                type="button"
                class="truncate text-left hover:underline"
                :title="`Ver ${file.name}`"
                @click="view(file)"
            >
                {{ file.name }}
            </button>
            <a
                :href="file.url"
                :download="file.name"
                class="text-muted-foreground hover:text-foreground"
                :aria-label="`Descargar ${file.name}`"
                :title="`Descargar ${file.name}`"
            >
                <Download class="size-3.5" />
            </a>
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
    <DocumentViewer v-if="viewing" v-model:open="viewerOpen" :file="viewing" />
</template>
