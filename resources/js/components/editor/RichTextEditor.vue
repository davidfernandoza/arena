<script setup lang="ts">
/**
 * Editor de texto con formato (bloque 0.1), con TipTap v3 (solo extensiones gratis):
 * negrita, cursiva, subrayado, tachado, títulos, listas, checklist, citas, código,
 * enlaces, tablas e imágenes (solo si la tarea ya existe: allowImages + uploadImage).
 * Produce HTML; el servidor lo limpia (RichText::sanitize) antes de guardar.
 * Con "name" agrega un input oculto para usarlo dentro de <Form> de Inertia.
 */
import { Image } from '@tiptap/extension-image';
import { TaskItem, TaskList } from '@tiptap/extension-list';
import { TableKit } from '@tiptap/extension-table';
import { Placeholder } from '@tiptap/extensions';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import {
    Bold,
    Code,
    Heading2,
    Heading3,
    ImagePlus,
    Italic,
    Link2,
    List,
    ListChecks,
    ListOrdered,
    Quote,
    Strikethrough,
    Table,
    Underline,
} from '@lucide/vue';
import { onBeforeUnmount, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        name?: string;
        placeholder?: string;
        /** Permite insertar imágenes (solo cuando la tarea ya existe). */
        allowImages?: boolean;
        /** Sube la imagen y devuelve su dirección (/files/{id}) o null si falla. */
        uploadImage?: (file: File) => Promise<string | null>;
    }>(),
    {
        name: undefined,
        placeholder: 'Escribe la descripción...',
        allowImages: false,
        uploadImage: undefined,
    },
);

const html = defineModel<string>({ default: '' });
const picker = ref<HTMLInputElement | null>(null);
const uploading = ref(false);

const editor = useEditor({
    content: html.value,
    extensions: [
        StarterKit.configure({
            heading: { levels: [2, 3] },
            link: { openOnClick: false, autolink: true, protocols: ['mailto'] },
        }),
        TaskList,
        TaskItem.configure({ nested: true }),
        TableKit.configure({ table: { resizable: false } }),
        Image.configure({ inline: false, allowBase64: false }),
        Placeholder.configure({ placeholder: props.placeholder }),
    ],
    editorProps: {
        attributes: { class: 'rich-text min-h-32 px-3 py-2 outline-none' },
        // Pegar/soltar imágenes dentro del texto (solo si se permite).
        handleDrop: (_view, event) => insertDropped(event.dataTransfer?.files),
        handlePaste: (_view, event) =>
            insertDropped(event.clipboardData?.files),
    },
    onUpdate: ({ editor: instance }) => {
        html.value = instance.isEmpty ? '' : instance.getHTML();
    },
});

// Si el valor cambia desde afuera (ej. al cancelar), el editor lo muestra.
watch(html, (value) => {
    if (
        editor.value &&
        value !== editor.value.getHTML() &&
        !(value === '' && editor.value.isEmpty)
    ) {
        editor.value.commands.setContent(value, { emitUpdate: false });
    }
});

onBeforeUnmount(() => editor.value?.destroy());

type Action = {
    label: string;
    icon: typeof Bold;
    run: () => void;
    active?: () => boolean;
};

const chain = () => editor.value!.chain().focus();

const actions: Action[] = [
    {
        label: 'Negrita',
        icon: Bold,
        run: () => chain().toggleBold().run(),
        active: () => !!editor.value?.isActive('bold'),
    },
    {
        label: 'Cursiva',
        icon: Italic,
        run: () => chain().toggleItalic().run(),
        active: () => !!editor.value?.isActive('italic'),
    },
    {
        label: 'Subrayado',
        icon: Underline,
        run: () => chain().toggleUnderline().run(),
        active: () => !!editor.value?.isActive('underline'),
    },
    {
        label: 'Tachado',
        icon: Strikethrough,
        run: () => chain().toggleStrike().run(),
        active: () => !!editor.value?.isActive('strike'),
    },
    {
        label: 'Título',
        icon: Heading2,
        run: () => chain().toggleHeading({ level: 2 }).run(),
        active: () => !!editor.value?.isActive('heading', { level: 2 }),
    },
    {
        label: 'Subtítulo',
        icon: Heading3,
        run: () => chain().toggleHeading({ level: 3 }).run(),
        active: () => !!editor.value?.isActive('heading', { level: 3 }),
    },
    {
        label: 'Lista',
        icon: List,
        run: () => chain().toggleBulletList().run(),
        active: () => !!editor.value?.isActive('bulletList'),
    },
    {
        label: 'Lista numerada',
        icon: ListOrdered,
        run: () => chain().toggleOrderedList().run(),
        active: () => !!editor.value?.isActive('orderedList'),
    },
    {
        label: 'Checklist',
        icon: ListChecks,
        run: () => chain().toggleTaskList().run(),
        active: () => !!editor.value?.isActive('taskList'),
    },
    {
        label: 'Cita',
        icon: Quote,
        run: () => chain().toggleBlockquote().run(),
        active: () => !!editor.value?.isActive('blockquote'),
    },
    {
        label: 'Código',
        icon: Code,
        run: () => chain().toggleCodeBlock().run(),
        active: () => !!editor.value?.isActive('codeBlock'),
    },
    {
        label: 'Enlace',
        icon: Link2,
        run: setLink,
        active: () => !!editor.value?.isActive('link'),
    },
    {
        label: 'Tabla',
        icon: Table,
        run: () =>
            chain()
                .insertTable({ rows: 3, cols: 3, withHeaderRow: true })
                .run(),
    },
];

/** Pide la dirección del enlace (vacío = quitar enlace). */
function setLink(): void {
    const previous =
        (editor.value?.getAttributes('link').href as string | undefined) ?? '';
    const url = window.prompt('Dirección del enlace (https://...)', previous);

    if (url === null) {
        return;
    }

    if (url.trim() === '') {
        chain().extendMarkRange('link').unsetLink().run();

        return;
    }

    chain().extendMarkRange('link').setLink({ href: url.trim() }).run();
}

/** Sube imágenes y las inserta en el texto. Devuelve true si las manejó. */
function insertDropped(files: FileList | null | undefined): boolean {
    const images = Array.from(files ?? []).filter((file) =>
        file.type.startsWith('image/'),
    );

    if (!props.allowImages || !props.uploadImage || images.length === 0) {
        return false;
    }

    void insertImages(images);

    return true;
}

async function insertImages(images: File[]): Promise<void> {
    uploading.value = true;

    try {
        for (const image of images) {
            const src = await props.uploadImage!(image);

            if (src) {
                chain().setImage({ src, alt: image.name }).run();
            }
        }
    } finally {
        uploading.value = false;
    }
}

function onPick(event: Event): void {
    const input = event.target as HTMLInputElement;
    insertDropped(input.files);
    input.value = '';
}
</script>

<template>
    <div
        class="rounded-md border border-input focus-within:border-ring dark:bg-input/30"
    >
        <div
            v-if="editor"
            class="flex flex-wrap gap-0.5 border-b p-1"
            role="toolbar"
            aria-label="Formato del texto"
        >
            <button
                v-for="action in actions"
                :key="action.label"
                type="button"
                class="rounded p-1.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                :class="{ 'bg-muted text-foreground': action.active?.() }"
                :title="action.label"
                :aria-label="action.label"
                @click="action.run"
            >
                <component :is="action.icon" class="size-4" />
            </button>
            <button
                v-if="allowImages && uploadImage"
                type="button"
                class="rounded p-1.5 text-muted-foreground hover:bg-muted hover:text-foreground disabled:opacity-50"
                title="Imagen"
                aria-label="Imagen"
                :disabled="uploading"
                @click="picker?.click()"
            >
                <ImagePlus class="size-4" />
            </button>
            <input
                ref="picker"
                type="file"
                accept="image/png,image/jpeg,image/webp,image/gif"
                class="hidden"
                multiple
                @change="onPick"
            />
        </div>
        <EditorContent :editor="editor" />
        <input v-if="name" type="hidden" :name="name" :value="html" />
    </div>
</template>
