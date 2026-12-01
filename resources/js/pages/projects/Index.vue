<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
import TaskController from '@/actions/App/Http/Controllers/TaskController';
import DataTable from '@/components/common/DataTable.vue';
import FormSheet from '@/components/common/FormSheet.vue';
import MultiSelect from '@/components/common/MultiSelect.vue';
import SelectField from '@/components/common/SelectField.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useFormSheet } from '@/composables/useFormSheet';
import { usePermissions } from '@/composables/usePermissions';
import type { Paginated, ProjectRow, SelectOption } from '@/types';

const props = defineProps<{
    projects: Paginated<ProjectRow>;
    teamOptions: SelectOption[];
    companyOptions: SelectOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Proyectos', href: ProjectController.index() }],
    },
});

const { can } = usePermissions();
const { open, create, close } = useFormSheet<ProjectRow>();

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

watch(open, (isOpen) => {
    if (isOpen) {
        companyId.value = null;
        teams.value = [];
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
                    class="font-medium hover:underline"
                >
                    {{ row.name }}
                </Link>
            </template>
            <template #cell-teams="{ row }">
                <span class="text-muted-foreground">
                    {{
                        row.teams.map((team) => team.name).join(', ') ||
                        'Sin teams'
                    }}
                </span>
            </template>
            <template #cell-company="{ row }">{{ row.company?.name }}</template>
        </DataTable>
    </div>

    <FormSheet
        v-model:open="open"
        title="Nuevo proyecto"
        description="Se crea con estados por defecto y un Backlog listo para usar."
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
                <Label for="name">Nombre</Label>
                <Input id="name" name="name" required />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label>Teams</Label>
                <MultiSelect
                    v-model="teams"
                    name="teams"
                    :options="teamChoices"
                    placeholder="Elegir teams"
                />
                <p class="text-xs text-muted-foreground">
                    Los miembros de estos teams podrán ver el proyecto.
                </p>
                <InputError :message="errors.teams ?? errors['teams.0']" />
            </div>

            <Button type="submit" :disabled="processing">Crear proyecto</Button>
        </Form>
    </FormSheet>
</template>
