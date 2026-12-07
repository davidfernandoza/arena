<script setup lang="ts">
/**
 * Verificación de correo con código: la persona escribe el código que le llegó por
 * email. Puede pedir uno nuevo (invalida el anterior) o cerrar sesión.
 */
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import VerifyEmailCodeController from '@/actions/App/Http/Controllers/Auth/VerifyEmailCodeController';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        title: 'Verifica tu correo',
        description:
            'Escribe el código que te enviamos por correo electrónico.',
    },
});

defineProps<{
    status?: string;
    email: string;
    codeLength: number;
    expireMinutes: number;
}>();

const code = ref('');
</script>

<template>
    <Head title="Verificación de correo" />

    <div class="flex flex-col gap-6">
        <p class="text-center text-sm text-muted-foreground">
            Enviamos un código a
            <strong class="text-foreground">{{ email }}</strong>. Vence en
            {{ expireMinutes }} minutos. Si no lo ves, revisa la carpeta de
            spam.
        </p>

        <div
            v-if="status === 'verification-link-sent'"
            class="text-center text-sm font-medium text-green-600"
        >
            Te enviamos un código nuevo. El anterior ya no sirve.
        </div>

        <Form
            v-bind="VerifyEmailCodeController.store.form()"
            class="flex flex-col items-center gap-4"
            reset-on-error
            @error="code = ''"
            v-slot="{ errors, processing }"
        >
            <input type="hidden" name="code" :value="code" />
            <InputOTP
                id="code"
                v-model="code"
                :maxlength="codeLength"
                :disabled="processing"
                inputmode="numeric"
                autocomplete="one-time-code"
                autofocus
            >
                <InputOTPGroup>
                    <InputOTPSlot
                        v-for="index in codeLength"
                        :key="index"
                        :index="index - 1"
                    />
                </InputOTPGroup>
            </InputOTP>
            <InputError :message="errors.code" />

            <Button
                type="submit"
                class="w-full"
                :disabled="processing || code.length !== codeLength"
            >
                <Spinner v-if="processing" />
                Verificar correo
            </Button>
        </Form>

        <Form
            v-bind="send.form()"
            class="flex flex-col items-center gap-3 text-center"
            v-slot="{ processing }"
        >
            <Button :disabled="processing" variant="secondary" class="w-full">
                <Spinner v-if="processing" />
                Enviar un código nuevo
            </Button>

            <TextLink :href="logout()" as="button" class="text-sm">
                Cerrar sesión
            </TextLink>
        </Form>
    </div>
</template>
