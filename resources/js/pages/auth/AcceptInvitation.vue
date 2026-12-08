<script setup lang="ts">
/**
 * Terminar el registro desde una invitación. Se llega con el botón del correo (enlace
 * firmado, InvitationAcceptController::link()), que deja la invitación validada en la sesión.
 * Formulario: foto primero y luego los campos en 2 columnas (nombre editable, correo de la
 * invitación bloqueado, documento y contraseña).
 * Sin invitación validada (enlace vencido, ya usado o reenviado) se explica qué hacer.
 */
import { Form, Head } from '@inertiajs/vue3';
import { Lock, MailWarning } from '@lucide/vue';
import InvitationAcceptController from '@/actions/App/Http/Controllers/InvitationAcceptController';
import DocumentFields from '@/components/common/DocumentFields.vue';
import ImageCropField from '@/components/common/ImageCropField.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';

defineOptions({
    layout: {
        title: 'Únete a tu equipo',
        description: 'Termina tu registro para entrar a Arena.',
        wide: true,
    },
});

defineProps<{
    invitation: { full_name: string; email: string; company: string } | null;
    passwordRules: string;
}>();
</script>

<template>
    <Head title="Aceptar invitación" />

    <!-- Sin invitación en la sesión: el enlace no sirve o se abrió la página directo. -->
    <div
        v-if="!invitation"
        class="mx-auto flex max-w-sm flex-col items-center gap-4 text-center"
    >
        <MailWarning class="size-10 text-brand-500" />
        <p class="text-sm text-muted-foreground">
            Para unirte, abre el botón <strong>Terminar mi registro</strong> del
            correo de invitación. Si el enlace venció o ya no funciona, pide a
            tu empresa que te reenvíe la invitación.
        </p>
        <p class="text-sm text-muted-foreground">
            ¿Ya tienes cuenta?
            <TextLink :href="login()">Inicia sesión</TextLink>
        </p>
    </div>

    <Form
        v-else
        v-bind="InvitationAcceptController.store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <p class="text-center text-sm">
            Te invitaron a <strong>{{ invitation.company }}</strong>.
        </p>

        <div class="grid items-start gap-4 sm:grid-cols-2">
            <!-- Foto primero, a lo ancho. -->
            <div class="grid gap-2 sm:col-span-2">
                <Label>Foto de perfil (opcional)</Label>
                <ImageCropField
                    name="avatar"
                    :fallback="invitation.full_name"
                />
                <InputError :message="errors.avatar" />
            </div>

            <div class="grid gap-2">
                <Label for="full_name">Nombre completo</Label>
                <!-- Viene de la invitación; la persona lo puede corregir. -->
                <Input
                    id="full_name"
                    name="full_name"
                    :default-value="invitation.full_name"
                    required
                    v-focus
                    maxlength="255"
                    autocomplete="name"
                    placeholder="Nombre y apellidos"
                />
                <InputError :message="errors.full_name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Correo electrónico</Label>
                <!-- Bloqueado: la cuenta se crea con el correo de la invitación (el servidor
                     ignora cualquier correo que se envíe). -->
                <div class="relative">
                    <Input
                        id="email"
                        type="email"
                        :default-value="invitation.email"
                        autocomplete="email"
                        disabled
                        class="pr-9"
                        aria-describedby="email_hint"
                    />
                    <Lock
                        class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                </div>
                <p id="email_hint" class="text-xs text-muted-foreground">
                    Es el correo de la invitación y no se puede cambiar.
                </p>
            </div>

            <!-- Tipo y número de documento (ya vienen en 2 columnas). -->
            <DocumentFields :errors="errors" class="sm:col-span-2" />

            <div class="grid gap-2">
                <Label for="password">Contraseña</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    autocomplete="new-password"
                    placeholder="Contraseña"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">Confirmar contraseña</Label>
                <PasswordInput
                    id="password_confirmation"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    placeholder="Confirmar contraseña"
                    :passwordrules="passwordRules"
                />
            </div>
        </div>

        <Button type="submit" class="w-full" :disabled="processing">
            <Spinner v-if="processing" />
            Crear mi cuenta
        </Button>
    </Form>
</template>
