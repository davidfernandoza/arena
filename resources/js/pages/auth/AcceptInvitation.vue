<script setup lang="ts">
/**
 * Página del enlace de invitación: la persona solo elige su contraseña.
 * Nombre, correo y empresa vienen de la invitación (no se editan).
 * Si el enlace ya no sirve (vencido, usado, cancelado o empresa desactivada) lo avisa.
 */
import { Form, Head } from '@inertiajs/vue3';
import InvitationAcceptController from '@/actions/App/Http/Controllers/InvitationAcceptController';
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
    token: string;
    invitation: { full_name: string; email: string; company: string } | null;
    passwordRules: string;
}>();
</script>

<template>
    <Head title="Aceptar invitación" />

    <div v-if="!invitation" class="flex flex-col gap-4 text-center">
        <p class="text-sm">
            Este enlace ya no es válido. Puede que haya vencido, que ya se haya
            usado o que la invitación se haya cancelado.
        </p>
        <p class="text-sm text-muted-foreground">
            Pide a quien te invitó que te envíe una nueva.
        </p>
        <TextLink :href="login()" class="text-sm">Ir a iniciar sesión</TextLink>
    </div>

    <Form
        v-else
        v-bind="InvitationAcceptController.store.form(token)"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <p class="text-center text-sm">
            Te invitaron a <strong>{{ invitation.company }}</strong>.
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
