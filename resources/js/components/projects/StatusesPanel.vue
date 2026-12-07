<script setup lang="ts">
/**
 * Lista y formulario de los estados de un proyecto (color, cerrado, orden).
 */
import { Form, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed } from 'vue';
import StatusController from '@/actions/App/Http/Controllers/StatusController';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
import FormDialog from '@/components/common/FormDialog.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useFormDialog } from '@/composables/useFormDialog';
import { usePermissions } from '@/composables/usePermissions';
import type { StatusRow } from '@/types';

const props = defineProps<{
    projectId: number;
    statuses: StatusRow[];
}>();

const { can } = usePermissions();
const { open, editing, create, edit, close } = useFormDialog<StatusRow>();
const page = usePage();
const deleteError = computed(
    () => page.props.errors?.status as string | undefined,
);

const action = computed(() =>
    editing.value
        ? StatusController.update.form([props.projectId, editing.value.id])
        : StatusController.store.form(props.projectId),
);
</script>

<template>
    <div class="flex flex-col gap-4">
        <div class="flex items-center justify-between gap-2">
            <p class="text-sm text-muted-foreground">
                Una tarea en un estado "cerrado" cuenta como terminada.
            </p>
            <Button v-if="can('status.create')" @click="create">
                <Plus /> Nuevo estado
            </Button>
        </div>

        <InputError :message="deleteError" />

        <ul class="divide-y rounded-xl border">
            <li
                v-for="status in statuses"
                :key="status.id"
                class="flex items-center gap-3 px-4 py-3"
            >
                <span
                    class="size-3 shrink-0 rounded-full"
                    :style="{ backgroundColor: status.color }"
                />
                <span class="font-medium">{{ status.name }}</span>
                <Badge v-if="status.is_closed" variant="secondary"
                    >Cerrado</Badge
                >
                <span class="ml-auto text-sm text-muted-foreground">
                    {{ status.tasks_count ?? 0 }} tareas
                </span>
                <Button
                    v-if="can('status.update')"
                    variant="ghost"
                    size="icon"
                    aria-label="Editar"
                    @click="edit(status)"
                >
                    <Pencil />
                </Button>
                <ConfirmDelete
                    v-if="can('status.delete')"
                    :action="StatusController.destroy([projectId, status.id])"
                    title="¿Eliminar este estado?"
                    description="Solo se puede eliminar si ninguna tarea lo usa."
                >
                    <Button variant="ghost" size="icon" aria-label="Eliminar">
                        <Trash2 class="text-destructive" />
                    </Button>
                </ConfirmDelete>
            </li>
        </ul>
    </div>

    <FormDialog
        v-model:open="open"
        :title="editing ? 'Editar estado' : 'Nuevo estado'"
    >
        <Form
            :key="editing?.id ?? 'new'"
            v-bind="action"
            class="flex flex-col gap-4"
            v-slot="{ errors, processing }"
            @success="close"
        >
            <div class="grid gap-2">
                <Label for="status-name">Nombre</Label>
                <Input
                    id="status-name"
                    name="name"
                    :default-value="editing?.name"
                    required
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid grid-cols-2 items-start gap-4">
                <div class="grid gap-2">
                    <Label for="status-color">Color</Label>
                    <Input
                        id="status-color"
                        type="color"
                        name="color"
                        class="h-9 p-1"
                        :default-value="editing?.color ?? '#94a3b8'"
                    />
                    <InputError :message="errors.color" />
                </div>
                <div class="grid gap-2">
                    <Label for="status-position">Orden</Label>
                    <Input
                        id="status-position"
                        type="number"
                        min="0"
                        name="position"
                        :default-value="editing?.position ?? statuses.length"
                        required
                    />
                    <InputError :message="errors.position" />
                </div>
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input
                    type="checkbox"
                    name="is_closed"
                    value="1"
                    :checked="editing?.is_closed"
                    class="size-4 accent-primary"
                />
                Este estado significa que la tarea está cerrada
            </label>

            <div class="grid gap-2">
                <Label for="status-description">Descripción</Label>
                <Textarea
                    id="status-description"
                    name="description"
                    :default-value="editing?.description ?? ''"
                />
                <InputError :message="errors.description" />
            </div>

            <Button type="submit" :disabled="processing">Guardar</Button>
        </Form>
    </FormDialog>
</template>
