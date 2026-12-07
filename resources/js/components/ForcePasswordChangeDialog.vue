<script setup lang="ts">
/**
 * Modal obligatorio para cambiar la contraseña. Se abre solo cuando el backend marca
 * auth.user.must_change_password (la contraseña es igual al número de documento).
 * No se puede cerrar: ni con Escape, ni con clic afuera, ni con la X. Solo desaparece
 * cuando la contraseña se cambia (el backend recalcula la marca) o al cerrar sesión.
 * Reutiliza el mismo endpoint de Configuración → Seguridad.
 */
import { Form, Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';

const page = usePage();
const open = computed(
    () => page.props.auth.user?.must_change_password === true,
);
</script>

<template>
    <Dialog :open="open">
        <DialogContent
            :show-close-button="false"
            @escape-key-down.prevent
            @pointer-down-outside.prevent
            @interact-outside.prevent
        >
            <DialogHeader>
                <DialogTitle>Cambia tu contraseña</DialogTitle>
                <DialogDescription>
                    Tu contraseña es igual a tu número de documento. Por
                    seguridad debes cambiarla antes de continuar.
                </DialogDescription>
            </DialogHeader>

            <Form
                v-bind="SecurityController.update.form()"
                :options="{ preserveScroll: true }"
                :reset-on-error="[
                    'password',
                    'password_confirmation',
                    'current_password',
                ]"
                class="flex flex-col gap-4"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="force_current_password">
                        Contraseña actual (tu número de documento)
                    </Label>
                    <PasswordInput
                        id="force_current_password"
                        name="current_password"
                        autocomplete="current-password"
                        required
                    />
                    <InputError :message="errors.current_password" />
                </div>

                <div class="grid gap-2">
                    <Label for="force_password">Nueva contraseña</Label>
                    <PasswordInput
                        id="force_password"
                        name="password"
                        autocomplete="new-password"
                        required
                    />
                    <InputError :message="errors.password" />
                </div>

                <div class="grid gap-2">
                    <Label for="force_password_confirmation">
                        Confirmar contraseña
                    </Label>
                    <PasswordInput
                        id="force_password_confirmation"
                        name="password_confirmation"
                        autocomplete="new-password"
                        required
                    />
                    <InputError :message="errors.password_confirmation" />
                </div>

                <div class="flex items-center justify-between gap-4">
                    <Link
                        :href="logout()"
                        as="button"
                        class="text-sm text-muted-foreground underline underline-offset-4"
                        @click="router.flushAll()"
                    >
                        Cerrar sesión
                    </Link>
                    <Button type="submit" :disabled="processing">
                        <Spinner v-if="processing" />
                        Guardar contraseña
                    </Button>
                </div>
            </Form>
        </DialogContent>
    </Dialog>
</template>
