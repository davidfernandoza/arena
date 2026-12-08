<script setup lang="ts">
/**
 * Zona para arrastrar y soltar (o elegir) archivos. Va dentro de un <Form> de Inertia
 * y envía los archivos con el nombre indicado (por defecto "files[]"). Muestra los tipos y el tamaño permitidos
 * (vienen del servidor; el servidor vuelve a validar todo).
 */
import { usePage } from '@inertiajs/vue3';
import { Paperclip, X } from '@lucide/vue';
import { computed, ref, useTemplateRef } from 'vue';

const props = withDefaults(
    defineProps<{ compact?: boolean; name?: string }>(),
    {
        compact: false,
        name: 'files[]',
    },
);

const page = usePage();
const rules = computed(() => page.props.fileRules);
const accept = computed(() =>
    rules.value.extensions.map((extension) => `.${extension}`).join(','),
);
const input = useTemplateRef<HTMLInputElement>('input');
const selected = ref<File[]>([]);
const over = ref(false);

function sync(files: File[]): void {
    const transfer = new DataTransfer();
    files.forEach((file) => transfer.items.add(file));

    if (input.value) {
        input.value.files = transfer.files;
    }

    selected.value = files;
}

function onDrop(event: DragEvent): void {
    over.value = false;
    sync([...selected.value, ...Array.from(event.dataTransfer?.files ?? [])]);
}

function remove(index: number): void {
    sync(selected.value.filter((_, position) => position !== index));
}

/**
 * Limpia la selección (al enviar con éxito).
 */
function clear(): void {
    sync([]);
}

/**
 * Agrega archivos desde afuera (ej. soltados en cualquier parte del chat de comentarios).
 */
function add(files: File[]): void {
    sync([...selected.value, ...files]);
}

defineExpose({ clear, add });
</script>

<template>
    <div class="flex flex-col gap-2">
        <label
            class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-dashed text-sm text-muted-foreground hover:bg-muted/50"
            :class="[
                props.compact ? 'p-2' : 'p-6',
                { 'border-primary bg-muted/50': over },
            ]"
            @dragover.prevent="over = true"
            @dragleave="over = false"
            @drop.prevent="onDrop"
        >
            <Paperclip class="size-4" />
            <span>{{
                props.compact
                    ? 'Adjuntar archivos'
                    : 'Arrastra archivos aquí o haz clic para elegir'
            }}</span>
            <input
                ref="input"
                type="file"
                :name="props.name"
                multiple
                class="sr-only"
                :accept="accept"
                @change="
                    selected = Array.from(
                        ($event.target as HTMLInputElement).files ?? [],
                    )
                "
            />
        </label>
        <p v-if="!props.compact" class="text-xs text-muted-foreground">
            Máximo {{ rules.max_per_upload }} archivos de
            {{ Math.round(rules.max_kb / 1024) }} MB. Tipos:
            {{ rules.extensions.join(', ') }}.
        </p>
        <ul v-if="selected.length" class="flex flex-col gap-1 text-sm">
            <li
                v-for="(file, index) in selected"
                :key="`${file.name}-${index}`"
                class="flex items-center gap-2"
            >
                <span class="truncate">{{ file.name }}</span>
                <button
                    type="button"
                    class="text-muted-foreground hover:text-destructive"
                    :aria-label="`Quitar ${file.name}`"
                    @click="remove(index)"
                >
                    <X class="size-3.5" />
                </button>
            </li>
        </ul>
    </div>
</template>
