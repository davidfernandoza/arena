<script setup lang="ts">
/**
 * Campos del documento de identificación (tipo + número) para usar dentro de un
 * <Form> de Inertia. Envía document_type y document_number por su atributo name.
 * Las opciones de tipo llegan compartidas desde el backend (documentTypes).
 * Se usa en registro, aceptar invitación, administración de usuarios y perfil.
 */
import { usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import SelectField from '@/components/common/SelectField.vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const props = withDefaults(
    defineProps<{
        errors: Record<string, string | undefined>;
        defaultType?: string | null;
        defaultNumber?: string | null;
    }>(),
    { defaultType: null, defaultNumber: null },
);

const documentTypes = usePage().props.documentTypes;
const documentType = ref<string | number | null>(props.defaultType);
</script>

<template>
    <div class="grid items-start gap-4 sm:grid-cols-2">
        <div class="grid gap-2">
            <Label for="document_type">Tipo de documento</Label>
            <SelectField
                id="document_type"
                v-model="documentType"
                name="document_type"
                :options="documentTypes"
                placeholder="Elegir tipo"
            />
            <InputError :message="errors.document_type" />
        </div>

        <div class="grid gap-2">
            <Label for="document_number">Número de documento</Label>
            <Input
                id="document_number"
                name="document_number"
                :default-value="defaultNumber ?? undefined"
                required
                maxlength="20"
                inputmode="text"
                autocomplete="off"
                placeholder="Sin puntos ni espacios"
            />
            <InputError :message="errors.document_number" />
        </div>
    </div>
</template>
