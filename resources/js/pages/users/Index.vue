<script setup lang="ts">
import { Form, Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, RotateCcw, Send, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import UserController from '@/actions/App/Http/Controllers/UserController';
import EntityName from '@/components/common/EntityName.vue';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
import DataTable from '@/components/common/DataTable.vue';
import DocumentFields from '@/components/common/DocumentFields.vue';
import FormDialog from '@/components/common/FormDialog.vue';
import MultiSelect from '@/components/common/MultiSelect.vue';
import SelectField from '@/components/common/SelectField.vue';
import UserAvatar from '@/components/common/UserAvatar.vue';
import Heading from '@/components/Heading.vue';
import InvitationList from '@/components/invitations/InvitationList.vue';
import InviteForm from '@/components/invitations/InviteForm.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useFormDialog } from '@/composables/useFormDialog';
import { usePermissions } from '@/composables/usePermissions';
import { useMe } from '@/composables/useMe';
import type { InvitationRow, Paginated, SelectOption, UserRow } from '@/types';

const { withMe } = useMe();

const props = defineProps<{
    users: Paginated<UserRow>;
    roleOptions: SelectOption[];
    inviteRoleOptions: SelectOption[];
    teamOptions: SelectOption[];
    invitations: InvitationRow[];
    companyOptions: SelectOption[];
    filters: { trashed: boolean };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Usuarios', href: UserController.index() }],
    },
});

const { can } = usePermissions();
const { open, editing, create, edit, close } = useFormDialog<UserRow>();
const inviting = ref(false);

const columns = [
    { key: 'full_name', label: 'Nombre' },
    { key: 'email', label: 'Correo' },
    { key: 'roles', label: 'Roles' },
    { key: 'teams', label: 'Teams' },
    ...(props.companyOptions.length
        ? [{ key: 'company', label: 'Empresa' }]
        : []),
];

const companyId = ref<number | null>(null);
const roles = ref<number[]>([]);
const teams = ref<number[]>([]);

watch(open, (isOpen) => {
    if (isOpen) {
        companyId.value = editing.value?.id_company ?? null;
        roles.value = editing.value?.roles.map((role) => role.id) ?? [];
        teams.value = editing.value?.teams.map((team) => team.id) ?? [];
    }
});

const teamChoices = computed(() =>
    companyId.value === null
        ? props.teamOptions
        : props.teamOptions.filter(
              (team) => team.company_id === companyId.value,
          ),
);

// Bloque K: roles globales + los de la empresa elegida (plataforma elige empresa).
const roleChoices = computed(() =>
    companyId.value === null
        ? props.roleOptions
        : props.roleOptions.filter(
              (role) =>
                  role.company_id == null ||
                  role.company_id === companyId.value,
          ),
);

function restore(user: UserRow): void {
    router.visit(UserController.restore(user.id), { preserveScroll: true });
}
</script>

<template>
    <Head title="Usuarios" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            title="Usuarios"
            description="Personas que pueden entrar a Arena, sus roles y sus teams."
        />

        <DataTable :columns="columns" :rows="users">
            <template #toolbar>
                <Button variant="outline" as-child>
                    <Link
                        :href="
                            UserController.index({
                                query: filters.trashed ? {} : { trashed: 1 },
                            })
                        "
                    >
                        {{ filters.trashed ? 'Ver activos' : 'Ver eliminados' }}
                    </Link>
                </Button>
                <Button
                    v-if="can('users.create') && !filters.trashed"
                    variant="outline"
                    @click="create"
                >
                    <Plus /> Nuevo usuario
                </Button>
                <Button
                    v-if="can('users.create') && !filters.trashed"
                    @click="inviting = true"
                >
                    <Send /> Invitar
                </Button>
            </template>
            <template #cell-full_name="{ row }">
                <span class="flex items-center gap-2">
                    <UserAvatar :user="row" size="size-7" />
                    {{ withMe(row.full_name, row.id) }}
                </span>
            </template>
            <template #cell-roles="{ row }">
                <div class="flex flex-wrap gap-1">
                    <Badge
                        v-for="role in row.roles"
                        :key="role.id"
                        variant="secondary"
                        >{{ role.name }}</Badge
                    >
                </div>
            </template>
            <template #cell-teams="{ row }">
                <span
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
            </template>
            <template #cell-company="{ row }">{{ row.company?.name }}</template>
            <template #actions="{ row }">
                <template v-if="row.deleted_at">
                    <Button
                        v-if="can('users.update')"
                        variant="ghost"
                        size="sm"
                        @click="restore(row)"
                    >
                        <RotateCcw /> Restaurar
                    </Button>
                </template>
                <template v-else>
                    <Button
                        v-if="can('users.update')"
                        variant="ghost"
                        size="icon"
                        aria-label="Editar"
                        @click="edit(row)"
                    >
                        <Pencil />
                    </Button>
                    <ConfirmDelete
                        v-if="can('users.delete')"
                        :action="UserController.destroy(row.id)"
                        title="¿Eliminar este usuario?"
                        description="El usuario no podrá entrar. Puedes restaurarlo desde 'Ver eliminados'."
                    >
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label="Eliminar"
                        >
                            <Trash2 class="text-destructive" />
                        </Button>
                    </ConfirmDelete>
                </template>
            </template>
        </DataTable>

        <section
            v-if="can('users.create') && !filters.trashed"
            class="flex flex-col gap-3"
        >
            <h2 class="text-sm font-medium">Invitaciones pendientes</h2>
            <InvitationList
                :invitations="invitations"
                :show-company="companyOptions.length > 0"
                :role-options="roleOptions"
                :team-options="teamOptions"
            />
        </section>
    </div>

    <FormDialog
        v-model:open="inviting"
        title="Invitar usuario"
        description="La persona crea su contraseña desde el enlace del correo."
    >
        <InviteForm
            :role-options="inviteRoleOptions"
            :team-options="teamOptions"
            :company-options="companyOptions"
            @success="inviting = false"
        />
    </FormDialog>

    <FormDialog
        v-model:open="open"
        :title="editing ? 'Editar usuario' : 'Nuevo usuario'"
    >
        <Form
            :key="editing?.id ?? 'new'"
            v-bind="
                editing
                    ? UserController.update.form(editing.id)
                    : UserController.store.form()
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
                <Label for="full_name">Nombre completo</Label>
                <Input
                    id="full_name"
                    name="full_name"
                    :default-value="editing?.full_name"
                    required
                />
                <InputError :message="errors.full_name" />
            </div>

            <DocumentFields
                :errors="errors"
                :default-type="editing?.document_type"
                :default-number="editing?.document_number"
            />

            <div class="grid gap-2">
                <Label for="email">Correo electrónico</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    :default-value="editing?.email"
                    required
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="password">{{
                    editing
                        ? 'Nueva contraseña (opcional)'
                        : 'Contraseña inicial'
                }}</Label>
                <p class="text-xs text-muted-foreground">
                    Si usas el número de documento, la persona deberá cambiarla
                    al entrar.
                </p>
                <PasswordInput
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    :required="!editing"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">Confirmar contraseña</Label>
                <PasswordInput
                    id="password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    :required="!editing"
                />
            </div>

            <div class="grid gap-2">
                <Label>Roles</Label>
                <MultiSelect
                    v-model="roles"
                    name="roles"
                    :options="roleChoices"
                    placeholder="Elegir roles"
                />
                <InputError :message="errors.roles ?? errors['roles.0']" />
            </div>

            <div class="grid gap-2">
                <Label>Teams</Label>
                <MultiSelect
                    v-model="teams"
                    name="teams"
                    :options="teamChoices"
                    avatar-kind="team"
                    placeholder="Elegir teams"
                />
                <InputError :message="errors.teams ?? errors['teams.0']" />
            </div>

            <Button type="submit" :disabled="processing">Guardar</Button>
        </Form>
    </FormDialog>
</template>
