<script setup lang="ts">
/**
 * Configuración → Notificaciones (bloque A): por cada tipo de aviso, elegir si llega
 * a la campanita (App) y/o por correo. Sin marcar ninguno = silenciado.
 */
import { Form, Head } from '@inertiajs/vue3';
import NotificationPreferenceController from '@/actions/App/Http/Controllers/Settings/NotificationPreferenceController';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';

defineProps<{
    events: { value: string; label: string; app: boolean; mail: boolean }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Notificaciones',
                href: NotificationPreferenceController.edit(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Notificaciones" />

    <h1 class="sr-only">Notificaciones</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Notificaciones"
            description="Elige cómo te llega cada tipo de aviso. A quién se avisa lo decide cada proyecto."
        />

        <Form
            v-bind="NotificationPreferenceController.update.form()"
            class="flex flex-col gap-4"
            v-slot="{ processing }"
        >
            <table class="w-full text-sm">
                <thead class="text-left text-xs text-muted-foreground">
                    <tr>
                        <th class="py-2 font-medium">Tipo de aviso</th>
                        <th class="w-20 py-2 text-center font-medium">App</th>
                        <th class="w-20 py-2 text-center font-medium">
                            Correo
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="event in events" :key="event.value">
                        <td class="py-2">{{ event.label }}</td>
                        <td class="py-2 text-center">
                            <input
                                type="checkbox"
                                class="size-4 accent-primary"
                                :name="`channels[${event.value}][app]`"
                                value="1"
                                :checked="event.app"
                                :aria-label="`${event.label}: en la app`"
                            />
                        </td>
                        <td class="py-2 text-center">
                            <input
                                type="checkbox"
                                class="size-4 accent-primary"
                                :name="`channels[${event.value}][mail]`"
                                value="1"
                                :checked="event.mail"
                                :aria-label="`${event.label}: por correo`"
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
            <Button type="submit" class="self-start" :disabled="processing"
                >Guardar</Button
            >
        </Form>
    </div>
</template>
