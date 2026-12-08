<script setup lang="ts">
/**
 * Caja para escribir un comentario con formato (TipTap, como la descripción): negrita,
 * cursiva, tachado, listas, código y enlaces. Produce HTML; el servidor lo limpia
 * (RichText::sanitize) antes de guardarlo.
 * - Menciones: "@" + letras abre la lista de personas que ven la tarea (↑/↓, Enter o Tab
 *   para elegir, Esc para cerrar). Queda "@Nombre" en negrita y se envía en mentions[].
 *   Si se borra el nombre del texto, deja de estar mencionada.
 * - Ctrl/Cmd + Enter envía (emite "submit").
 * - Archivos soltados o pegados sobre el texto se emiten con "files" (se adjuntan).
 * Envía inputs ocultos "comment" y "mentions[]" para usarse dentro de <Form>.
 */
import { Placeholder } from '@tiptap/extensions';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import {
    Bold,
    Code,
    Italic,
    Link2,
    List,
    ListOrdered,
    Strikethrough,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import UserAvatar from '@/components/common/UserAvatar.vue';
import type { SelectOption } from '@/types';

const props = withDefaults(
    defineProps<{
        options: SelectOption[];
        placeholder?: string;
    }>(),
    {
        placeholder: 'Escribe un mensaje... usa @ para mencionar',
    },
);

const emit = defineEmits<{ submit: []; files: [files: File[]] }>();

const html = defineModel<string>({ default: '' });
const mentions = defineModel<number[]>('mentions', { default: () => [] });

const query = ref<string | null>(null);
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

const editor = useEditor({
    content: html.value,
    extensions: [
        StarterKit.configure({
            heading: false,
            horizontalRule: false,
            link: { openOnClick: false, autolink: true, protocols: ['mailto'] },
        }),
        Placeholder.configure({ placeholder: props.placeholder }),
    ],
    editorProps: {
        attributes: {
            class: 'rich-text max-h-48 min-h-16 overflow-y-auto px-3 py-2 text-sm outline-none',
        },
        handleKeyDown: (_view, event) => onKeydown(event),
        handleDrop: (_view, event) => takeFiles(event.dataTransfer?.files),
        handlePaste: (_view, event) => takeFiles(event.clipboardData?.files),
    },
    onUpdate: ({ editor: instance }) => {
        html.value = instance.isEmpty ? '' : instance.getHTML();
        detect();
    },
    onSelectionUpdate: () => detect(),
    onBlur: () => {
        query.value = null;
    },
});

// Si el valor cambia desde afuera (ej. al enviar se vacía), el editor lo muestra.
watch(html, (value) => {
    const current = editor.value?.isEmpty ? '' : editor.value?.getHTML();

    if (editor.value && value !== current) {
        editor.value.commands.setContent(value || '', { emitUpdate: false });
    }

    // Si se borra "@Nombre" del texto, la persona deja de estar mencionada.
    const text = editor.value?.getText() ?? '';
    const kept = mentions.value.filter((id) => {
        const option = props.options.find((item) => item.value === id);

        return option !== undefined && text.includes(`@${option.label}`);
    });

    if (kept.length !== mentions.value.length) {
        mentions.value = kept;
    }
});

onBeforeUnmount(() => editor.value?.destroy());

/** Archivos soltados o pegados: se adjuntan al comentario (no van dentro del texto). */
function takeFiles(list: FileList | null | undefined): boolean {
    const files = Array.from(list ?? []);

    if (files.length === 0) {
        return false;
    }

    emit('files', files);

    return true;
}

/** Busca un "@algo" justo antes del cursor (al inicio o después de un espacio). */
function detect(): void {
    const state = editor.value?.state;

    if (!state || !state.selection.empty) {
        query.value = null;

        return;
    }

    const { $from } = state.selection;
    const before = $from.parent.textBetween(0, $from.parentOffset, '\n', ' ');
    const match = /(?:^|\s)@([^\s@]{0,30})$/u.exec(before);

    if (match) {
        if (query.value !== match[1]) {
            active.value = 0;
        }

        query.value = match[1] ?? '';
    } else {
        query.value = null;
    }
}

function choose(option: SelectOption): void {
    const instance = editor.value;

    if (!instance || query.value === null) {
        return;
    }

    const to = instance.state.selection.from;
    const from = to - query.value.length - 1;

    instance
        .chain()
        .focus()
        .deleteRange({ from, to })
        .insertContent([
            {
                type: 'text',
                text: `@${option.label}`,
                marks: [{ type: 'bold' }],
            },
            { type: 'text', text: ' ' },
        ])
        .unsetBold()
        .run();

    if (!mentions.value.includes(option.value)) {
        mentions.value = [...mentions.value, option.value];
    }

    query.value = null;
}

function onKeydown(event: KeyboardEvent): boolean {
    if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') {
        event.preventDefault();
        emit('submit');

        return true;
    }

    if (query.value === null || !matches.value.length) {
        return false;
    }

    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        const step = event.key === 'ArrowDown' ? 1 : -1;
        active.value =
            (active.value + step + matches.value.length) % matches.value.length;

        return true;
    }

    if (event.key === 'Enter' || event.key === 'Tab') {
        choose(matches.value[active.value]!);

        return true;
    }

    if (event.key === 'Escape') {
        query.value = null;

        return true;
    }

    return false;
}

function setLink(): void {
    const previous = editor.value?.getAttributes('link').href as
        | string
        | undefined;
    const url = window.prompt('Dirección del enlace', previous ?? 'https://');

    if (url === null) {
        return;
    }

    if (url === '') {
        editor.value?.chain().focus().unsetLink().run();

        return;
    }

    editor.value?.chain().focus().setLink({ href: url }).run();
}

const actions = [
    {
        label: 'Negrita',
        icon: Bold,
        run: () => editor.value?.chain().focus().toggleBold().run(),
        active: () => editor.value?.isActive('bold'),
    },
    {
        label: 'Cursiva',
        icon: Italic,
        run: () => editor.value?.chain().focus().toggleItalic().run(),
        active: () => editor.value?.isActive('italic'),
    },
    {
        label: 'Tachado',
        icon: Strikethrough,
        run: () => editor.value?.chain().focus().toggleStrike().run(),
        active: () => editor.value?.isActive('strike'),
    },
    {
        label: 'Lista',
        icon: List,
        run: () => editor.value?.chain().focus().toggleBulletList().run(),
        active: () => editor.value?.isActive('bulletList'),
    },
    {
        label: 'Lista numerada',
        icon: ListOrdered,
        run: () => editor.value?.chain().focus().toggleOrderedList().run(),
        active: () => editor.value?.isActive('orderedList'),
    },
    {
        label: 'Código',
        icon: Code,
        run: () => editor.value?.chain().focus().toggleCode().run(),
        active: () => editor.value?.isActive('code'),
    },
    {
        label: 'Enlace',
        icon: Link2,
        run: setLink,
        active: () => editor.value?.isActive('link'),
    },
];

/** Pone el cursor en la caja (ej. al elegir "Responder"). */
function focus(): void {
    editor.value?.commands.focus('end');
}

defineExpose({ focus });
</script>

<template>
    <div class="relative">
        <div
            class="rounded-md border border-input bg-background focus-within:border-ring dark:bg-input/30"
        >
            <EditorContent :editor="editor" />
            <div
                v-if="editor"
                class="flex flex-wrap gap-0.5 border-t p-1"
                role="toolbar"
                aria-label="Formato del mensaje"
            >
                <button
                    v-for="action in actions"
                    :key="action.label"
                    type="button"
                    class="rounded p-1 text-muted-foreground hover:bg-muted hover:text-foreground"
                    :class="{ 'bg-muted text-foreground': action.active?.() }"
                    :title="action.label"
                    :aria-label="action.label"
                    @click="action.run"
                >
                    <component :is="action.icon" class="size-3.5" />
                </button>
            </div>
        </div>

        <!-- Lista de personas para mencionar (encima de la caja, como en un chat). -->
        <ul
            v-if="query !== null && matches.length"
            role="listbox"
            class="absolute bottom-full z-50 mb-1 max-h-56 w-64 overflow-y-auto rounded-md border bg-popover p-1 text-sm shadow-md"
        >
            <li
                v-for="(option, index) in matches"
                :key="option.value"
                role="option"
                :aria-selected="index === active"
                class="flex cursor-pointer items-center gap-2 rounded px-2 py-1"
                :class="{ 'bg-muted': index === active }"
                @mousedown.prevent="choose(option)"
                @mouseenter="active = index"
            >
                <UserAvatar
                    :user="{ full_name: option.label, avatar: option.avatar }"
                    size="size-5"
                />
                <span class="truncate">{{ option.label }}</span>
            </li>
        </ul>

        <input type="hidden" name="comment" :value="html" />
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
