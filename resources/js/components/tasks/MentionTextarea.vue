<script setup lang="ts">
/**
 * Caja de comentario con menciones escribiendo "@" (bloque C).
 * - Al escribir "@" + letras aparece la lista de personas que pueden ver la tarea,
 *   filtrada mientras escribes (sin importar tildes ni mayúsculas).
 * - Flechas ↑/↓ para moverse, Enter o Tab para elegir, Esc para cerrar.
 * - Al elegir, queda "@Nombre Apellido " en el texto y la persona se manda como
 *   mención (mentions[]). Si borras su nombre del texto, deja de estar mencionada.
 * El servidor valida igual que antes: solo personas que pueden ver la tarea.
 */
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue';
import type { SelectOption } from '@/types';

const props = withDefaults(
    defineProps<{
        options: SelectOption[];
        name?: string;
        placeholder?: string;
        rows?: number;
        required?: boolean;
    }>(),
    {
        name: 'comment',
        placeholder: 'Escribe un comentario... usa @ para mencionar',
        rows: 3,
        required: false,
    },
);

const text = defineModel<string>({ default: '' });
const mentions = defineModel<number[]>('mentions', { default: () => [] });

const textarea = useTemplateRef<HTMLTextAreaElement>('textarea');
const query = ref<string | null>(null);
const queryStart = ref(0);
const active = ref(0);

const normalize = (value: string): string =>
    value.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

const matches = computed(() => {
    if (query.value === null) {
        return [];
    }

    const needle = normalize(query.value);

    return props.options
        .filter((option) => normalize(option.label).includes(needle))
        .slice(0, 8);
});

const mentioned = computed(() =>
    props.options.filter((option) => mentions.value.includes(option.value)),
);

/** Busca un "@algo" justo antes del cursor (al inicio o después de un espacio). */
function detect(): void {
    const element = textarea.value;

    if (!element) {
        return;
    }

    const before = text.value.slice(0, element.selectionStart ?? 0);
    const match = /(?:^|\s)@([^\s@]{0,30})$/u.exec(before);

    if (match) {
        query.value = match[1] ?? '';
        queryStart.value = before.length - (match[1]?.length ?? 0) - 1;
        active.value = 0;
    } else {
        query.value = null;
    }
}

async function choose(option: SelectOption): Promise<void> {
    const element = textarea.value;
    const end = element?.selectionStart ?? text.value.length;
    const insert = `@${option.label} `;

    text.value =
        text.value.slice(0, queryStart.value) + insert + text.value.slice(end);

    if (!mentions.value.includes(option.value)) {
        mentions.value = [...mentions.value, option.value];
    }

    query.value = null;
    await nextTick();
    const caret = queryStart.value + insert.length;
    element?.focus();
    element?.setSelectionRange(caret, caret);
}

function onKeydown(event: KeyboardEvent): void {
    if (query.value === null || !matches.value.length) {
        return;
    }

    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        const step = event.key === 'ArrowDown' ? 1 : -1;
        active.value =
            (active.value + step + matches.value.length) % matches.value.length;
    } else if (event.key === 'Enter' || event.key === 'Tab') {
        event.preventDefault();
        void choose(matches.value[active.value]!);
    } else if (event.key === 'Escape') {
        event.preventDefault();
        query.value = null;
    }
}

// Si se borra "@Nombre" del texto, la persona deja de estar mencionada.
watch(text, (value) => {
    const kept = mentions.value.filter((id) => {
        const option = props.options.find((item) => item.value === id);

        return option !== undefined && value.includes(`@${option.label}`);
    });

    if (kept.length !== mentions.value.length) {
        mentions.value = kept;
    }
});
</script>

<template>
    <div class="relative">
        <textarea
            ref="textarea"
            v-model="text"
            :name="name"
            :rows="rows"
            :required="required"
            :placeholder="placeholder"
            role="combobox"
            aria-autocomplete="list"
            :aria-expanded="query !== null && matches.length > 0"
            class="flex min-h-16 w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 md:text-sm dark:bg-input/30"
            @input="detect"
            @click="detect"
            @keydown="onKeydown"
            @blur="query = null"
        />
        <ul
            v-if="query !== null && matches.length"
            role="listbox"
            class="absolute z-50 mt-1 max-h-56 w-64 overflow-y-auto rounded-md border bg-popover p-1 text-sm shadow-md"
        >
            <li
                v-for="(option, index) in matches"
                :key="option.value"
                role="option"
                :aria-selected="index === active"
                class="cursor-pointer rounded px-2 py-1"
                :class="{ 'bg-muted': index === active }"
                @mousedown.prevent="choose(option)"
                @mouseenter="active = index"
            >
                {{ option.label }}
            </li>
        </ul>
        <input
            v-for="id in mentions"
            :key="id"
            type="hidden"
            name="mentions[]"
            :value="id"
        />
        <p v-if="mentioned.length" class="mt-1 text-xs text-muted-foreground">
            Mencionas a:
            {{ mentioned.map((option) => option.label).join(', ') }}
        </p>
    </div>
</template>
