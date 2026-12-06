<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import FormController from '@/actions/App/Http/Controllers/FormController';
import DataTable from '@/components/common/DataTable.vue';
import FormDialog from '@/components/common/FormDialog.vue';
import CopyLinkButton from '@/components/forms/CopyLinkButton.vue';
import FormSettingsFields from '@/components/forms/FormSettingsFields.vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useFormDialog } from '@/composables/useFormDialog';
import { usePermissions } from '@/composables/usePermissions';
import type { FormRow, Paginated, SelectOption } from '@/types';

defineProps<{
    forms: Paginated<FormRow>;
    companyOptions: SelectOption[];
    groupOptions: (SelectOption & { project_id: number })[];
    statusOptions: (SelectOption & { project_id: number })[];
    userOptions: SelectOption[];
    formTypes: { value: string; label: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Formularios', href: FormController.index() }],
    },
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
    <Head title="Formularios" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            title="Formularios"
            description="Cada envío crea una tarea en el grupo y estado que elijas."
        />

        <DataTable :columns="columns" :rows="forms">
            <template #toolbar>
                <Button v-if="can('forms.create')" @click="create"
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

    <FormDialog v-model:open="open" title="Nuevo formulario">
        <Form
            v-bind="FormController.store.form()"
            class="flex flex-col gap-4"
            v-slot="{ errors, processing }"
            @success="close"
        >
            <FormSettingsFields
                :form="null"
                :errors="errors"
                :company-options="companyOptions"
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
