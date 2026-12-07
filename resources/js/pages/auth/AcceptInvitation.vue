<script setup lang="ts">
/**
 * Aceptar invitación en dos pasos, sin tokens en la URL:
 * 1) Correo + código que llegó por email (si no hay invitación validada en la sesión).
 * 2) Documento, foto y contraseña. Nombre, correo y empresa vienen de la invitación.
 */
import { Form, Head } from '@inertiajs/vue3';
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
        description: 'Crea tu contraseña para entrar a Arena.',
    },
});

defineProps<{
    codeLength: number;
    invitation: { full_name: string; email: string; company: string } | null;
    passwordRules: string;
}>();
</script>

<template>
    <Head title="Aceptar invitación" />

    <Form
        v-if="!invitation"
        v-bind="InvitationAcceptController.verify.form()"
        class="flex flex-col gap-6"
        v-slot="{ errors, processing }"
    >
        <p class="text-center text-sm text-muted-foreground">
            Escribe tu correo y el código que llegó en el correo de invitación.
        </p>

        <div class="grid gap-2">
            <Label for="invite_email">Correo electrónico</Label>
            <Input
                id="invite_email"
                type="email"
                name="email"
                required
                v-focus
                autocomplete="email"
                placeholder="correo@ejemplo.com"
            />
            <InputError :message="errors.email" />
        </div>

        <div class="grid gap-2">
            <Label for="invite_code">Código de invitación</Label>
            <Input
                id="invite_code"
                name="code"
                required
                :maxlength="codeLength + 2"
                autocomplete="one-time-code"
                autocapitalize="characters"
                spellcheck="false"
                class="text-center font-mono text-lg tracking-[0.3em] uppercase"
                placeholder="ABCD2345"
            />
            <InputError :message="errors.code" />
        </div>

        <Button type="submit" class="w-full" :disabled="processing">
            <Spinner v-if="processing" />
            Continuar
        </Button>

        <p class="text-center text-sm text-muted-foreground">
            ¿Ya tienes cuenta?
            <TextLink :href="login()">Inicia sesión</TextLink>
        </p>
    </Form>

    <Form
        v-else
        v-bind="InvitationAcceptController.store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <p class="text-center text-sm">
            Te invitaron a <strong>{{ invitation.company }}</strong>.
            <TextLink
                :href="
                    InvitationAcceptController.show({ query: { cambiar: 1 } })
                "
                class="ml-1"
            >
                Usar otro código
            </TextLink>
        </p>

        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="full_name">Nombre completo</Label>
                <Input
                    id="full_name"
                    :default-value="invitation.full_name"
                    readonly
                />
            </div>

            <div class="grid gap-2">
                <Label for="email">Correo electrónico</Label>
                <Input
                    id="email"
                    type="email"
                    :default-value="invitation.email"
                    autocomplete="email"
                    readonly
                />
            </div>

            <DocumentFields :errors="errors" />

            <div class="grid gap-2">
                <Label>Foto de perfil (opcional)</Label>
                <ImageCropField
                    name="avatar"
                    :fallback="invitation.full_name"
                />
                <InputError :message="errors.avatar" />
            </div>

            <div class="grid gap-2">
                <Label for="password">Contraseña</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    v-focus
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

            <Button type="submit" class="w-full" :disabled="processing">
                <Spinner v-if="processing" />
                Crear mi cuenta
            </Button>
        </div>
    </Form>
</template>
