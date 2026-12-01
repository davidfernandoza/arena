<script setup lang="ts">
/**
 * Formulario para subir archivos a un dueño (tarea, comentario o carpeta) de un
 * proyecto, con barra de progreso.
 */
import { Form } from '@inertiajs/vue3';
import { useTemplateRef } from 'vue';
import FileController from '@/actions/App/Http/Controllers/FileController';
import FileDropInput from '@/components/files/FileDropInput.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';

defineProps<{
    projectId: number;
    ownerType: 'task' | 'comment' | 'group';
    ownerId: number;
}>();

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
        v-bind="FileController.store.form(projectId)"
        class="flex flex-col gap-2"
        v-slot="{ errors, processing, progress }"
        @success="uploaded"
    >
        <input type="hidden" name="owner_type" :value="ownerType" />
        <input type="hidden" name="owner_id" :value="ownerId" />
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
