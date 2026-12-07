<script setup lang="ts">
/**
 * Módulo "Documentos" del menú principal (bloque W): todos los documentos que la
 * persona puede ver, de sus proyectos y de las áreas de documentos de la empresa.
 * - Izquierda: empresa (solo super-administrador), áreas de la empresa con carpetas
 *   y proyectos con sus carpetas.
 * - Derecha: buscador y tabla. Clic en un archivo = verlo en línea.
 * - Quien administra documentos crea/edita áreas y decide quién las ve.
 */
import { Form, Head, Link } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import {
    FolderPlus,
    Globe,
    Lock,
    Pencil,
    Plus,
    Search,
    Upload,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import CompanyAreaController from '@/actions/App/Http/Controllers/CompanyAreaController';
import CompanyDocumentController from '@/actions/App/Http/Controllers/CompanyDocumentController';
import CompanyFolderController from '@/actions/App/Http/Controllers/CompanyFolderController';
import TaskController from '@/actions/App/Http/Controllers/TaskController';
import EntityName from '@/components/common/EntityName.vue';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
import DataTable from '@/components/common/DataTable.vue';
import FormDialog from '@/components/common/FormDialog.vue';
import MultiSelect from '@/components/common/MultiSelect.vue';
import SelectField from '@/components/common/SelectField.vue';
import FileList from '@/components/files/FileList.vue';
import FileUploader from '@/components/files/FileUploader.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { usePermissions } from '@/composables/usePermissions';
import { useUrlQuery } from '@/composables/useUrlQuery';
import type {
    AreaRow,
    AvatarRef,
    DocumentRow,
    Paginated,
    SelectOption,
} from '@/types';

type ProjectDocs = AvatarRef & {
    company_id: number;
    folders: { id: number; name: string }[];
};

const props = defineProps<{
    documents: Paginated<DocumentRow>;
    areas: AreaRow[];
    projects: ProjectDocs[];
    filters: {
        company?: string;
        project?: string;
        folder?: string;
        search?: string;
    };
    canManage: boolean;
    companyOptions: SelectOption[];
    teamOptions: SelectOption[];
    userOptions: SelectOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Documentos', href: CompanyDocumentController.index() },
        ],
    },
});

const { can } = usePermissions();
const { visit } = useUrlQuery();

const selectedFolder = computed(() =>
    props.filters.folder ? Number(props.filters.folder) : null,
);
const selectedProject = computed(() =>
    props.filters.project ? Number(props.filters.project) : null,
);
const selectedCompany = ref<number | null>(
    props.filters.company ? Number(props.filters.company) : null,
);
watch(selectedCompany, (company) =>
    visit({ company, project: null, folder: null, page: null }),
);

const search = ref(props.filters.search ?? '');
const onSearch = useDebounceFn(
    () => visit({ search: search.value, page: null }),
    300,
);

// Nombre de cada carpeta y de cada proyecto, para la columna "Ubicación".
const folderNames = computed(
    () =>
        new Map<number, string>([
            ...props.areas.flatMap((area) =>
                area.groups.map(
                    (group) =>
                        [group.id, `${area.name} / ${group.name}`] as const,
                ),
            ),
            ...props.projects.flatMap((project) =>
                project.folders.map(
                    (folder) =>
                        [
                            folder.id,
                            `${project.name} / ${folder.name}`,
                        ] as const,
                ),
            ),
        ]),
);
const projectNames = computed(
    () => new Map(props.projects.map((project) => [project.id, project.name])),
);

function location(row: DocumentRow): string {
    if (row.folder_id !== null && folderNames.value.has(row.folder_id)) {
        return folderNames.value.get(row.folder_id)!;
    }

    return row.project_id !== null
        ? (projectNames.value.get(row.project_id) ?? '')
        : 'Empresa';
}

// Subir: solo a una carpeta de un área de la empresa (las de proyecto se suben en el proyecto).
const companyFolderIds = computed(
    () =>
        new Set(
            props.areas.flatMap((area) => area.groups.map((group) => group.id)),
        ),
);
const uploadOpen = ref(false);

function visitFolder(folder: number | null, project: number | null): void {
    visit({ folder, project, page: null });
}

// Ventana de área (crear o editar).
const areaOpen = ref(false);
const editingArea = ref<AreaRow | null>(null);
const areaCompany = ref<number | null>(null);
const areaTeams = ref<number[]>([]);
const areaUsers = ref<number[]>([]);
const areaWide = ref(false);

function openArea(area: AreaRow | null): void {
    editingArea.value = area;
    areaCompany.value = area?.id_company ?? selectedCompany.value;
    areaTeams.value = area?.teams ?? [];
    areaUsers.value = area?.users ?? [];
    areaWide.value = area?.is_company_wide ?? false;
    areaOpen.value = true;
}

const byCompany = (options: SelectOption[]) =>
    areaCompany.value === null
        ? options
        : options.filter((option) => option.company_id === areaCompany.value);

const columns = [
    { key: 'name', label: 'Archivo' },
    { key: 'location', label: 'Ubicación' },
    { key: 'origin_label', label: 'Origen' },
    { key: 'created_at', label: 'Fecha' },
];

const navButton = 'truncate rounded-md px-2 py-1 text-left hover:bg-muted';
</script>

<template>
    <Head title="Documentos" />

    <div class="flex flex-col gap-4 p-4">
        <Heading
            title="Documentos"
            description="Los documentos de tus proyectos y los de la empresa que puedes ver."
        />

        <div class="flex flex-col gap-4 lg:flex-row">
            <aside class="flex shrink-0 flex-col gap-4 text-sm lg:w-64">
                <select
                    v-if="companyOptions.length"
                    v-model="selectedCompany"
                    aria-label="Empresa"
                    class="h-9 rounded-md border border-input bg-transparent px-2 text-sm dark:bg-input/30"
                >
                    <option :value="null">Todas las empresas</option>
                    <option
                        v-for="company in companyOptions"
                        :key="company.value"
                        :value="company.value"
                    >
                        {{ company.label }}
                    </option>
                </select>

                <button
                    type="button"
                    :class="[
                        navButton,
                        {
                            'bg-muted font-medium':
                                !selectedFolder && !selectedProject,
                        },
                    ]"
                    @click="visitFolder(null, null)"
                >
                    Todos los documentos
                </button>

                <!-- Jerarquía: secciones indentadas bajo "Todos los documentos" y sus
                     elementos indentados bajo cada sección (regla de menús en AGENTS.md). -->
                <div class="ml-3 flex flex-col gap-3 border-l pl-2">
                    <section class="flex flex-col gap-1">
                        <div class="flex items-center justify-between px-2">
                            <span
                                class="text-xs font-semibold text-muted-foreground uppercase"
                                >De la empresa</span
                            >
                            <button
                                v-if="canManage"
                                type="button"
                                class="rounded p-0.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                                aria-label="Nueva área de documentos"
                                title="Nueva área de documentos"
                                @click="openArea(null)"
                            >
                                <Plus class="size-4" />
                            </button>
                        </div>
                        <p
                            v-if="!areas.length"
                            class="ml-3 px-2 text-xs text-muted-foreground"
                        >
                            No hay áreas de la empresa que puedas ver.
                        </p>
                        <div
                            v-for="area in areas"
                            :key="area.id"
                            class="ml-3 flex flex-col gap-0.5"
                        >
                            <div
                                class="group/area flex items-center gap-1 px-2 pt-1"
                            >
                                <Globe
                                    v-if="area.is_company_wide"
                                    class="size-3.5 text-muted-foreground"
                                    aria-label="Visible para toda la empresa"
                                />
                                <Lock
                                    v-else
                                    class="size-3.5 text-muted-foreground"
                                    aria-label="Solo teams y personas asignados"
                                />
                                <span class="flex-1 truncate font-medium">{{
                                    area.name
                                }}</span>
                                <button
                                    v-if="canManage"
                                    type="button"
                                    class="rounded p-0.5 text-muted-foreground hover:text-foreground"
                                    :aria-label="`Editar ${area.name}`"
                                    @click="openArea(area)"
                                >
                                    <Pencil class="size-3.5" />
                                </button>
                            </div>
                            <button
                                v-for="group in area.groups"
                                :key="group.id"
                                type="button"
                                :class="[
                                    navButton,
                                    'pl-6',
                                    {
                                        'bg-muted font-medium':
                                            selectedFolder === group.id,
                                    },
                                ]"
                                @click="visitFolder(group.id, null)"
                            >
                                {{ group.name }}
                            </button>
                            <Form
                                v-if="can('groups.create')"
                                v-bind="
                                    CompanyFolderController.store.form(area.id)
                                "
                                class="flex gap-1 pl-6"
                                reset-on-success
                                v-slot="{ errors, processing }"
                            >
                                <Input
                                    name="name"
                                    placeholder="Nueva carpeta"
                                    class="h-7 text-xs"
                                    :aria-label="`Nueva carpeta en ${area.name}`"
                                    required
                                />
                                <Button
                                    type="submit"
                                    size="icon"
                                    variant="ghost"
                                    class="size-7"
                                    :disabled="processing"
                                    aria-label="Crear carpeta"
                                >
                                    <FolderPlus class="size-3.5" />
                                </Button>
                                <InputError :message="errors.name" />
                            </Form>
                        </div>
                    </section>

                    <section v-if="projects.length" class="flex flex-col gap-1">
                        <span
                            class="px-2 text-xs font-semibold text-muted-foreground uppercase"
                            >Proyectos</span
                        >
                        <template v-for="project in projects" :key="project.id">
                            <button
                                type="button"
                                :class="[
                                    navButton,
                                    'ml-3',
                                    {
                                        'bg-muted font-medium':
                                            selectedProject === project.id &&
                                            !selectedFolder,
                                    },
                                ]"
                                @click="visitFolder(null, project.id)"
                            >
                                <EntityName
                                    kind="project"
                                    :name="project.name"
                                    :avatar="project.avatar"
                                />
                            </button>
                            <template v-if="selectedProject === project.id">
                                <button
                                    v-for="folder in project.folders"
                                    :key="folder.id"
                                    type="button"
                                    :class="[
                                        navButton,
                                        'ml-3 pl-6',
                                        {
                                            'bg-muted font-medium':
                                                selectedFolder === folder.id,
                                        },
                                    ]"
                                    @click="visitFolder(folder.id, project.id)"
                                >
                                    {{ folder.name }}
                                </button>
                            </template>
                        </template>
                    </section>
                </div>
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
                    <Button
                        v-if="
                            can('files.create') &&
                            selectedFolder !== null &&
                            companyFolderIds.has(selectedFolder)
                        "
                        class="ml-auto"
                        @click="uploadOpen = true"
                    >
                        <Upload /> Subir a esta carpeta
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
                    <template #cell-location="{ row }">
                        <span class="text-muted-foreground">{{
                            location(row)
                        }}</span>
                    </template>
                    <template #cell-origin_label="{ row }">
                        <Link
                            v-if="row.task_id && row.project_id"
                            :href="
                                TaskController.index(row.project_id, {
                                    query: { task: row.task_id },
                                })
                            "
                            class="text-muted-foreground hover:underline"
                        >
                            {{ row.origin_label }}
                        </Link>
                        <span v-else class="text-muted-foreground">{{
                            row.origin_label
                        }}</span>
                    </template>
                </DataTable>
            </main>
        </div>
    </div>

    <FormDialog v-model:open="uploadOpen" title="Subir documentos">
        <FileUploader
            v-if="selectedFolder"
            :key="selectedFolder"
            :action="CompanyFolderController.upload.form(selectedFolder)"
            @uploaded="uploadOpen = false"
        />
    </FormDialog>

    <FormDialog
        v-model:open="areaOpen"
        :title="
            editingArea
                ? 'Editar área de documentos'
                : 'Nueva área de documentos'
        "
        description="Áreas de la empresa para documentos administrativos (no son de un proyecto)."
    >
        <Form
            v-bind="
                editingArea
                    ? CompanyAreaController.update.form(editingArea.id)
                    : CompanyAreaController.store.form()
            "
            class="flex flex-col gap-4"
            v-slot="{ errors, processing }"
            @success="areaOpen = false"
        >
            <div
                v-if="companyOptions.length && !editingArea"
                class="grid gap-2"
            >
                <Label for="area-company">Empresa</Label>
                <SelectField
                    id="area-company"
                    v-model="areaCompany"
                    name="id_company"
                    :options="companyOptions"
                />
                <InputError :message="errors.id_company" />
            </div>

            <div class="grid gap-2">
                <Label for="area-name">Nombre</Label>
                <Input
                    id="area-name"
                    name="name"
                    :default-value="editingArea?.name"
                    required
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="area-description">Descripción</Label>
                <Textarea
                    id="area-description"
                    name="description"
                    :default-value="editingArea?.description ?? ''"
                />
                <InputError :message="errors.description" />
            </div>

            <label class="flex items-start gap-2 text-sm">
                <input
                    v-model="areaWide"
                    type="checkbox"
                    name="is_company_wide"
                    value="1"
                    class="mt-0.5 size-4 accent-primary"
                />
                <span>
                    <span class="font-medium"
                        >Visible para toda la empresa</span
                    >
                    <span class="block text-xs text-muted-foreground">
                        Si no lo marcas, solo entran los teams y personas que
                        elijas abajo.
                    </span>
                </span>
            </label>

            <div class="grid gap-2">
                <Label>Teams con acceso</Label>
                <MultiSelect
                    v-model="areaTeams"
                    name="teams"
                    :options="byCompany(teamOptions)"
                    avatar-kind="team"
                    placeholder="Elegir teams"
                />
                <InputError :message="errors['teams.0']" />
            </div>

            <div class="grid gap-2">
                <Label>Personas con acceso</Label>
                <MultiSelect
                    v-model="areaUsers"
                    name="users"
                    :options="byCompany(userOptions)"
                    placeholder="Elegir personas"
                />
                <InputError :message="errors['users.0']" />
            </div>

            <div class="flex items-center justify-between gap-2">
                <ConfirmDelete
                    v-if="editingArea && can('areas.delete')"
                    :action="CompanyAreaController.destroy(editingArea.id)"
                    title="¿Eliminar esta área de documentos?"
                    description="Sus carpetas y archivos dejarán de verse."
                >
                    <Button
                        type="button"
                        variant="ghost"
                        class="text-destructive"
                        >Eliminar área</Button
                    >
                </ConfirmDelete>
                <Button type="submit" class="ml-auto" :disabled="processing">{{
                    editingArea ? 'Guardar' : 'Crear área'
                }}</Button>
            </div>
        </Form>
    </FormDialog>
</template>
