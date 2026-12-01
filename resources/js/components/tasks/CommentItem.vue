<script setup lang="ts">
/**
 * Un comentario: autor, fecha, texto, menciones, "visto por" y acciones
 * (responder, editar en línea, eliminar).
 */
import { Form } from '@inertiajs/vue3';
import { Eye, Pencil, Reply, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import CommentController from '@/actions/App/Http/Controllers/CommentController';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
import FileList from '@/components/files/FileList.vue';
import MultiSelect from '@/components/common/MultiSelect.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import type { CommentRow, SelectOption } from '@/types';

const props = defineProps<{
    route: [number, number];
    comment: CommentRow;
    mentionOptions: SelectOption[];
    canReply: boolean;
}>();

defineEmits<{ reply: [comment: CommentRow] }>();

const editing = ref(false);
const mentions = ref<number[]>(props.comment.mentions.map((user) => user.id));
</script>

<template>
    <article class="flex flex-col gap-1">
        <header class="flex flex-wrap items-center gap-2 text-sm">
            <span class="font-medium">{{
                comment.author?.full_name ?? 'Usuario eliminado'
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
            <Textarea
                name="comment"
                :default-value="comment.comment"
                rows="3"
                required
            />
            <InputError :message="errors.comment" />
            <MultiSelect
                v-model="mentions"
                name="mentions"
                :options="mentionOptions"
                placeholder="Etiquetar personas"
            />
            <InputError :message="errors.mentions" />
            <div class="flex gap-2">
                <Button type="submit" size="sm" :disabled="processing"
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
            <p class="text-sm whitespace-pre-wrap">{{ comment.comment }}</p>
            <div v-if="comment.mentions.length" class="flex flex-wrap gap-1">
                <Badge
                    v-for="user in comment.mentions"
                    :key="user.id"
                    variant="secondary"
                    >@{{ user.full_name }}</Badge
                >
            </div>
        </template>

        <FileList :files="comment.files ?? []" />

        <footer
            class="flex flex-wrap items-center gap-1 text-xs text-muted-foreground"
        >
            <span
                v-if="comment.seen_by.length"
                class="mr-2 inline-flex items-center gap-1"
                :title="
                    comment.seen_by.map((user) => user.full_name).join(', ')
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
                @click="editing = true"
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
