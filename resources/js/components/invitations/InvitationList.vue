<script setup lang="ts">
/**
 * Lista de invitaciones pendientes con "Reenviar" (enlace nuevo), "Cancelar" y, si se pasan
 * roleOptions y teamOptions, lápiz para cambiar el rol y los teams (en la misma fila).
 * Lo usan la pantalla Usuarios y el paso Usuarios del asistente de empresa nueva.
 */
import { router } from '@inertiajs/vue3';
import { Mail, Pencil, X } from '@lucide/vue';
import { ref } from 'vue';
import InvitationController from '@/actions/App/Http/Controllers/InvitationController';
import EntityName from '@/components/common/EntityName.vue';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
import MultiSelect from '@/components/common/MultiSelect.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { InvitationRow, SelectOption } from '@/types';

const props = defineProps<{
    invitations: InvitationRow[];
    showCompany?: boolean;
    /** Con estas opciones se puede editar rol y teams de cada invitación. */
    roleOptions?: SelectOption[];
    teamOptions?: SelectOption[];
}>();

function resend(invitation: InvitationRow): void {
    router.visit(InvitationController.resend(invitation.id), {
        preserveScroll: true,
    });
}

// --- Editar rol y teams ---
const editingId = ref<number | null>(null);
const role = ref<number | null>(null);
const teams = ref<number[]>([]);
const saving = ref(false);
const errors = ref<Record<string, string>>({});

/** Opciones de la empresa de la invitación (plataforma ve varias empresas). */
const forCompany = (
    options: SelectOption[] | undefined,
    invitation: InvitationRow,
): SelectOption[] =>
    (options ?? []).filter(
        (option) =>
            option.company_id == null ||
            invitation.id_company == null ||
            option.company_id === invitation.id_company,
    );

function edit(invitation: InvitationRow): void {
    editingId.value = invitation.id;
    role.value = invitation.id_role ?? null;
    teams.value = (invitation.teams ?? []).map((team) => team.id);
    errors.value = {};
}

function save(invitation: InvitationRow): void {
    saving.value = true;
    router.put(
        InvitationController.update.url(invitation.id),
        { id_role: role.value, teams: teams.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                editingId.value = null;
            },
            onError: (bag) => {
                errors.value = bag;
            },
            onFinish: () => {
                saving.value = false;
            },
        },
    );
}
</script>

<template>
    <p v-if="!invitations.length" class="text-sm text-muted-foreground">
        No hay invitaciones pendientes.
    </p>
    <ul v-else class="divide-y rounded-lg border">
        <li
            v-for="invitation in invitations"
            :key="invitation.id"
            class="flex flex-wrap items-start gap-x-3 gap-y-1 p-3"
        >
            <!-- Nombre y debajo el correo. -->
            <div class="grid min-w-0 flex-1 gap-0.5">
                <p class="truncate text-sm font-medium">
                    {{ invitation.full_name }}
                </p>
                <p class="truncate text-xs text-muted-foreground">
                    {{ invitation.email }}
                </p>
            </div>
            <!-- Vencimiento y acciones en un bloque: el texto queda a la altura de los botones. -->
            <div class="flex items-center gap-3">
                <Badge v-if="invitation.is_expired" variant="destructive"
                    >Vencida</Badge
                >
                <span v-else class="text-xs text-muted-foreground"
                    >Vence {{ invitation.expires_at_diff }}</span
                >
                <Button
                    v-if="roleOptions && teamOptions"
                    variant="ghost"
                    size="icon"
                    aria-label="Editar rol y teams"
                    title="Editar rol y teams"
                    @click="edit(invitation)"
                >
                    <Pencil />
                </Button>
                <Button variant="ghost" size="sm" @click="resend(invitation)">
                    <Mail /> Reenviar
                </Button>
                <ConfirmDelete
                    :action="InvitationController.destroy(invitation.id)"
                    title="¿Cancelar esta invitación?"
                    description="El enlace que le llegó por correo dejará de servir."
                    confirm-text="Cancelar invitación"
                >
                    <Button variant="ghost" size="icon" aria-label="Cancelar">
                        <X class="text-destructive" />
                    </Button>
                </ConfirmDelete>
            </div>
            <!-- "Rol:" (y empresa) y "Teams:" en una línea que ocupa toda la fila. -->
            <div
                class="flex w-full min-w-0 basis-full items-center gap-x-3 text-xs whitespace-nowrap text-muted-foreground"
            >
                <span class="shrink-0">
                    <span class="font-medium">Rol:</span>
                    {{ invitation.role }}
                    <template v-if="showCompany && invitation.company">
                        · {{ invitation.company }}
                    </template>
                </span>
                <span
                    v-if="invitation.teams?.length"
                    class="flex min-w-0 items-center gap-x-1.5 overflow-hidden"
                >
                    <span class="shrink-0 font-medium">Teams:</span>
                    <EntityName
                        v-for="team in (invitation.teams ?? []).slice(0, 1)"
                        :key="team.id"
                        kind="team"
                        :name="team.name"
                        :avatar="team.avatar"
                        size="size-4"
                    />
                    <!-- Solo 1 team; el resto en el title de los tres puntos. -->
                    <span
                        v-if="(invitation.teams ?? []).length > 1"
                        class="shrink-0 cursor-help"
                        :title="
                            (invitation.teams ?? [])
                                .slice(1)
                                .map((team) => team.name)
                                .join(', ')
                        "
                        >…</span
                    >
                </span>
            </div>
            <!-- Editar rol y teams (a lo ancho de la fila). -->
            <div
                v-if="editingId === invitation.id"
                class="grid w-full basis-full gap-2 rounded-md border bg-muted/30 p-2 sm:grid-cols-2"
            >
                <div class="grid gap-1">
                    <label
                        :for="`invitation-role-${invitation.id}`"
                        class="text-xs font-medium"
                        >Rol</label
                    >
                    <select
                        :id="`invitation-role-${invitation.id}`"
                        v-model="role"
                        class="h-9 rounded-md border border-input bg-background px-2 text-sm dark:bg-input/30"
                    >
                        <option
                            v-for="option in forCompany(
                                roleOptions,
                                invitation,
                            )"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                    <InputError :message="errors.id_role" />
                </div>
                <div class="grid gap-1">
                    <span class="text-xs font-medium">Teams</span>
                    <MultiSelect
                        v-model="teams"
                        :options="forCompany(teamOptions, invitation)"
                        avatar-kind="team"
                        placeholder="Elegir teams"
                    />
                    <InputError
                        :message="
                            Object.entries(errors).find(([key]) =>
                                key.startsWith('teams'),
                            )?.[1]
                        "
                    />
                </div>
                <div class="flex justify-end gap-2 sm:col-span-2">
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        @click="editingId = null"
                        >Cancelar</Button
                    >
                    <Button
                        type="button"
                        size="sm"
                        :disabled="saving || role === null"
                        @click="save(invitation)"
                        >Guardar</Button
                    >
                </div>
            </div>
        </li>
    </ul>
</template>
