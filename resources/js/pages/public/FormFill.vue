<script setup lang="ts">
/**
 * Página pública para llenar un formulario (sin el menú de la app).
 */
import { Form, Head } from '@inertiajs/vue3';
import { CheckCircle2 } from '@lucide/vue';
import PublicFormController from '@/actions/App/Http/Controllers/PublicFormController';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import FileDropInput from '@/components/files/FileDropInput.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { FormFieldType, SelectOption } from '@/types';

type PublicField = {
    id: number;
    name: string;
    description: string | null;
    type: Exclude<FormFieldType, 'task_name'>;
    is_required: boolean;
    options: SelectOption[];
};

defineProps<{
    form: {
        uuid: string;
        name: string;
        description: string | null;
        fields: PublicField[];
    };
    sent: boolean;
}>();

const fieldError = (
    errors: Record<string, string | undefined>,
    id: number,
): string | undefined =>
    errors[`answers.${id}`] ??
    Object.entries(errors).find(([key]) =>
        key.startsWith(`answers.${id}.`),
    )?.[1];

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm dark:bg-input/30';
</script>

<template>
    <Head :title="form.name" />

    <div class="min-h-screen bg-muted/40 px-4 py-10">
        <main class="mx-auto flex max-w-2xl flex-col gap-6">
            <div class="flex items-center gap-2 text-muted-foreground">
                <AppLogoIcon class="size-6 fill-current" />
                <span class="text-sm font-medium">Arena</span>
            </div>

            <section
                class="flex flex-col gap-2 rounded-xl border bg-background p-6"
            >
                <h1 class="text-2xl font-semibold">{{ form.name }}</h1>
                <p
                    v-if="form.description"
                    class="whitespace-pre-wrap text-muted-foreground"
                >
                    {{ form.description }}
                </p>
            </section>

            <section
                v-if="sent"
                class="flex flex-col items-center gap-3 rounded-xl border bg-background p-10 text-center"
            >
                <CheckCircle2 class="size-10 text-green-600" />
                <h2 class="text-lg font-semibold">
                    ¡Gracias! Tu respuesta fue enviada.
                </h2>
                <Button variant="outline" as-child>
                    <a :href="PublicFormController.show.url(form.uuid)"
                        >Enviar otra respuesta</a
                    >
                </Button>
            </section>

            <Form
                v-else
                v-bind="PublicFormController.submit.form(form.uuid)"
                class="flex flex-col gap-4"
                v-slot="{ errors, processing, progress }"
            >
                <!-- Trampa para robots: las personas no la ven ni la llenan. -->
                <div class="hidden" aria-hidden="true">
                    <label
                        >Sitio web
                        <input
                            type="text"
                            name="website"
                            tabindex="-1"
                            autocomplete="off"
                    /></label>
                </div>

                <div
                    v-for="field in form.fields"
                    :key="field.id"
                    class="flex flex-col gap-2 rounded-xl border bg-background p-6"
                >
                    <Label :for="`field-${field.id}`" class="text-base">
                        {{ field.name }}
                        <span
                            v-if="field.is_required"
                            class="text-destructive"
                            aria-label="obligatorio"
                            >*</span
                        >
                    </Label>
                    <p
                        v-if="field.description"
                        class="text-sm text-muted-foreground"
                    >
                        {{ field.description }}
                    </p>

                    <Input
                        v-if="field.type === 'text'"
                        :id="`field-${field.id}`"
                        :name="`answers[${field.id}]`"
                        :required="field.is_required"
                    />
                    <Textarea
                        v-else-if="field.type === 'long_text'"
                        :id="`field-${field.id}`"
                        :name="`answers[${field.id}]`"
                        rows="4"
                        :required="field.is_required"
                    />
                    <Input
                        v-else-if="field.type === 'number'"
                        :id="`field-${field.id}`"
                        type="number"
                        step="any"
                        :name="`answers[${field.id}]`"
                        :required="field.is_required"
                    />
                    <Input
                        v-else-if="field.type === 'date'"
                        :id="`field-${field.id}`"
                        type="date"
                        :name="`answers[${field.id}]`"
                        :required="field.is_required"
                    />
                    <div
                        v-else-if="field.type === 'boolean'"
                        class="flex gap-4 text-sm"
                    >
                        <label class="flex items-center gap-2">
                            <input
                                type="radio"
                                :name="`answers[${field.id}]`"
                                value="1"
                                :required="field.is_required"
                                class="accent-primary"
                            />
                            Sí
                        </label>
                        <label class="flex items-center gap-2">
                            <input
                                type="radio"
                                :name="`answers[${field.id}]`"
                                value="0"
                                class="accent-primary"
                            />
                            No
                        </label>
                    </div>
                    <select
                        v-else-if="
                            field.type === 'options' ||
                            field.type === 'model_attribute'
                        "
                        :id="`field-${field.id}`"
                        :name="`answers[${field.id}]`"
                        :required="field.is_required"
                        :class="selectClass"
                    >
                        <option value="">Seleccionar...</option>
                        <option
                            v-for="option in field.options"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                    <FileDropInput
                        v-else-if="field.type === 'bin'"
                        :name="`answers[${field.id}][]`"
                    />

                    <InputError :message="fieldError(errors, field.id)" />
                </div>

                <InputError :message="errors.website" />
                <progress
                    v-if="progress"
                    :value="progress.percentage"
                    max="100"
                    class="w-full"
                />
                <Button type="submit" size="lg" :disabled="processing"
                    >Enviar</Button
                >
            </Form>
        </main>
    </div>
</template>
