<script setup lang="ts">
/**
 * Comentarios de una tarea: hilos de un nivel (comentario + respuestas) y caja para
 * escribir, responder y etiquetar personas que pueden ver la tarea.
 */
import { Form } from '@inertiajs/vue3';
import { X } from '@lucide/vue';
import { ref, useTemplateRef } from 'vue';
import CommentController from '@/actions/App/Http/Controllers/CommentController';
import MultiSelect from '@/components/common/MultiSelect.vue';
import FileDropInput from '@/components/files/FileDropInput.vue';
import InputError from '@/components/InputError.vue';
import CommentItem from '@/components/tasks/CommentItem.vue';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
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
const attachments =
    useTemplateRef<InstanceType<typeof FileDropInput>>('attachments');

function sent(): void {
    replyTo.value = null;
    mentions.value = [];
    attachments.value?.clear();
}
</script>

<template>
    <section class="flex flex-col gap-4 border-t pt-4">
        <h3 class="font-semibold">Comentarios</h3>

        <p v-if="comments.length === 0" class="text-sm text-muted-foreground">
            Aún no hay comentarios.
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
                @reply="replyTo = $event"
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

        <Form
            v-if="can('comments.create')"
            :key="replyTo?.id ?? 'new'"
            v-bind="CommentController.store.form(route)"
            class="flex flex-col gap-2"
            reset-on-success
            v-slot="{ errors, processing }"
            @success="sent"
        >
            <div
                v-if="replyTo"
                class="flex items-center gap-2 text-xs text-muted-foreground"
            >
                Respondiendo a {{ replyTo.author?.full_name }}
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    class="size-6"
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
            <Textarea
                name="comment"
                rows="3"
                placeholder="Escribe un comentario..."
                required
            />
            <InputError
                :message="errors.comment ?? errors.id_comment_response"
            />
            <MultiSelect
                v-model="mentions"
                name="mentions"
                :options="mentionOptions"
                placeholder="Etiquetar personas"
            />
            <InputError :message="errors.mentions" />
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
                size="sm"
                class="self-end"
                :disabled="processing"
                >Comentar</Button
            >
        </Form>
    </section>
</template>
