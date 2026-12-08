<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { FolderKanban, Plus } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
import TaskController from '@/actions/App/Http/Controllers/TaskController';
import EntityName from '@/components/common/EntityName.vue';
import DataTable from '@/components/common/DataTable.vue';
import EntityAvatar from '@/components/common/EntityAvatar.vue';
import FormDialog from '@/components/common/FormDialog.vue';
import ImageCropField from '@/components/common/ImageCropField.vue';
import MultiSelect from '@/components/common/MultiSelect.vue';
import SelectField from '@/components/common/SelectField.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import TeamLeaders from '@/components/teams/TeamLeaders.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useFormDialog } from '@/composables/useFormDialog';
import { usePermissions } from '@/composables/usePermissions';
import type { Paginated, ProjectRow, SelectOption } from '@/types';

const props = defineProps<{
    projects: Paginated<ProjectRow>;
    teamOptions: SelectOption[];
    companyOptions: SelectOption[];
    /** Proyectos para "Copiar configuración de…" (bloque U), con sus teams. */
    copyOptions: (SelectOption & { teams: number[] })[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Proyectos', href: ProjectController.index() }],
    },
});

const { can } = usePermissions();
const { open, create, close } = useFormDialog<ProjectRow>();

const columns = [
    { key: 'name', label: 'Nombre' },
    { key: 'teams', label: 'Teams' },
    { key: 'tasks_count', label: 'Tareas' },
    ...(props.companyOptions.length
        ? [{ key: 'company', label: 'Empresa' }]
        : []),
];

const companyId = ref<number | null>(null);
const teams = ref<number[]>([]);
const copyFrom = ref<number | null>(null);

watch(open, (isOpen) => {
    if (isOpen) {
        companyId.value = null;
        teams.value = [];
        copyFrom.value = null;
    }
});

// Solo se copia de proyectos de la misma empresa del proyecto nuevo.
const copyChoices = computed(() =>
    companyId.value === null
        ? props.copyOptions
        : props.copyOptions.filter(
              (project) => project.company_id === companyId.value,
          ),
);

watch(companyId, () => {
    if (
        !copyChoices.value.some((project) => project.value === copyFrom.value)
    ) {
        copyFrom.value = null;
    }
});

// Al elegir el proyecto origen se suman sus teams (el servidor también los copia).
watch(copyFrom, (id) => {
    const source = props.copyOptions.find((project) => project.value === id);

    if (source) {
        teams.value = [...new Set([...teams.value, ...source.teams])];
    }
});

const teamChoices = computed(() =>
    companyId.value === null
        ? props.teamOptions
        : props.teamOptions.filter(
              (team) => team.company_id === companyId.value,
          ),
);
</script>

<template>
    <Head title="Proyectos" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            title="Proyectos"
            description="Ves los proyectos de los teams a los que perteneces."
        />

        <DataTable :columns="columns" :rows="projects">
            <template #toolbar>
                <Button v-if="can('projects.create')" @click="create">
                    <Plus /> Nuevo proyecto
                </Button>
            </template>
            <template #cell-name="{ row }">
                <Link
                    :href="TaskController.index(row.id)"
                    class="flex items-center gap-2 font-medium hover:underline"
                >
                    <EntityAvatar
                        :src="row.avatar"
                        :name="row.name"
                        size="size-7"
                    />
                    {{ row.name }}
                </Link>
            </template>
            <template #cell-teams="{ row }">
                <span
                    v-if="row.teams.length"
                    class="flex flex-wrap gap-x-3 gap-y-1 text-muted-foreground"
                >
                    <EntityName
                        v-for="team in row.teams"
                        :key="team.id"
                        kind="team"
                        :name="team.name"
                        :avatar="team.avatar"
                    />
                </span>
                <span v-else class="text-muted-foreground">Sin teams</span>
            </template>
            <template #cell-company="{ row }">{{ row.company?.name }}</template>
        </DataTable>
    </div>

    <FormDialog
        v-model:open="open"
        title="Nuevo proyecto"
        description="Se crea con estados por defecto y un Backlog, o con la configuración de otro proyecto."
    >
        <Form
            v-bind="ProjectController.store.form()"
            class="flex flex-col gap-4"
            v-slot="{ errors, processing }"
            @success="close"
        >
            <div v-if="companyOptions.length" class="grid gap-2">
                <Label for="id_company">Empresa</Label>
                <SelectField
                    id="id_company"
                    v-model="companyId"
                    name="id_company"
                    :options="companyOptions"
                />
                <InputError :message="errors.id_company" />
            </div>

            <div class="grid gap-2">
                <Label>Imagen del proyecto (opcional)</Label>
                <ImageCropField
                    name="avatar"
                    :icon="FolderKanban"
                    shape="square"
                />
                <InputError :message="errors.avatar" />
            </div>

            <div class="grid gap-2">
                <Label for="name">Nombre</Label>
                <Input id="name" name="name" required />
                <InputError :message="errors.name" />
            </div>

            <div v-if="copyChoices.length" class="grid gap-2">
                <Label for="copy_from">Copiar configuración de…</Label>
                <select
                    id="copy_from"
                    v-model="copyFrom"
                    name="copy_from"
                    class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                >
                    <option :value="null">
                        No copiar (estados por defecto y Backlog)
                    </option>
                    <option
                        v-for="project in copyChoices"
                        :key="project.value"
                        :value="project.value"
                    >
                        {{ project.label }}
                    </option>
                </select>
                <p class="text-xs text-muted-foreground">
                    Copia estados, áreas, grupos, dependencias y teams. No copia
                    tareas, comentarios, archivos ni formularios. Si hay área de
                    sprints, empieza en el Sprint 1.
                </p>
                <InputError :message="errors.copy_from" />
            </div>

            <div class="grid gap-2">
                <Label>Teams</Label>
                <p class="text-xs text-muted-foreground">
                    Elige los equipos que trabajarán en este proyecto.
                </p>
                <MultiSelect
                    v-model="teams"
                    name="teams"
                    :options="teamChoices"
                    avatar-kind="team"
                    placeholder="Elegir teams"
                />
                <p class="text-xs text-muted-foreground">
                    Los miembros de estos teams podrán ver el proyecto. Sus
                    líderes son los líderes del proyecto.
                </p>
                <TeamLeaders :selected="teams" :options="teamChoices" />
                <InputError :message="errors.teams ?? errors['teams.0']" />
            </div>

            <Button type="submit" :disabled="processing">Crear proyecto</Button>
        </Form>
    </FormDialog>
</template>
