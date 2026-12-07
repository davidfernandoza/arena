<script setup lang="ts">
/**
 * Restablecer contraseña con el código que llegó al correo (sin enlaces con token).
 * El correo viene de la sesión (pantalla anterior) y no se puede cambiar aquí.
 */
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { email as sendCode, request, update } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Elige una contraseña nueva',
        description: 'Escribe el código que te enviamos y tu contraseña nueva.',
    },
});

defineProps<{
    email: string;
    status?: string;
    codeLength: number;
    expireMinutes: number;
    passwordRules: string;
}>();

const code = ref('');
</script>

<template>
    <Head title="Restablecer contraseña" />

    <div class="flex flex-col gap-6">
        <p class="text-center text-sm text-muted-foreground">
            Si <strong class="text-foreground">{{ email }}</strong> tiene una
            cuenta, le enviamos un código que vence en {{ expireMinutes }}
            minutos. Revisa también la carpeta de spam.
        </p>

        <Form
            v-bind="update.form()"
            :reset-on-error="['password', 'password_confirmation']"
            @error="(errors) => errors.code && (code = '')"
            v-slot="{ errors, processing }"
            class="grid gap-6"
        >
            <div class="grid justify-items-center gap-2">
                <Label for="code">Código</Label>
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
            </div>

            <div class="grid gap-2">
                <Label for="password">Contraseña nueva</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    placeholder="Contraseña nueva"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">Confirmar contraseña</Label>
                <PasswordInput
                    id="password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    placeholder="Confirmar contraseña"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <Button
                type="submit"
                class="w-full"
                :disabled="processing || code.length !== codeLength"
                data-test="reset-password-button"
            >
                <Spinner v-if="processing" />
                Cambiar contraseña
            </Button>
        </Form>

        <Form
            v-bind="sendCode.form()"
            class="flex flex-col items-center gap-2 text-center text-sm"
            v-slot="{ processing }"
        >
            <input type="hidden" name="email" :value="email" />
            <Button
                type="submit"
                variant="secondary"
                class="w-full"
                :disabled="processing"
            >
                <Spinner v-if="processing" />
                Enviar un código nuevo
            </Button>
            <TextLink :href="request()">Usar otro correo</TextLink>
        </Form>
    </div>
</template>
