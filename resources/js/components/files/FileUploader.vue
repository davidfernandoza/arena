<script setup lang="ts">
/**
 * Formulario para subir archivos a un dueño (tarea, comentario o carpeta) de un
 * proyecto, con barra de progreso. Con "action" sube a otra ruta (ej. carpeta de un
 * área de documentos de la empresa, bloque W) y no manda owner_type/owner_id.
 */
import { Form } from '@inertiajs/vue3';
import { computed, useTemplateRef } from 'vue';
import FileController from '@/actions/App/Http/Controllers/FileController';
import FileDropInput from '@/components/files/FileDropInput.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    projectId?: number;
    ownerType?: 'task' | 'comment' | 'group';
    ownerId?: number;
    /** Ruta propia (Wayfinder .form()); si viene, se ignoran projectId/owner. */
    action?: {
        action: string;
        method: 'get' | 'post' | 'put' | 'patch' | 'delete';
    };
}>();

const formAttributes = computed(
    () => props.action ?? FileController.store.form(props.projectId ?? 0),
);

const emit = defineEmits<{ uploaded: [] }>();
const dropInput =
    useTemplateRef<InstanceType<typeof FileDropInput>>('dropInput');

function uploaded(): void {
    dropInput.value?.clear();
    emit('uploaded');
}
</script>

<template>
    <Form
        v-bind="formAttributes"
        class="flex flex-col gap-2"
        v-slot="{ errors, processing, progress }"
        @success="uploaded"
    >
        <template v-if="!action">
            <input type="hidden" name="owner_type" :value="ownerType" />
            <input type="hidden" name="owner_id" :value="ownerId" />
        </template>
        <FileDropInput ref="dropInput" />
        <progress
            v-if="progress"
            :value="progress.percentage"
            max="100"
            class="w-full"
        >
            {{ progress.percentage }}%
        </progress>
        <InputError
            :message="
                errors.files ??
                Object.entries(errors).find(([key]) =>
                    key.startsWith('files.'),
                )?.[1]
            "
        />
        <Button type="submit" size="sm" class="self-end" :disabled="processing"
            >Subir</Button
        >
    </Form>
</template>
