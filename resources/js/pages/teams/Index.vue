<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import TeamController from '@/actions/App/Http/Controllers/TeamController';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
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
import type { Paginated, SelectOption, TeamRow } from '@/types';

const props = defineProps<{
    teams: Paginated<TeamRow>;
    userOptions: SelectOption[];
    companyOptions: SelectOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Teams', href: TeamController.index() }],
    },
});

const { can } = usePermissions();
const { open, editing, create, edit, close } = useFormSheet<TeamRow>();

const columns = [
    { key: 'name', label: 'Nombre' },
    { key: 'users', label: 'Miembros' },
    ...(props.companyOptions.length
        ? [{ key: 'company', label: 'Empresa' }]
        : []),
];

const companyId = ref<number | null>(null);
const members = ref<number[]>([]);

watch(open, (isOpen) => {
    if (isOpen) {
        companyId.value = editing.value?.id_company ?? null;
        members.value = editing.value?.users.map((user) => user.id) ?? [];
    }
});

const memberOptions = computed(() =>
    companyId.value === null
        ? props.userOptions
        : props.userOptions.filter(
              (user) => user.company_id === companyId.value,
          ),
);
</script>

<template>
    <Head title="Teams" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            title="Teams"
            description="Grupos de personas que trabajan en proyectos y tareas."
        />

        <DataTable :columns="columns" :rows="teams">
            <template #toolbar>
                <Button v-if="can('teams.create')" @click="create">
                    <Plus /> Nuevo team
                </Button>
            </template>
            <template #cell-users="{ row }">
                <span class="text-muted-foreground">
                    {{
                        row.users.map((user) => user.full_name).join(', ') ||
                        'Sin miembros'
                    }}
                </span>
            </template>
            <template #cell-company="{ row }">{{ row.company?.name }}</template>
            <template #actions="{ row }">
                <Button
                    v-if="can('teams.update')"
                    variant="ghost"
                    size="icon"
                    aria-label="Editar"
                    @click="edit(row)"
                >
                    <Pencil />
                </Button>
                <ConfirmDelete
                    v-if="can('teams.delete')"
                    :action="TeamController.destroy(row.id)"
                    title="¿Eliminar este team?"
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
        :title="editing ? 'Editar team' : 'Nuevo team'"
    >
        <Form
            :key="editing?.id ?? 'new'"
            v-bind="
                editing
                    ? TeamController.update.form(editing.id)
                    : TeamController.store.form()
            "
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
                <Input
                    id="name"
                    name="name"
                    :default-value="editing?.name"
                    required
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label>Miembros</Label>
                <MultiSelect
                    v-model="members"
                    name="users"
                    :options="memberOptions"
                    placeholder="Elegir miembros"
                />
                <InputError :message="errors.users ?? errors['users.0']" />
            </div>

            <Button type="submit" :disabled="processing">Guardar</Button>
        </Form>
    </FormSheet>
</template>
