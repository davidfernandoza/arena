<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import RoleController from '@/actions/App/Http/Controllers/RoleController';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
import DataTable from '@/components/common/DataTable.vue';
import FormSheet from '@/components/common/FormSheet.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useFormSheet } from '@/composables/useFormSheet';
import { usePermissions } from '@/composables/usePermissions';
import type { Paginated, PermissionGroup, RoleRow } from '@/types';

defineProps<{
    roles: Paginated<RoleRow>;
    permissionGroups: PermissionGroup[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Roles', href: RoleController.index() }],
    },
});

const { can } = usePermissions();
const { open, editing, create, edit, close } = useFormSheet<RoleRow>();

const columns = [
    { key: 'name', label: 'Nombre' },
    { key: 'permissions', label: 'Permisos' },
    { key: 'users_count', label: 'Usuarios' },
];
</script>

<template>
    <Head title="Roles" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            title="Roles"
            description="Los roles son iguales para todas las empresas y definen qué puede hacer cada persona."
        />

        <DataTable :columns="columns" :rows="roles">
            <template #toolbar>
                <Button v-if="can('roles.create')" @click="create"
                    ><Plus /> Nuevo rol</Button
                >
            </template>
            <template #cell-name="{ row }">
                {{ row.name }}
                <Badge v-if="row.is_system" variant="outline" class="ml-2"
                    >Sistema</Badge
                >
            </template>
            <template #cell-permissions="{ row }">
                <span class="text-muted-foreground"
                    >{{ row.permissions.length }} permisos</span
                >
            </template>
            <template #actions="{ row }">
                <Button
                    v-if="can('roles.update')"
                    variant="ghost"
                    size="icon"
                    aria-label="Editar"
                    @click="edit(row)"
                >
                    <Pencil />
                </Button>
                <ConfirmDelete
                    v-if="can('roles.delete') && !row.is_system"
                    :action="RoleController.destroy(row.id)"
                    title="¿Eliminar este rol?"
                    description="Los usuarios con este rol perderán sus permisos."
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
        :title="editing ? 'Editar rol' : 'Nuevo rol'"
    >
        <Form
            :key="editing?.id ?? 'new'"
            v-bind="
                editing
                    ? RoleController.update.form(editing.id)
                    : RoleController.store.form()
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
                    :readonly="editing?.is_system"
                    required
                />
                <InputError :message="errors.name" />
            </div>
            <fieldset
                v-for="group in permissionGroups"
                :key="group.key"
                class="grid gap-2 rounded-lg border p-3"
            >
                <legend class="px-1 text-sm font-medium">
                    {{ group.label }}
                </legend>
                <label
                    v-for="permission in group.permissions"
                    :key="permission.name"
                    class="flex items-center gap-2 text-sm"
                >
                    <input
                        type="checkbox"
                        name="permissions[]"
                        :value="permission.name"
                        :checked="
                            editing?.permissions.includes(permission.name)
                        "
                        class="size-4 accent-primary"
                    />
                    {{ permission.label }}
                </label>
            </fieldset>
            <InputError
                :message="errors.permissions ?? errors['permissions.0']"
            />

            <Button type="submit" :disabled="processing">Guardar</Button>
        </Form>
    </FormSheet>
</template>
