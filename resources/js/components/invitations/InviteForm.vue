<script setup lang="ts">
/**
 * Formulario para invitar a una persona: nombre, correo, rol de compañía y teams.
 * Lo usan la pantalla Usuarios y el paso 3 del asistente de empresa nueva.
 * Al enviarse con éxito emite "success" (para cerrar el panel o limpiar).
 */
import { Form } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import InvitationController from '@/actions/App/Http/Controllers/InvitationController';
import MultiSelect from '@/components/common/MultiSelect.vue';
import SelectField from '@/components/common/SelectField.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { SelectOption } from '@/types';

const props = withDefaults(
    defineProps<{
        roleOptions: SelectOption[];
        teamOptions: SelectOption[];
        companyOptions?: SelectOption[];
    }>(),
    { companyOptions: () => [] },
);

const emit = defineEmits<{ success: [] }>();

const companyId = ref<number | null>(null);
const roleId = ref<number | null>(null);
const teams = ref<number[]>([]);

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

function onSuccess(): void {
    roleId.value = null;
    teams.value = [];
    emit('success');
}
</script>

<template>
    <Form
        v-bind="InvitationController.store.form()"
        class="flex flex-col gap-4"
        reset-on-success
        v-slot="{ errors, processing }"
        @success="onSuccess"
    >
        <div v-if="companyOptions.length" class="grid gap-2">
            <Label for="invite_company">Empresa</Label>
            <SelectField
                id="invite_company"
                v-model="companyId"
                name="id_company"
                :options="companyOptions"
            />
            <InputError :message="errors.id_company" />
        </div>

        <div class="grid gap-2">
            <Label for="invite_full_name">Nombre completo</Label>
            <Input id="invite_full_name" name="full_name" required />
            <InputError :message="errors.full_name" />
        </div>

        <div class="grid gap-2">
            <Label for="invite_email">Correo electrónico</Label>
            <Input id="invite_email" type="email" name="email" required />
            <InputError :message="errors.email" />
        </div>

        <div class="grid gap-2">
            <Label for="invite_role">Rol</Label>
            <SelectField
                id="invite_role"
                v-model="roleId"
                name="id_role"
                :options="roleChoices"
                placeholder="Elegir rol"
            />
            <InputError :message="errors.id_role" />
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

        <p class="text-xs text-muted-foreground">
            Le llegará un correo con un enlace para crear su contraseña.
        </p>

        <Button type="submit" :disabled="processing">Enviar invitación</Button>
    </Form>
</template>
