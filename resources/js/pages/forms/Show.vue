<script setup lang="ts">
import { Form, Head, router, setLayoutProps } from '@inertiajs/vue3';
import {
    Copy,
    ExternalLink,
    Lock,
    LockOpen,
    Pencil,
    Plus,
    Trash2,
} from '@lucide/vue';
import { computed } from 'vue';
import FormController from '@/actions/App/Http/Controllers/FormController';
import FormFieldController from '@/actions/App/Http/Controllers/FormFieldController';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
import FormDialog from '@/components/common/FormDialog.vue';
import CopyLinkButton from '@/components/forms/CopyLinkButton.vue';
import FormFieldEditor from '@/components/forms/FormFieldEditor.vue';
import FormFieldInput from '@/components/forms/FormFieldInput.vue';
import FormSettingsFields from '@/components/forms/FormSettingsFields.vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useFormDialog } from '@/composables/useFormDialog';
import { usePermissions } from '@/composables/usePermissions';
import RichTextView from '@/components/editor/RichTextView.vue';
import type {
    FillField,
    FormFieldRow,
    FormFieldType,
    FormRow,
    SelectOption,
} from '@/types';

const props = defineProps<{
    form: FormRow;
    companyOptions: SelectOption[];
    groupOptions: (SelectOption & { project_id: number })[];
    statusOptions: (SelectOption & { project_id: number })[];
    userOptions: SelectOption[];
    formTypes: { value: string; label: string }[];
    fieldTypes: { value: FormFieldType; label: string }[];
    modelAttributes: SelectOption[];
    /** Campos tal como los ve quien llena el formulario (vista previa, bloque G). */
    preview: FillField[];
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Formularios', href: FormController.index() },
        { title: props.form.name, href: FormController.show(props.form.id) },
    ],
});

const { can } = usePermissions();
const fieldSheet = useFormDialog<FormFieldRow>();
const fields = computed(() => props.form.fields ?? []);
/** Bloque G: abre o cierra la recepción de respuestas sin borrar el formulario. */
function toggleResponses(): void {
    router.patch(
        FormController.toggleResponses.url(props.form.id),
        { accepting: !props.form.is_accepting_responses },
        { preserveScroll: true },
    );
}

/** Bloque G: crea una copia y abre su constructor. */
function duplicate(): void {
    router.post(FormController.duplicate.url(props.form.id));
}

const nextPosition = computed(
    () => Math.max(-1, ...fields.value.map((field) => field.position)) + 1,
);
</script>

<template>
    <Head :title="form.name" />

    <div class="grid gap-6 p-4 lg:grid-cols-[1fr_380px]">
        <section class="flex flex-col gap-4">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <Heading
                    :title="form.name"
                    :description="`${form.type_label} · ${form.task_counter} respuestas`"
                />
                <div class="flex flex-wrap gap-2">
                    <Badge
                        :variant="
                            form.is_accepting_responses
                                ? 'secondary'
                                : 'destructive'
                        "
                        class="self-center"
                    >
                        {{
                            form.is_accepting_responses
                                ? 'Recibiendo respuestas'
                                : 'Recepción cerrada'
                        }}
                    </Badge>
                    <CopyLinkButton :url="form.public_url" />
                    <Button variant="outline" size="sm" as-child>
                        <a
                            :href="form.public_url"
                            target="_blank"
                            rel="noopener"
                            ><ExternalLink /> Abrir</a
                        >
                    </Button>
                    <Button
                        v-if="can('forms.update')"
                        variant="outline"
                        size="sm"
                        @click="toggleResponses"
                    >
                        <template v-if="form.is_accepting_responses"
                            ><Lock /> Cerrar recepción</template
                        >
                        <template v-else><LockOpen /> Abrir recepción</template>
                    </Button>
                    <Button
                        v-if="can('forms.create')"
                        variant="outline"
                        size="sm"
                        @click="duplicate"
                        ><Copy /> Duplicar</Button
                    >
                    <ConfirmDelete
                        v-if="can('forms.delete')"
                        :action="FormController.destroy(form.id)"
                        title="¿Eliminar este formulario?"
                        description="El link dejará de funcionar. Las tareas ya creadas no se borran."
                    >
                        <Button variant="outline" size="sm"
                            ><Trash2 class="text-destructive" />
                            Eliminar</Button
                        >
                    </ConfirmDelete>
                </div>
            </div>

            <Tabs default-value="fields">
                <TabsList>
                    <TabsTrigger value="fields">Campos</TabsTrigger>
                    <TabsTrigger value="preview">Vista previa</TabsTrigger>
                </TabsList>
                <TabsContent value="fields" class="flex flex-col gap-4 pt-2">
                    <div class="flex justify-end">
                        <Button
                            v-if="can('forms.update')"
                            size="sm"
                            @click="fieldSheet.create"
                            ><Plus /> Agregar campo</Button
                        >
                    </div>

                    <p
                        v-if="fields.length === 0"
                        class="rounded-xl border p-8 text-center text-sm text-muted-foreground"
                    >
                        Aún no hay campos. Quien llene el formulario solo creará
                        una tarea con el nombre base.
                    </p>

                    <ul class="flex flex-col gap-2">
                        <li
                            v-for="field in fields"
                            :key="field.id"
                            class="flex items-start gap-3 rounded-xl border p-4"
                        >
                            <div class="flex min-w-0 flex-1 flex-col gap-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-medium">{{
                                        field.name
                                    }}</span>
                                    <Badge variant="outline">{{
                                        field.type_label
                                    }}</Badge>
                                    <Badge
                                        v-if="field.is_required"
                                        variant="secondary"
                                        >Obligatorio</Badge
                                    >
                                </div>
                                <p
                                    v-if="field.description"
                                    class="text-sm text-muted-foreground"
                                >
                                    {{ field.description }}
                                </p>
                                <p
                                    v-if="field.options.length"
                                    class="text-sm text-muted-foreground"
                                >
                                    {{
                                        field.options
                                            .map((option) => option.name)
                                            .join(' · ')
                                    }}
                                </p>
                            </div>
                            <template v-if="can('forms.update')">
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    aria-label="Editar campo"
                                    @click="fieldSheet.edit(field)"
                                >
                                    <Pencil />
                                </Button>
                                <ConfirmDelete
                                    :action="
                                        FormFieldController.destroy([
                                            form.id,
                                            field.id,
                                        ])
                                    "
                                    title="¿Eliminar este campo?"
                                >
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label="Eliminar campo"
                                        ><Trash2 class="text-destructive"
                                    /></Button>
                                </ConfirmDelete>
                            </template>
                        </li>
                    </ul>
                </TabsContent>
                <TabsContent value="preview" class="pt-2">
                    <!-- Bloque G: se ve igual que el link, pero no envía nada. -->
                    <div class="flex flex-col gap-4 rounded-xl bg-muted/40 p-4">
                        <p class="text-xs text-muted-foreground">
                            Así lo ve quien llena el formulario. Desde aquí no
                            se envían respuestas.
                        </p>
                        <section
                            class="flex flex-col gap-2 rounded-xl border bg-background p-6"
                        >
                            <h3 class="text-2xl font-semibold">
                                {{ form.name }}
                            </h3>
                            <RichTextView
                                v-if="form.description"
                                :html="form.description"
                            />
                        </section>
                        <form class="flex flex-col gap-4" @submit.prevent>
                            <FormFieldInput
                                v-for="field in preview"
                                :key="field.id"
                                :field="field"
                                id-prefix="preview"
                            />
                            <Button type="button" size="lg" disabled
                                >Enviar</Button
                            >
                        </form>
                    </div>
                </TabsContent>
            </Tabs>
        </section>

        <aside
            v-if="can('forms.update')"
            class="flex flex-col gap-4 rounded-xl border p-4"
        >
            <h2 class="font-semibold">Configuración</h2>
            <Form
                v-bind="FormController.update.form(form.id)"
                class="flex flex-col gap-4"
                v-slot="{ errors, processing }"
            >
                <FormSettingsFields
                    :form="form"
                    :errors="errors"
                    :company-options="companyOptions"
                    :group-options="groupOptions"
                    :status-options="statusOptions"
                    :user-options="userOptions"
                    :form-types="formTypes"
                />
                <Button type="submit" :disabled="processing"
                    >Guardar configuración</Button
                >
            </Form>
        </aside>
    </div>

    <FormDialog
        v-model:open="fieldSheet.open.value"
        :title="fieldSheet.editing.value ? 'Editar campo' : 'Nuevo campo'"
        size="xl"
    >
        <FormFieldEditor
            :key="fieldSheet.editing.value?.id ?? 'new'"
            :form-id="form.id"
            :field="fieldSheet.editing.value"
            :next-position="nextPosition"
            :field-types="fieldTypes"
            :model-attributes="modelAttributes"
            @saved="fieldSheet.close"
        />
    </FormDialog>
</template>
