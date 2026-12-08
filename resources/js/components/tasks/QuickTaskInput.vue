<script setup lang="ts">
/**
 * Creación rápida de tareas (estilo ClickUp) al final de cada estado, en lista y tablero:
 * se escribe solo el título y con Enter se crea la tarea en ese estado. El campo se
 * limpia y queda enfocado para escribir la siguiente. Escape borra lo escrito.
 * Valores por defecto: prioridad "normal" y la sección elegida en el menú (o la primera del
 * proyecto). El resto se completa después en el detalle de la tarea.
 * Con parentId crea una subtarea (fila indentada debajo de la tarea, como ClickUp).
 */
import { router } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { nextTick, ref } from 'vue';
import TaskController from '@/actions/App/Http/Controllers/TaskController';
import InputError from '@/components/InputError.vue';
import { Spinner } from '@/components/ui/spinner';

const props = defineProps<{
    projectId: number;
    statusId: number;
    statusName: string;
    /** Secciones (grupos) donde queda la tarea (al menos una). */
    groupIds: number[];
    /** Tarea padre: crea una subtarea. */
    parentId?: number | null;
    placeholder?: string;
}>();

/**
 * Enfoca el campo sin que el navegador mueva el scroll horizontal de la tabla (el campo
 * de subtarea está dentro de una tabla con scroll). Solo baja/sube la página si el campo
 * no se ve.
 */
function focusInput(): void {
    const element = input.value;

    if (!element) {
        return;
    }

    element.focus({ preventScroll: true });
    const rect = element.getBoundingClientRect();

    if (rect.top < 0 || rect.bottom > window.innerHeight) {
        window.scrollBy({
            top: rect.top - window.innerHeight / 2,
            behavior: 'smooth',
        });
    }
}

defineExpose({ focus: focusInput });

const name = ref('');
const saving = ref(false);
const error = ref<string | undefined>();
const input = ref<HTMLInputElement | null>(null);

function submit(): void {
    const title = name.value.trim();

    if (!title || saving.value) {
        return;
    }

    saving.value = true;
    error.value = undefined;

    router.post(
        TaskController.store.url(props.projectId),
        {
            name: title,
            id_status: props.statusId,
            priority: 'normal',
            groups: props.groupIds,
            id_parent: props.parentId ?? null,
        },
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                name.value = '';
            },
            onError: (errors) => {
                error.value =
                    errors.name ?? errors.groups ?? Object.values(errors)[0];
            },
            onFinish: () => {
                saving.value = false;
                // Listo para escribir la siguiente tarea.
                void nextTick(focusInput);
            },
        },
    );
}

function cancel(): void {
    name.value = '';
    error.value = undefined;
    input.value?.blur();
}
</script>

<template>
    <div class="grid gap-1">
        <label
            class="flex items-center gap-2 rounded-md px-3 py-2 text-sm text-muted-foreground focus-within:bg-background focus-within:ring-1 focus-within:ring-ring hover:bg-muted/50"
        >
            <Spinner v-if="saving" class="size-4" />
            <Plus v-else class="size-4 shrink-0" />
            <input
                ref="input"
                v-model="name"
                type="text"
                maxlength="255"
                :readonly="saving"
                :aria-label="`Nueva tarea en ${statusName}`"
                :placeholder="placeholder ?? 'Agregar tarea y presionar Enter'"
                class="min-w-0 flex-1 bg-transparent text-foreground outline-none placeholder:text-muted-foreground"
                @keydown.enter.prevent="submit"
                @keydown.esc.prevent="cancel"
            />
        </label>
        <InputError :message="error" class="px-3" />
    </div>
</template>
