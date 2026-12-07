<script setup lang="ts">
/**
 * Lista de invitaciones pendientes con "Reenviar" (enlace nuevo) y "Cancelar".
 * Lo usan la pantalla Usuarios y el paso 3 del asistente de empresa nueva.
 */
import { router } from '@inertiajs/vue3';
import { Mail, X } from '@lucide/vue';
import InvitationController from '@/actions/App/Http/Controllers/InvitationController';
import EntityName from '@/components/common/EntityName.vue';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { InvitationRow } from '@/types';

defineProps<{
    invitations: InvitationRow[];
    showCompany?: boolean;
}>();

function resend(invitation: InvitationRow): void {
    router.visit(InvitationController.resend(invitation.id), {
        preserveScroll: true,
    });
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
            class="flex flex-wrap items-center gap-3 p-3"
        >
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium">
                    {{ invitation.full_name }}
                    <span class="font-normal text-muted-foreground"
                        >· {{ invitation.email }}</span
                    >
                </p>
                <p class="text-xs text-muted-foreground">
                    {{ invitation.role }}
                    <template v-if="invitation.teams?.length">
                        ·
                        <EntityName
                            v-for="team in invitation.teams"
                            :key="team.id"
                            kind="team"
                            :name="team.name"
                            :avatar="team.avatar"
                            size="size-4"
                            class="mr-2"
                        />
                    </template>
                    <template v-if="showCompany && invitation.company">
                        · {{ invitation.company }}
                    </template>
                </p>
            </div>
            <Badge v-if="invitation.is_expired" variant="destructive"
                >Vencida</Badge
            >
            <span v-else class="text-xs text-muted-foreground"
                >Vence {{ invitation.expires_at_diff }}</span
            >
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
        </li>
    </ul>
</template>
