<script setup lang="ts">
import { Form, Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import { FileText, FolderPlus, FolderTree, Search, Upload } from '@lucide/vue';
import { computed, ref } from 'vue';
import AreaController from '@/actions/App/Http/Controllers/AreaController';
import GroupController from '@/actions/App/Http/Controllers/GroupController';
import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
import TaskController from '@/actions/App/Http/Controllers/TaskController';
import DataTable from '@/components/common/DataTable.vue';
import FormDialog from '@/components/common/FormDialog.vue';
import SelectField from '@/components/common/SelectField.vue';
import FileList from '@/components/files/FileList.vue';
import FileUploader from '@/components/files/FileUploader.vue';
import InputError from '@/components/InputError.vue';
import ProjectTabs from '@/components/projects/ProjectTabs.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { usePermissions } from '@/composables/usePermissions';
import { useUrlQuery } from '@/composables/useUrlQuery';
import type { AreaRow, DocumentRow, Paginated, ProjectRow } from '@/types';

const props = defineProps<{
    project: ProjectRow;
    documents: Paginated<DocumentRow>;
    folders: AreaRow[];
    filters: { folder?: string; origin?: string; search?: string };
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Proyectos', href: ProjectController.index() },
        {
            title: props.project.name,
            href: TaskController.index(props.project.id),
        },
    ],
});

const { can } = usePermissions();
const { visit } = useUrlQuery();

const selectedFolder = computed(() =>
    props.filters.folder ? Number(props.filters.folder) : null,
);
const search = ref(props.filters.search ?? '');
const onSearch = useDebounceFn(
    () => visit({ search: search.value, page: null }),
    300,
);

const folderOptions = computed(() =>
    props.folders.flatMap((area) =>
        area.groups.map((group) => ({
            value: group.id,
            label: `${area.name} / ${group.name}`,
        })),
    ),
);
const uploadOpen = ref(false);
const uploadFolder = ref<number | null>(null);
const newFolderArea = ref<number | null>(props.folders[0]?.id ?? null);

/** Carpeta recién creada: queda elegida para crear su primera subcarpeta. */
function onAreaCreated(): void {
    const ids = props.folders.map((area) => area.id);
    newFolderArea.value = ids.length ? Math.max(...ids) : null;
}

function openUpload(): void {
    uploadFolder.value =
        selectedFolder.value ?? folderOptions.value[0]?.value ?? null;
    uploadOpen.value = true;
}

const columns = [
    { key: 'name', label: 'Archivo' },
    { key: 'origin_label', label: 'Origen' },
    { key: 'created_at', label: 'Fecha' },
];

const originOptions = [
    { value: 'group', label: 'Carpetas' },
    { value: 'task', label: 'Tareas' },
    { value: 'comment', label: 'Comentarios' },
];
</script>

<template>
    <Head :title="`Documentos · ${project.name}`" />

    <div class="flex flex-col gap-4 p-4">
        <ProjectTabs :project-id="project.id" current="documents" />

        <div class="flex flex-col gap-4 lg:flex-row">
            <aside class="flex shrink-0 flex-col gap-3 lg:w-56">
                <nav class="flex flex-col gap-3 text-sm">
                    <button
                        type="button"
                        class="rounded-md px-2 py-1 text-left hover:bg-muted"
                        :class="{
                            'bg-muted font-medium': selectedFolder === null,
                        }"
                        @click="visit({ folder: null, page: null })"
                    >
                        Todos los documentos
                    </button>
                    <div
                        v-for="area in folders"
                        :key="area.id"
                        class="flex flex-col gap-1"
                    >
                        <span
                            class="px-2 text-xs font-semibold text-muted-foreground uppercase"
                            >{{ area.name }}</span
                        >
                        <button
                            v-for="group in area.groups"
                            :key="group.id"
                            type="button"
                            class="truncate rounded-md px-2 py-1 text-left hover:bg-muted"
                            :class="{
                                'bg-muted font-medium':
                                    selectedFolder === group.id,
                            }"
                            @click="
                                visit({
                                    folder: group.id,
                                    origin: null,
                                    page: null,
                                })
                            "
                        >
                            {{ group.name }}
                        </button>
                    </div>
                </nav>

                <Form
                    v-if="can('groups.create') && folders.length"
                    v-bind="GroupController.store.form(project.id)"
                    class="flex flex-col gap-2 border-t pt-3"
                    reset-on-success
                    v-slot="{ errors, processing }"
                >
                    <span class="text-xs font-semibold text-muted-foreground"
                        >Nueva subcarpeta</span
                    >
                    <select
                        v-if="folders.length > 1"
                        v-model="newFolderArea"
                        name="id_area"
                        aria-label="Carpeta"
                        class="h-9 rounded-md border border-input bg-transparent px-2 text-sm dark:bg-input/30"
                    >
                        <option
                            v-for="area in folders"
                            :key="area.id"
                            :value="area.id"
                        >
                            {{ area.name }}
                        </option>
                    </select>
                    <input
                        v-else
                        type="hidden"
                        name="id_area"
                        :value="newFolderArea"
                    />
                    <Input
                        name="name"
                        placeholder="Nombre de la subcarpeta"
                        required
                    />
                    <InputError :message="errors.name ?? errors.id_area" />
                    <Button
                        type="submit"
                        size="sm"
                        variant="outline"
                        :disabled="processing"
                    >
                        <FolderPlus /> Crear subcarpeta
                    </Button>
                </Form>

                <!-- Nueva carpeta (en Documentos, un área tipo "document" se llama carpeta y
                     sus grupos, subcarpetas) sin ir a la configuración del proyecto. -->
                <Form
                    v-if="can('areas.create')"
                    v-bind="AreaController.store.form(project.id)"
                    class="flex flex-col gap-2 border-t pt-3"
                    reset-on-success
                    :on-success="onAreaCreated"
                    v-slot="{ errors, processing }"
                >
                    <span class="text-xs font-semibold text-muted-foreground"
                        >Nueva carpeta</span
                    >
                    <input type="hidden" name="type" value="document" />
                    <Input
                        name="name"
                        placeholder="Nombre de la carpeta (ej. Contratos)"
                        required
                    />
                    <InputError :message="errors.name ?? errors.type" />
                    <Button
                        type="submit"
                        size="sm"
                        variant="outline"
                        :disabled="processing"
                    >
                        <FolderTree /> Crear carpeta
                    </Button>
                </Form>
                <p
                    v-else-if="!folders.length"
                    class="text-xs text-muted-foreground"
                >
                    Este proyecto todavía no tiene carpetas.
                </p>
            </aside>

            <main class="flex min-w-0 flex-1 flex-col gap-4">
                <div class="flex flex-wrap items-center gap-2">
                    <div class="relative w-full max-w-xs">
                        <Search
                            class="absolute top-2.5 left-2.5 size-4 text-muted-foreground"
                        />
                        <Input
                            v-model="search"
                            class="pl-8"
                            placeholder="Buscar documentos..."
                            @input="onSearch"
                        />
                    </div>
                    <select
                        v-if="selectedFolder === null"
                        :value="filters.origin ?? ''"
                        aria-label="Origen"
                        class="h-9 rounded-md border border-input bg-transparent px-2 text-sm dark:bg-input/30"
                        @change="
                            visit({
                                origin: ($event.target as HTMLSelectElement)
                                    .value,
                                page: null,
                            })
                        "
                    >
                        <option value="">Cualquier origen</option>
                        <option
                            v-for="origin in originOptions"
                            :key="origin.value"
                            :value="origin.value"
                        >
                            {{ origin.label }}
                        </option>
                    </select>
                    <Button
                        v-if="can('files.create') && folderOptions.length"
                        class="ml-auto"
                        @click="openUpload"
                    >
                        <Upload /> Subir documentos
                    </Button>
                </div>

                <DataTable
                    :columns="columns"
                    :rows="documents"
                    :searchable="false"
                    empty-text="No hay documentos con estos filtros."
                >
                    <template #cell-name="{ row }">
                        <FileList :files="[row.file]" />
                    </template>
                    <template #cell-origin_label="{ row }">
                        <Link
                            v-if="row.task_id"
                            :href="
                                TaskController.index(project.id, {
                                    query: { task: row.task_id },
                                })
                            "
                            class="text-muted-foreground hover:underline"
                        >
                            {{ row.origin_label }}
                        </Link>
                        <span
                            v-else
                            class="inline-flex items-center gap-1 text-muted-foreground"
                        >
                            <FileText class="size-3.5" /> {{ row.origin_label }}
                        </span>
                    </template>
                </DataTable>
            </main>
        </div>
    </div>

    <FormDialog v-model:open="uploadOpen" title="Subir documentos">
        <div class="flex flex-col gap-4">
            <SelectField
                v-model="uploadFolder"
                :options="folderOptions"
                placeholder="Elegir subcarpeta"
            />
            <FileUploader
                v-if="uploadFolder"
                :key="uploadFolder"
                :project-id="project.id"
                owner-type="group"
                :owner-id="uploadFolder"
                @uploaded="uploadOpen = false"
            />
        </div>
    </FormDialog>
</template>
