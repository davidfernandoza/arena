<script setup lang="ts">
/**
 * Módulo "Mi empresa" (solo roles de compañía): nombre y logo de la empresa propia,
 * con cuántas personas y teams tiene. El administrador (companies.update) los edita;
 * los demás solo los ven. El logo se recorta en cuadrado (ImageCropField) y, sin logo,
 * la empresa se muestra con sus iniciales.
 */
import { Form, Head } from '@inertiajs/vue3';
import { Building2 } from '@lucide/vue';
import MyCompanyController from '@/actions/App/Http/Controllers/MyCompanyController';
import EntityAvatar from '@/components/common/EntityAvatar.vue';
import ImageCropField from '@/components/common/ImageCropField.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineProps<{
    company: {
        name: string;
        logo: string | null;
        users_count: number;
        teams_count: number;
    };
    /** true = puede cambiar nombre y logo (administrador de la empresa). */
    canUpdate: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Mi empresa', href: MyCompanyController.show() },
        ],
    },
});
</script>

<template>
    <Head title="Mi empresa" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            title="Mi empresa"
            :description="
                canUpdate
                    ? 'Nombre y logo con los que tu equipo ve la empresa en Arena.'
                    : 'Datos de tu empresa. Solo el administrador los puede cambiar.'
            "
        />

        <section class="flex max-w-xl flex-col gap-4 rounded-xl border p-6">
            <!-- Administrador: formulario (logo arriba del nombre). -->
            <Form
                v-if="canUpdate"
                v-bind="MyCompanyController.update.form()"
                class="flex flex-col gap-4"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label>Logo (opcional)</Label>
                    <ImageCropField
                        :key="company.logo ?? 'sin-logo'"
                        name="logo"
                        shape="square"
                        :icon="Building2"
                        :current="company.logo"
                        :fallback="company.name"
                    />
                    <InputError :message="errors.logo" />
                </div>
                <div class="grid gap-2">
                    <Label for="company_name">Nombre de la empresa</Label>
                    <Input
                        id="company_name"
                        name="name"
                        :default-value="company.name"
                        required
                    />
                    <InputError :message="errors.name" />
                </div>
                <Button type="submit" class="self-start" :disabled="processing"
                    >Guardar</Button
                >
            </Form>

            <!-- Resto de roles: solo lectura. -->
            <div v-else class="flex items-center gap-4">
                <EntityAvatar
                    :src="company.logo"
                    :name="company.name"
                    size="size-16"
                />
                <p class="text-lg font-medium">{{ company.name }}</p>
            </div>

            <p class="border-t pt-4 text-sm text-muted-foreground">
                {{ company.users_count }}
                {{ company.users_count === 1 ? 'persona' : 'personas' }} ·
                {{ company.teams_count }}
                {{ company.teams_count === 1 ? 'team' : 'teams' }}
            </p>
        </section>
    </div>
</template>
