<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed } from 'vue';
import CompanyController from '@/actions/App/Http/Controllers/CompanyController';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
import DataTable from '@/components/common/DataTable.vue';
import FormSheet from '@/components/common/FormSheet.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useFormSheet } from '@/composables/useFormSheet';
import { usePermissions } from '@/composables/usePermissions';
import type { CompanyRow, Paginated } from '@/types';

defineProps<{
    companies: Paginated<CompanyRow>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Empresas', href: CompanyController.index() }],
    },
});

const { can } = usePermissions();
const { open, editing, create, edit, close } = useFormSheet<CompanyRow>();
const page = usePage();
const deleteError = computed(
    () => page.props.errors?.company as string | undefined,
);

const columns = [
    { key: 'name', label: 'Nombre' },
    { key: 'users_count', label: 'Usuarios' },
    { key: 'teams_count', label: 'Teams' },
];
</script>

<template>
    <Head title="Empresas" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            title="Empresas"
            description="Cada empresa tiene sus propios usuarios, teams y proyectos."
        />

        <InputError :message="deleteError" />

        <DataTable :columns="columns" :rows="companies">
            <template #toolbar>
                <Button v-if="can('companies.create')" @click="create"
                    ><Plus /> Nueva empresa</Button
                >
            </template>
            <template #actions="{ row }">
                <Button
                    v-if="can('companies.update')"
                    variant="ghost"
                    size="icon"
                    aria-label="Editar"
                    @click="edit(row)"
                >
                    <Pencil />
                </Button>
                <ConfirmDelete
                    v-if="can('companies.delete')"
                    :action="CompanyController.destroy(row.id)"
                    title="¿Eliminar esta empresa?"
                    description="Solo se puede eliminar si ya no tiene usuarios activos."
                >
                    <Button variant="ghost" size="icon" aria-label="Eliminar">
                        <Trash2 class="text-destructive" />
                    </Button>
                </ConfirmDelete>
            </template>
        </DataTable>
    </div>

    <FormSheet
        v-model:open="open"
        :title="editing ? 'Editar empresa' : 'Nueva empresa'"
    >
        <Form
            :key="editing?.id ?? 'new'"
            v-bind="
                editing
                    ? CompanyController.update.form(editing.id)
                    : CompanyController.store.form()
            "
            class="flex flex-col gap-4"
            v-slot="{ errors, processing }"
            @success="close"
        >
            <div class="grid gap-2">
                <Label for="name">Nombre</Label>
                <Input
                    id="name"
                    name="name"
                    :default-value="editing?.name"
                    required
                />
                <InputError :message="errors.name" />
            </div>

            <Button type="submit" :disabled="processing">Guardar</Button>
        </Form>
    </FormSheet>
</template>
