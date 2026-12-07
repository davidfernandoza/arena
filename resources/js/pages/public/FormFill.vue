<script setup lang="ts">
/**
 * Página pública para llenar un formulario (sin el menú de la app).
 */
import { Form, Head } from '@inertiajs/vue3';
import { CheckCircle2, Lock } from '@lucide/vue';
import PublicFormController from '@/actions/App/Http/Controllers/PublicFormController';
import AppLogoMark from '@/components/AppLogoMark.vue';
import AppWordmark from '@/components/AppWordmark.vue';
import RichTextView from '@/components/editor/RichTextView.vue';
import FormFieldInput from '@/components/forms/FormFieldInput.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import type { FillField } from '@/types';

defineProps<{
    form: {
        uuid: string;
        name: string;
        description: string | null;
        fields: FillField[];
    };
    /** false = la recepción de respuestas está cerrada (bloque G). */
    accepting: boolean;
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
</script>

<template>
    <Head :title="form.name" />

    <div class="min-h-screen bg-muted/40 px-4 py-10">
        <main class="mx-auto flex max-w-2xl flex-col gap-6">
            <div class="flex items-center gap-2">
                <AppLogoMark class="size-7" />
                <AppWordmark class="text-lg" />
            </div>

            <section
                class="flex flex-col gap-2 rounded-xl border bg-background p-6"
            >
                <h1 class="text-2xl font-semibold">{{ form.name }}</h1>
                <!-- HTML limpiado en el servidor (bloque X). -->
                <RichTextView
                    v-if="form.description"
                    :html="form.description"
                />
            </section>

            <section
                v-if="!accepting"
                class="flex flex-col items-center gap-3 rounded-xl border bg-background p-10 text-center"
            >
                <Lock class="size-10 text-muted-foreground" />
                <h2 class="text-lg font-semibold">
                    Este formulario no está recibiendo respuestas.
                </h2>
                <p class="text-sm text-muted-foreground">
                    Si crees que es un error, avísale a quien te compartió el
                    link.
                </p>
            </section>

            <section
                v-else-if="sent"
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

                <FormFieldInput
                    v-for="field in form.fields"
                    :key="field.id"
                    :field="field"
                    :error="fieldError(errors, field.id)"
                />

                <InputError :message="errors.website" />
                <InputError :message="errors.form" />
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
