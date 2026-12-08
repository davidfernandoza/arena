<script setup lang="ts">
/**
 * Comentarios de una tarea en formato chat: los mensajes arriba (con scroll, siempre se
 * baja al último) y la caja para escribir fija abajo, con el botón "Enviar" ocupando todo
 * el ancho. Hilos de un nivel (comentario + respuestas) y menciones con "@" (bloque C).
 * - El texto lleva formato (TipTap, CommentEditor); el servidor lo limpia.
 * - Archivos: botón "Adjuntar archivos" o arrastrarlos a cualquier parte del chat.
 * - Ctrl/Cmd + Enter envía.
 */
import { Form } from '@inertiajs/vue3';
import { Paperclip, Send, X } from '@lucide/vue';
import { nextTick, onMounted, ref, useTemplateRef, watch } from 'vue';
import CommentController from '@/actions/App/Http/Controllers/CommentController';
import FileDropInput from '@/components/files/FileDropInput.vue';
import InputError from '@/components/InputError.vue';
import CommentEditor from '@/components/tasks/CommentEditor.vue';
import CommentItem from '@/components/tasks/CommentItem.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { usePermissions } from '@/composables/usePermissions';
import type { CommentRow, SelectOption } from '@/types';

const props = defineProps<{
    projectId: number;
    taskId: number;
    comments: CommentRow[];
    mentionOptions: SelectOption[];
}>();

const { can } = usePermissions();
const route: [number, number] = [props.projectId, props.taskId];
const replyTo = ref<CommentRow | null>(null);
const mentions = ref<number[]>([]);
const text = ref('');
const dragging = ref(false);
const attachments =
    useTemplateRef<InstanceType<typeof FileDropInput>>('attachments');
const editor = useTemplateRef<InstanceType<typeof CommentEditor>>('editor');
const form = useTemplateRef<{ submit: () => void }>('form');
const messages = useTemplateRef<HTMLElement>('messages');

/** Baja al último mensaje (como un chat). */
function scrollToEnd(): void {
    void nextTick(() => {
        messages.value?.scrollTo({ top: messages.value.scrollHeight });
    });
}

onMounted(scrollToEnd);
watch(() => props.comments.length, scrollToEnd);

function reply(comment: CommentRow): void {
    replyTo.value = comment;
    void nextTick(() => editor.value?.focus());
}

function sent(): void {
    replyTo.value = null;
    mentions.value = [];
    text.value = '';
    attachments.value?.clear();
}

function addFiles(files: File[]): void {
    if (can('files.create')) {
        attachments.value?.add(files);
    }
}

// Arrastrar archivos a cualquier parte del chat.
function onDrop(event: DragEvent): void {
    dragging.value = false;
    addFiles(Array.from(event.dataTransfer?.files ?? []));
}

function onDragOver(event: DragEvent): void {
    if (
        can('comments.create') &&
        can('files.create') &&
        event.dataTransfer?.types.includes('Files')
    ) {
        dragging.value = true;
    }
}
</script>

<template>
    <section
        class="relative flex h-full min-h-0 flex-col"
        @dragover.prevent="onDragOver"
        @dragleave.self="dragging = false"
        @drop.prevent="onDrop"
    >
        <!-- Aviso al arrastrar archivos encima del chat. -->
        <div
            v-if="dragging"
            class="pointer-events-none absolute inset-0 z-10 flex items-center justify-center rounded-lg border-2 border-dashed border-primary bg-background/80 text-sm font-medium text-primary"
        >
            <Paperclip class="mr-2 size-4" /> Suelta los archivos para
            adjuntarlos
        </div>

        <!-- Mensajes -->
        <div
            ref="messages"
            class="flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto py-2 pr-1"
        >
            <p
                v-if="comments.length === 0"
                class="m-auto text-sm text-muted-foreground"
            >
                Aún no hay comentarios. Escribe el primero.
            </p>

            <div
                v-for="comment in comments"
                :key="comment.id"
                class="flex flex-col gap-3"
            >
                <CommentItem
                    :route="route"
                    :comment="comment"
                    :mention-options="mentionOptions"
                    :can-reply="can('comments.create')"
                    @reply="reply"
                />
                <div
                    v-if="comment.replies?.length"
                    class="ml-4 flex flex-col gap-3 border-l pl-4"
                >
                    <CommentItem
                        v-for="reply in comment.replies"
                        :key="reply.id"
                        :route="route"
                        :comment="reply"
                        :mention-options="mentionOptions"
                        :can-reply="false"
                    />
                </div>
            </div>
        </div>

        <!-- Caja para escribir, fija abajo -->
        <Form
            v-if="can('comments.create')"
            ref="form"
            v-bind="CommentController.store.form(route)"
            class="flex shrink-0 flex-col gap-2 border-t pt-3"
            reset-on-success
            v-slot="{ errors, processing }"
            @success="sent"
        >
            <div
                v-if="replyTo"
                class="flex items-center gap-2 rounded-md bg-muted px-2 py-1 text-xs text-muted-foreground"
            >
                Respondiendo a {{ replyTo.author?.full_name }}
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    class="ml-auto size-6"
                    aria-label="Cancelar respuesta"
                    @click="replyTo = null"
                >
                    <X class="size-3.5" />
                </Button>
                <input
                    type="hidden"
                    name="id_comment_response"
                    :value="replyTo.id"
                />
            </div>
            <CommentEditor
                ref="editor"
                v-model="text"
                v-model:mentions="mentions"
                :options="mentionOptions"
                @submit="form?.submit()"
                @files="addFiles"
            />
            <InputError
                :message="
                    errors.comment ??
                    errors.id_comment_response ??
                    errors.mentions
                "
            />
            <FileDropInput
                v-if="can('files.create')"
                ref="attachments"
                compact
            />
            <InputError
                :message="
                    errors.files ??
                    Object.entries(errors).find(([key]) =>
                        key.startsWith('files.'),
                    )?.[1]
                "
            />
            <Button
                type="submit"
                class="w-full"
                :disabled="processing || text === ''"
                title="Enviar (Ctrl + Enter)"
            >
                <Spinner v-if="processing" />
                <Send v-else />
                Enviar
            </Button>
        </Form>
    </section>
</template>
