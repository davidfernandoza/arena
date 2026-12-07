<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed } from 'vue';
import CompanyController from '@/actions/App/Http/Controllers/CompanyController';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
import ImageCropField from '@/components/common/ImageCropField.vue';
import DataTable from '@/components/common/DataTable.vue';
import FormDialog from '@/components/common/FormDialog.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useFormDialog } from '@/composables/useFormDialog';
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
const { open, editing, create, edit, close } = useFormDialog<CompanyRow>();
const page = usePage();
const deleteError = computed(
    () => page.props.errors?.company as string | undefined,
);

const columns = [
    { key: 'name', label: 'Nombre' },
    { key: 'status', label: 'Estado' },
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
            <template #cell-name="{ row }">
                <span class="flex items-center gap-2">
                    <img
                        v-if="row.logo"
                        :src="row.logo"
                        :alt="`Logo de ${row.name}`"
                        class="size-7 rounded-md border object-cover"
                    />
                    {{ row.name }}
                </span>
            </template>
            <template #cell-status="{ row }">
                <div class="flex flex-wrap gap-1">
                    <Badge
                        :variant="row.is_active ? 'secondary' : 'destructive'"
                        >{{ row.is_active ? 'Activa' : 'Desactivada' }}</Badge
                    >
                    <Badge v-if="!row.onboarded" variant="outline"
                        >Configurando</Badge
                    >
                </div>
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

    <FormDialog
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
                <Label>Logo (opcional)</Label>
                <ImageCropField
                    name="logo"
                    shape="square"
                    :current="editing?.logo ?? null"
                    :fallback="editing?.name ?? ''"
                />
                <InputError :message="errors.logo" />
            </div>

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

            <div class="grid gap-2">
                <input type="hidden" name="is_active" value="0" />
                <label class="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        :checked="editing?.is_active ?? true"
                        class="size-4 accent-primary"
                    />
                    Activa
                </label>
                <p class="text-xs text-muted-foreground">
                    Si la desactivas, sus usuarios no podrán entrar y sus
                    invitaciones dejan de servir.
                </p>
                <InputError :message="errors.is_active" />
            </div>

            <Button type="submit" :disabled="processing">Guardar</Button>
        </Form>
    </FormDialog>
</template>
