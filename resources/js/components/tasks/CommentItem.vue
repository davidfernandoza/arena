<script setup lang="ts">
/**
 * Un comentario: autor, fecha, texto con formato (HTML limpio del servidor), "visto por" y
 * acciones (responder, editar en línea con el mismo editor y menciones "@", eliminar).
 */
import { Form } from '@inertiajs/vue3';
import { Eye, Pencil, Reply, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import CommentController from '@/actions/App/Http/Controllers/CommentController';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
import UserAvatar from '@/components/common/UserAvatar.vue';
import FileList from '@/components/files/FileList.vue';
import InputError from '@/components/InputError.vue';
import RichTextView from '@/components/editor/RichTextView.vue';
import CommentEditor from '@/components/tasks/CommentEditor.vue';
import { Button } from '@/components/ui/button';
import { useMe } from '@/composables/useMe';
import type { CommentRow, SelectOption } from '@/types';

const { withMe } = useMe();

const props = defineProps<{
    route: [number, number];
    comment: CommentRow;
    mentionOptions: SelectOption[];
    canReply: boolean;
}>();

defineEmits<{ reply: [comment: CommentRow] }>();

const editing = ref(false);
const mentions = ref<number[]>(props.comment.mentions.map((user) => user.id));
const text = ref(props.comment.comment);

// Al abrir la edición, parte siempre del texto y menciones guardados.
function startEdit(): void {
    text.value = props.comment.comment;
    mentions.value = props.comment.mentions.map((user) => user.id);
    editing.value = true;
}
</script>

<template>
    <article class="flex flex-col gap-1">
        <header class="flex flex-wrap items-center gap-2 text-sm">
            <UserAvatar
                v-if="comment.author"
                :user="comment.author"
                size="size-6"
            />
            <span class="font-medium">{{
                comment.author
                    ? withMe(comment.author.full_name, comment.author.id)
                    : 'Usuario eliminado'
            }}</span>
            <time
                :datetime="comment.created_at"
                class="text-xs text-muted-foreground"
            >
                {{ comment.created_at_diff }}
            </time>
            <span v-if="comment.edited" class="text-xs text-muted-foreground"
                >(editado)</span
            >
        </header>

        <Form
            v-if="editing"
            v-bind="CommentController.update.form([...route, comment.id])"
            class="flex flex-col gap-2"
            v-slot="{ errors, processing }"
            @success="editing = false"
        >
            <CommentEditor
                v-model="text"
                v-model:mentions="mentions"
                :options="mentionOptions"
            />
            <InputError :message="errors.comment ?? errors.mentions" />
            <div class="flex gap-2">
                <Button
                    type="submit"
                    size="sm"
                    :disabled="processing || text === ''"
                    >Guardar</Button
                >
                <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    @click="editing = false"
                    >Cancelar</Button
                >
            </div>
        </Form>

        <template v-else>
            <!-- HTML limpiado en el servidor (RichText); las menciones van en negrita. -->
            <RichTextView
                :html="comment.comment"
                empty-text=""
                class="rounded-lg bg-background px-3 py-2 text-sm"
            />
        </template>

        <FileList :files="comment.files ?? []" />

        <footer
            class="flex flex-wrap items-center gap-1 text-xs text-muted-foreground"
        >
            <span
                v-if="comment.seen_by.length"
                class="mr-2 inline-flex items-center gap-1"
                :title="
                    comment.seen_by
                        .map((user) => withMe(user.full_name, user.id))
                        .join(', ')
                "
            >
                <Eye class="size-3.5" /> Visto por {{ comment.seen_by.length }}
            </span>
            <Button
                v-if="canReply"
                variant="ghost"
                size="sm"
                class="h-7"
                @click="$emit('reply', comment)"
            >
                <Reply /> Responder
            </Button>
            <Button
                v-if="comment.can_update && !editing"
                variant="ghost"
                size="sm"
                class="h-7"
                @click="startEdit"
            >
                <Pencil /> Editar
            </Button>
            <ConfirmDelete
                v-if="comment.can_delete"
                :action="CommentController.destroy([...route, comment.id])"
                title="¿Eliminar este comentario?"
            >
                <Button variant="ghost" size="sm" class="h-7"
                    ><Trash2 class="text-destructive" /> Eliminar</Button
                >
            </ConfirmDelete>
        </footer>
    </article>
</template>
