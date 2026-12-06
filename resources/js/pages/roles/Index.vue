<script setup lang="ts">
/**
 * Pantalla Roles. Bloque K:
 * - Plataforma ve y administra todos; al crear elige una empresa o lo deja general.
 * - Una empresa ve las plantillas generales (solo lectura) y crea, edita y borra sus
 *   propios roles. Solo ve (y puede dar) los permisos que la persona tiene.
 */
import { Form, Head } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import RoleController from '@/actions/App/Http/Controllers/RoleController';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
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
import { useUrlQuery } from '@/composables/useUrlQuery';
import type {
    Paginated,
    PermissionGroup,
    RoleRow,
    SelectOption,
    StringOption,
} from '@/types';

defineProps<{
    roles: Paginated<RoleRow>;
    permissionGroups: PermissionGroup[];
    typeOptions: StringOption[];
    /** Solo plataforma (si no, vacío). */
    companyOptions: SelectOption[];
    filters: { type: string | null };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Roles', href: RoleController.index() }],
    },
});

const { can } = usePermissions();
const { open, editing, create, edit, close } = useFormDialog<RoleRow>();
const { visit } = useUrlQuery();

const isPlatform = computed(() => can('companies.view-all'));
/** Empresa elegida al crear (solo plataforma); '' = rol general. */
const newCompany = ref('');

watch(open, (isOpen) => {
    if (isOpen) {
        newCompany.value = '';
    }
});

/**
 * El tipo queda fijo en "de compañía" para: quien no es de plataforma, roles de una
 * empresa y roles de sistema (estos conservan su tipo).
 */
const fixedType = computed<string | null>(() => {
    if (editing.value?.is_system) {
        return editing.value.type;
    }

    if (
        !isPlatform.value ||
        (editing.value ? editing.value.id_company !== null : newCompany.value)
    ) {
        return 'company';
    }

    return null;
});

const selectClass =
    'h-9 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30';

const columns = [
    { key: 'name', label: 'Nombre' },
    { key: 'type', label: 'Tipo' },
    { key: 'company', label: 'Empresa' },
    { key: 'permissions', label: 'Permisos' },
    { key: 'users_count', label: 'Usuarios' },
];
</script>

<template>
    <Head title="Roles" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            title="Roles"
            :description="
                isPlatform
                    ? 'Definen qué puede hacer cada persona. Los generales los comparten todas las empresas; cada empresa puede tener además sus propios roles.'
                    : 'Definen qué puede hacer cada persona de tu empresa. Los generales son plantillas que no se pueden editar; puedes crear roles propios.'
            "
        />

        <DataTable :columns="columns" :rows="roles">
            <template #toolbar>
                <select
                    :class="selectClass"
                    :value="filters.type ?? ''"
                    aria-label="Tipo"
                    @change="
                        visit({
                            type: ($event.target as HTMLSelectElement).value,
                            page: null,
                        })
                    "
                >
                    <option value="">Todos los tipos</option>
                    <option
                        v-for="option in typeOptions"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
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
            <template #cell-type="{ row }">
                <Badge
                    :variant="row.type === 'platform' ? 'default' : 'secondary'"
                    >{{ row.type_label }}</Badge
                >
            </template>
            <template #cell-company="{ row }">
                <span v-if="row.id_company" class="text-sm">{{
                    row.company_name ?? 'Tu empresa'
                }}</span>
                <Badge v-else variant="outline">General</Badge>
            </template>
            <template #cell-permissions="{ row }">
                <span class="text-muted-foreground"
                    >{{ row.permissions.length }} permisos</span
                >
            </template>
            <template #actions="{ row }">
                <Button
                    v-if="row.can_update"
                    variant="ghost"
                    size="icon"
                    aria-label="Editar"
                    @click="edit(row)"
                >
                    <Pencil />
                </Button>
                <ConfirmDelete
                    v-if="row.can_delete"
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

    <FormDialog
        v-model:open="open"
        :title="editing ? 'Editar rol' : 'Nuevo rol'"
        size="xl"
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
            <div
                v-if="isPlatform && !editing && companyOptions.length"
                class="grid gap-2"
            >
                <Label for="id_company">Empresa</Label>
                <select
                    id="id_company"
                    v-model="newCompany"
                    name="id_company"
                    :class="selectClass"
                >
                    <option value="">General (todas las empresas)</option>
                    <option
                        v-for="option in companyOptions"
                        :key="option.value"
                        :value="String(option.value)"
                    >
                        {{ option.label }}
                    </option>
                </select>
                <p class="text-xs text-muted-foreground">
                    Un rol de una empresa solo lo ve y lo asigna esa empresa. No
                    se puede cambiar después.
                </p>
                <InputError :message="errors.id_company" />
            </div>
            <input
                v-if="fixedType"
                type="hidden"
                name="type"
                :value="fixedType"
            />
            <div v-if="isPlatform" class="grid gap-2">
                <Label for="type">Tipo</Label>
                <select
                    id="type"
                    :key="`${editing?.id ?? 'new'}-${fixedType}`"
                    :name="fixedType ? undefined : 'type'"
                    :class="selectClass"
                    :disabled="fixedType !== null"
                    required
                >
                    <option
                        v-for="option in typeOptions"
                        :key="option.value"
                        :value="option.value"
                        :selected="
                            (fixedType ?? editing?.type ?? 'company') ===
                            option.value
                        "
                    >
                        {{ option.label }}
                    </option>
                </select>
                <p class="text-xs text-muted-foreground">
                    Un rol de compañía no puede tener el permiso de ver todas
                    las empresas.
                </p>
                <InputError :message="errors.type" />
            </div>
            <p v-if="!isPlatform" class="text-xs text-muted-foreground">
                Solo aparecen los permisos que tú tienes.
            </p>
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
                :message="
                    errors.permissions ??
                    Object.entries(errors).find(([key]) =>
                        key.startsWith('permissions.'),
                    )?.[1]
                "
            />

            <Button type="submit" :disabled="processing">Guardar</Button>
        </Form>
    </FormDialog>
</template>
