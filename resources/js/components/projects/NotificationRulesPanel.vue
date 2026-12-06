<script setup lang="ts">
/**
 * Avisos del proyecto (bloque A): matriz "tipo de acción × a quién se avisa".
 * Cada casilla marcada = avisar a ese grupo de personas por esa acción. Nunca se
 * avisa a quien hizo la acción ni a quien no puede ver la tarea.
 * Sprints: solo aplica "Teams del proyecto" (no son de una tarea).
 */
import { Form } from '@inertiajs/vue3';
import ProjectNotificationRuleController from '@/actions/App/Http/Controllers/ProjectNotificationRuleController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';

defineProps<{
    projectId: number;
    /** evento → destinatarios marcados. */
    rules: Record<string, string[]>;
    usesDefaults: boolean;
    events: { value: string; label: string }[];
    recipients: { value: string; label: string }[];
    canEdit: boolean;
}>();

// Eventos sin tarea: solo tiene sentido "Teams del proyecto".
const projectOnly = ['sprint_closed', 'sprint_started'];
</script>

<template>
    <Form
        v-bind="ProjectNotificationRuleController.update.form(projectId)"
        class="flex flex-col gap-4"
        v-slot="{ errors, processing }"
    >
        <p class="text-sm text-muted-foreground">
            Marca a quién se le avisa por cada acción. Cada persona elige si le
            llega en la app y/o por correo.
            <span v-if="usesDefaults" class="block">
                Este proyecto usa los valores por defecto hasta que guardes.
            </span>
        </p>
        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-sm">
                <thead class="text-left text-xs text-muted-foreground">
                    <tr>
                        <th class="px-3 py-2 font-medium">Acción</th>
                        <th
                            v-for="recipient in recipients"
                            :key="recipient.value"
                            class="px-3 py-2 text-center font-medium whitespace-nowrap"
                        >
                            {{ recipient.label }}
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="event in events" :key="event.value">
                        <td class="px-3 py-2 whitespace-nowrap">
                            {{ event.label }}
                        </td>
                        <td
                            v-for="recipient in recipients"
                            :key="recipient.value"
                            class="px-3 py-2 text-center"
                        >
                            <input
                                v-if="
                                    !projectOnly.includes(event.value) ||
                                    recipient.value === 'project_teams'
                                "
                                type="checkbox"
                                class="size-4 accent-primary"
                                :name="`rules[${event.value}][]`"
                                :value="recipient.value"
                                :checked="
                                    rules[event.value]?.includes(
                                        recipient.value,
                                    )
                                "
                                :disabled="!canEdit"
                                :aria-label="`${event.label}: ${recipient.label}`"
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <InputError :message="errors.rules ?? errors['rules_keys.0']" />
        <Button
            v-if="canEdit"
            type="submit"
            class="self-start"
            :disabled="processing"
            >Guardar avisos</Button
        >
    </Form>
</template>
