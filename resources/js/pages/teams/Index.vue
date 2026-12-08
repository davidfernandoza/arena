<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Crown, Pencil, Plus, Trash2, UsersRound } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import TeamController from '@/actions/App/Http/Controllers/TeamController';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
import DataTable from '@/components/common/DataTable.vue';
import EntityAvatar from '@/components/common/EntityAvatar.vue';
import FormDialog from '@/components/common/FormDialog.vue';
import ImageCropField from '@/components/common/ImageCropField.vue';
import MultiSelect from '@/components/common/MultiSelect.vue';
import SelectField from '@/components/common/SelectField.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import MemberCount from '@/components/teams/MemberCount.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useFormDialog } from '@/composables/useFormDialog';
import { usePermissions } from '@/composables/usePermissions';
import { useMe } from '@/composables/useMe';
import type { Paginated, SelectOption, TeamRow } from '@/types';

const { withMe } = useMe();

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
const { open, editing, create, edit, close } = useFormDialog<TeamRow>();

const columns = [
    { key: 'name', label: 'Nombre' },
    { key: 'leader', label: 'Líder' },
    { key: 'users', label: 'Miembros' },
    ...(props.companyOptions.length
        ? [{ key: 'company', label: 'Empresa' }]
        : []),
];

const companyId = ref<number | null>(null);
const members = ref<number[]>([]);
// Líder del team: uno solo, elegido entre los miembros (bloque T).
const leader = ref<number | null>(null);

watch(open, (isOpen) => {
    if (isOpen) {
        companyId.value = editing.value?.id_company ?? null;
        members.value = editing.value?.users.map((user) => user.id) ?? [];
        leader.value = editing.value?.id_leader ?? null;
    }
});

// Si se quita al líder de los miembros, el team queda sin líder.
watch(members, (ids) => {
    if (leader.value !== null && !ids.includes(leader.value)) {
        leader.value = null;
    }
});

const leaderOptions = computed(() =>
    props.userOptions.filter((user) => members.value.includes(user.value)),
);

const leaderName = (row: TeamRow): string | undefined => {
    const leader = row.users.find((user) => user.id === row.id_leader);

    return leader ? withMe(leader.full_name, leader.id) : undefined;
};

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
            <template #cell-name="{ row }">
                <span class="flex items-center gap-2 font-medium">
                    <EntityAvatar
                        :src="row.avatar"
                        :name="row.name"
                        size="size-7"
                    />
                    {{ row.name }}
                    <Badge
                        v-if="row.is_default"
                        variant="secondary"
                        title="Team por defecto de la empresa: se puede renombrar, no eliminar."
                        >Por defecto</Badge
                    >
                </span>
            </template>
            <template #cell-users="{ row }">
                <MemberCount
                    :names="
                        row.users.map((user) => withMe(user.full_name, user.id))
                    "
                />
            </template>
            <template #cell-leader="{ row }">
                <span v-if="leaderName(row)" class="flex items-center gap-1">
                    <Crown class="size-3 text-amber-500" />
                    {{ leaderName(row) }}
                </span>
                <span v-else class="text-muted-foreground">Sin líder</span>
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
                    v-if="can('teams.delete') && !row.is_default"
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

    <FormDialog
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
                <Label>Imagen del team (opcional)</Label>
                <ImageCropField
                    :key="editing?.avatar ?? 'sin-imagen'"
                    name="avatar"
                    :icon="UsersRound"
                    shape="square"
                    :current="editing?.avatar ?? null"
                    :fallback="editing?.name ?? ''"
                />
                <InputError :message="errors.avatar" />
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

            <div class="grid gap-2">
                <Label for="id_leader">Líder</Label>
                <select
                    id="id_leader"
                    v-model="leader"
                    name="id_leader"
                    :disabled="!leaderOptions.length"
                    class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:opacity-50 dark:bg-input/30"
                >
                    <option :value="null">Sin líder</option>
                    <option
                        v-for="option in leaderOptions"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
                <p class="text-xs text-muted-foreground">
                    Solo uno por team, elegido entre los miembros. Será líder en
                    los proyectos donde esté este team.
                </p>
                <InputError :message="errors.id_leader" />
            </div>

            <Button type="submit" :disabled="processing">Guardar</Button>
        </Form>
    </FormDialog>
</template>
