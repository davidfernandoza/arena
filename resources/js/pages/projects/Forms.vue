<script setup lang="ts">
/**
 * Pestaña "Formularios" del proyecto (bloque U): formularios cuyo grupo destino es de
 * este proyecto. "Nuevo formulario" abre la misma configuración de siempre, pero solo
 * con grupos y estados de este proyecto; editar = abrir el constructor.
 */
import { Form, Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import FormController from '@/actions/App/Http/Controllers/FormController';
import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
import TaskController from '@/actions/App/Http/Controllers/TaskController';
import DataTable from '@/components/common/DataTable.vue';
import FormDialog from '@/components/common/FormDialog.vue';
import CopyLinkButton from '@/components/forms/CopyLinkButton.vue';
import FormSettingsFields from '@/components/forms/FormSettingsFields.vue';
import ProjectTabs from '@/components/projects/ProjectTabs.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useFormDialog } from '@/composables/useFormDialog';
import { usePermissions } from '@/composables/usePermissions';
import type { FormRow, Paginated, ProjectRow, SelectOption } from '@/types';

const props = defineProps<{
    project: ProjectRow;
    forms: Paginated<FormRow>;
    /** Empresa del proyecto, solo para usuarios de plataforma (si no, null). */
    fixedCompanyId: number | null;
    groupOptions: (SelectOption & { project_id: number })[];
    statusOptions: (SelectOption & { project_id: number })[];
    userOptions: SelectOption[];
    formTypes: { value: string; label: string }[];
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
const { open, create, close } = useFormDialog<FormRow>();

const columns = [
    { key: 'name', label: 'Nombre' },
    { key: 'type_label', label: 'Tipo' },
    { key: 'task_counter', label: 'Respuestas' },
    { key: 'is_accepting_responses', label: 'Recepción' },
    { key: 'link', label: 'Link' },
];
</script>

<template>
    <Head :title="`Formularios · ${project.name}`" />

    <div class="flex flex-col gap-4 p-4">
        <ProjectTabs :project-id="project.id" current="forms" />

        <DataTable :columns="columns" :rows="forms">
            <template #toolbar>
                <Button
                    v-if="can('forms.create') && groupOptions.length"
                    @click="create"
                    ><Plus /> Nuevo formulario</Button
                >
            </template>
            <template #cell-name="{ row }">
                <Link
                    :href="FormController.show(row.id)"
                    class="font-medium hover:underline"
                    >{{ row.name }}</Link
                >
            </template>
            <template #cell-type_label="{ row }">
                <Badge
                    :variant="row.type === 'public' ? 'secondary' : 'outline'"
                >
                    {{ row.type === 'public' ? 'Público' : 'Cerrado' }}
                </Badge>
            </template>
            <template #cell-is_accepting_responses="{ row }">
                <Badge
                    :variant="
                        row.is_accepting_responses ? 'secondary' : 'destructive'
                    "
                >
                    {{ row.is_accepting_responses ? 'Abierta' : 'Cerrada' }}
                </Badge>
            </template>
            <template #cell-link="{ row }"
                ><CopyLinkButton :url="row.public_url"
            /></template>
        </DataTable>
    </div>

    <FormDialog
        v-model:open="open"
        title="Nuevo formulario"
        :description="`Cada envío crea una tarea en ${project.name}.`"
    >
        <Form
            v-bind="FormController.store.form()"
            class="flex flex-col gap-4"
            v-slot="{ errors, processing }"
            @success="close"
        >
            <input
                v-if="fixedCompanyId !== null"
                type="hidden"
                name="id_company"
                :value="fixedCompanyId"
            />
            <FormSettingsFields
                :form="null"
                :errors="errors"
                :company-options="[]"
                :group-options="groupOptions"
                :status-options="statusOptions"
                :user-options="userOptions"
                :form-types="formTypes"
            />
            <Button type="submit" :disabled="processing"
                >Crear y agregar campos</Button
            >
        </Form>
    </FormDialog>
</template>
