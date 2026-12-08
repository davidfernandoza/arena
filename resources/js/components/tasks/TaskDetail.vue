<script setup lang="ts">
/**
 * Detalle de la tarea en un modal grande (bloque 0.1), con enlace compartible ?task=ID.
 * Se ve como documento, no como formulario: cada dato se edita en el lugar y se guarda
 * solo (enviando solo ese campo). Izquierda: título, atributos, descripción y archivos
 * (se pueden soltar archivos en cualquier parte). Derecha: comentarios y actividad.
 */
import {
    Check,
    CornerDownRight,
    Crown,
    ListTree,
    Link2,
    Paperclip,
    Pencil,
    Trash2,
    Upload,
} from '@lucide/vue';
import { defineAsyncComponent, computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import ActivityItem from '@/components/activity/ActivityItem.vue';
import ConfirmDelete from '@/components/common/ConfirmDelete.vue';
import MultiSelect from '@/components/common/MultiSelect.vue';
import UserAvatar from '@/components/common/UserAvatar.vue';
import UserPicker from '@/components/common/UserPicker.vue';
import RichTextView from '@/components/editor/RichTextView.vue';
import FileList from '@/components/files/FileList.vue';
import DateRangePicker from '@/components/common/DateRangePicker.vue';
import PriorityBadge from '@/components/tasks/PriorityBadge.vue';
import StatusPicker from '@/components/tasks/StatusPicker.vue';
import PriorityPicker from '@/components/tasks/PriorityPicker.vue';
import TaskComments from '@/components/tasks/TaskComments.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import TaskController from '@/actions/App/Http/Controllers/TaskController';
import { usePermissions } from '@/composables/usePermissions';
import { useTaskInlineEdit } from '@/composables/useTaskInlineEdit';
import { useMe } from '@/composables/useMe';
import type {
    ActivityRow,
    AreaRow,
    CommentRow,
    SelectOption,
    StatusRow,
    TaskPriority,
    TaskFamily,
    TaskRow,
} from '@/types';

// El editor (TipTap) es pesado: se descarga solo cuando se necesita.
const RichTextEditor = defineAsyncComponent(
    () => import('@/components/editor/RichTextEditor.vue'),
);

const { withMe } = useMe();

const props = defineProps<{
    projectId: number;
    task: TaskRow;
    statuses: StatusRow[];
    areas: AreaRow[];
    priorities: { value: TaskPriority; label: string }[];
    memberOptions: SelectOption[];
    teamOptions: SelectOption[];
    taskOptions: SelectOption[];
    comments: CommentRow[];
    mentionOptions: SelectOption[];
    activity: ActivityRow[];
    /** Tarea principal y subtareas (enlaces). */
    taskFamily?: TaskFamily | null;
}>();

const emit = defineEmits<{ close: []; openTask: [id: number] }>();

const { can } = usePermissions();
const canEdit = computed(() => can('tasks.update'));
const { save, uploadFiles, uploadImage, errors } = useTaskInlineEdit(
    props.projectId,
    props.task.id,
);

// Copias locales para editar; se rehacen cuando llega la tarea guardada.
const name = ref('');
const groups = ref<number[]>([]);
const watchers = ref<number[]>([]);
const teams = ref<number[]>([]);
const dependencies = ref<number[]>([]);
const editingDescription = ref(false);
const description = ref('');
const dragging = ref(false);
const filePicker = ref<HTMLInputElement | null>(null);

function reset(): void {
    name.value = props.task.name;
    groups.value = [...props.task.groups];
    watchers.value = props.task.watchers.map((user) => user.id);
    teams.value = [...props.task.teams];
    dependencies.value = [...props.task.dependencies];
}

watch(() => props.task, reset, { immediate: true });

const status = computed(() =>
    props.statuses.find((item) => item.id === props.task.id_status),
);
const groupOptions = computed(() =>
    props.areas.flatMap((area) =>
        area.groups.map((group) => ({
            value: group.id,
            label: `${area.name} / ${group.name}`,
        })),
    ),
);
/** Sprints de la tarea: sus secciones que pertenecen a un área de sprints. */
const sprints = computed(() =>
    props.areas
        .filter((area) => area.type === 'sprint')
        .flatMap((area) => area.groups)
        .filter((group) => props.task.groups.includes(group.id)),
);
const priorityName = (value: TaskPriority): string =>
    props.priorities.find((item) => item.value === value)?.label ?? value;

const dependencyOptions = computed(() =>
    props.taskOptions.filter((option) => option.value !== props.task.id),
);

const sameIds = (a: number[], b: number[]): boolean =>
    a.length === b.length && a.every((id) => b.includes(id));

function saveName(): void {
    const value = name.value.trim();

    if (value === '' || value === props.task.name) {
        name.value = props.task.name;

        return;
    }

    void save({ name: value });
}

function saveList(
    field: 'groups' | 'watchers' | 'teams' | 'dependencies',
    value: number[],
    current: number[],
): void {
    if (!sameIds(value, current)) {
        void save({ [field]: value });
    }
}

function saveSelect(field: string, event: Event): void {
    const value = (event.target as HTMLSelectElement | HTMLInputElement).value;
    void save({ [field]: value === '' ? null : value });
}

function startDescription(): void {
    description.value = props.task.description ?? '';
    editingDescription.value = true;
}

async function saveDescription(): Promise<void> {
    if (await save({ description: description.value })) {
        editingDescription.value = false;
    }
}

async function addFiles(list: FileList | null | undefined): Promise<void> {
    const files = Array.from(list ?? []);

    if (files.length === 0 || !can('files.create')) {
        return;
    }

    const uploaded = await uploadFiles(files);

    if (uploaded.length) {
        toast.success(
            uploaded.length === 1
                ? 'Archivo subido.'
                : `${uploaded.length} archivos subidos.`,
        );
    }
}

function onDrop(event: DragEvent): void {
    dragging.value = false;
    void addFiles(event.dataTransfer?.files);
}

function onPickFiles(event: Event): void {
    const input = event.target as HTMLInputElement;
    void addFiles(input.files);
    input.value = '';
}

async function copyLink(): Promise<void> {
    await navigator.clipboard.writeText(window.location.href);
    toast.success('Enlace copiado.');
}

const fieldClass =
    'h-8 w-full rounded-md border border-transparent bg-transparent px-2 text-sm hover:bg-muted focus:border-input focus:bg-background disabled:hover:bg-transparent';
</script>

<template>
    <Dialog :open="true" @update:open="(open) => !open && emit('close')">
        <DialogContent
            class="flex h-[92svh] flex-col gap-0 p-0 sm:max-w-6xl"
            @dragover.prevent="dragging = can('files.create')"
            @dragleave.self="dragging = false"
            @drop.prevent="onDrop"
        >
            <header
                class="flex items-center gap-2 border-b px-4 py-2 pr-12 text-sm"
            >
                <span
                    class="size-2.5 rounded-full"
                    :style="{ backgroundColor: status?.color }"
                />
                <span class="text-muted-foreground">{{ status?.name }}</span>
                <div class="ml-auto flex items-center gap-1">
                    <Button variant="ghost" size="sm" @click="copyLink">
                        <Link2 /> Copiar enlace
                    </Button>
                    <ConfirmDelete
                        v-if="can('tasks.delete')"
                        :action="TaskController.destroy([projectId, task.id])"
                        title="¿Eliminar esta tarea?"
                        @deleted="emit('close')"
                    >
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label="Eliminar tarea"
                        >
                            <Trash2 class="text-destructive" />
                        </Button>
                    </ConfirmDelete>
                </div>
            </header>

            <div class="grid min-h-0 flex-1 lg:grid-cols-[1fr_24rem]">
                <!-- Izquierda: la tarea como documento -->
                <section class="relative min-h-0 overflow-y-auto p-6">
                    <div
                        v-if="dragging"
                        class="pointer-events-none absolute inset-2 z-10 flex items-center justify-center rounded-xl border-2 border-dashed border-primary bg-background/80 text-sm font-medium"
                    >
                        <Upload class="mr-2 size-4" /> Suelta los archivos para
                        adjuntarlos
                    </div>

                    <DialogTitle class="sr-only">{{ task.name }}</DialogTitle>
                    <DialogDescription class="sr-only"
                        >Detalle de la tarea</DialogDescription
                    >

                    <!-- Si es subtarea: a qué tarea principal pertenece (enlace). -->
                    <p
                        v-if="taskFamily?.parent"
                        class="mb-1 flex items-center gap-1 px-1 text-sm text-muted-foreground"
                    >
                        <CornerDownRight class="size-3.5" />
                        Subtarea de
                        <button
                            type="button"
                            class="font-medium text-primary hover:underline"
                            @click="emit('openTask', taskFamily.parent.id)"
                        >
                            {{ taskFamily.parent.name }}
                        </button>
                    </p>
                    <input
                        v-model="name"
                        :readonly="!canEdit"
                        aria-label="Título de la tarea"
                        class="w-full rounded-md border border-transparent bg-transparent px-1 text-2xl font-bold outline-none hover:bg-muted/50 focus:border-input"
                        @blur="saveName"
                        @keydown.enter.prevent="
                            ($event.target as HTMLInputElement).blur()
                        "
                    />
                    <p v-if="errors.name" class="mt-1 text-sm text-destructive">
                        {{ errors.name }}
                    </p>

                    <dl
                        class="mt-4 grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2"
                    >
                        <div class="grid grid-cols-[7rem_1fr] items-center">
                            <dt class="text-muted-foreground">Estado</dt>
                            <dd>
                                <StatusPicker
                                    :model-value="task.id_status"
                                    :statuses="statuses"
                                    :disabled="!canEdit"
                                    ghost
                                    @change="
                                        (value) => save({ id_status: value })
                                    "
                                />
                            </dd>
                        </div>
                        <div class="grid grid-cols-[7rem_1fr] items-center">
                            <dt class="text-muted-foreground">Prioridad</dt>
                            <dd>
                                <PriorityPicker
                                    v-if="canEdit"
                                    :model-value="task.priority"
                                    :priorities="priorities"
                                    ghost
                                    @change="
                                        (value) => save({ priority: value })
                                    "
                                />
                                <PriorityBadge
                                    v-else
                                    :priority="task.priority"
                                    :label="priorityName(task.priority)"
                                    class="px-2"
                                />
                            </dd>
                        </div>
                        <div class="grid grid-cols-[7rem_1fr] items-center">
                            <dt class="text-muted-foreground">Responsable</dt>
                            <dd class="flex items-center gap-1">
                                <UserPicker
                                    v-if="canEdit"
                                    :model-value="task.responsible?.id ?? null"
                                    :options="memberOptions"
                                    placeholder="Sin responsable"
                                    ghost
                                    @change="
                                        (value) =>
                                            save({ id_responsible: value })
                                    "
                                />
                                <template v-else-if="task.responsible">
                                    <UserAvatar
                                        :user="task.responsible"
                                        size="size-6"
                                    />
                                    {{
                                        withMe(
                                            task.responsible.full_name,
                                            task.responsible.id,
                                        )
                                    }}
                                </template>
                                <span v-else class="px-2">—</span>
                            </dd>
                        </div>
                        <div class="grid grid-cols-[7rem_1fr] items-center">
                            <dt class="text-muted-foreground">
                                Tiempo (horas)
                            </dt>
                            <dd>
                                <input
                                    type="number"
                                    min="0"
                                    :class="fieldClass"
                                    :readonly="!canEdit"
                                    :value="task.hours ?? ''"
                                    placeholder="—"
                                    aria-label="Tiempo para terminar (horas)"
                                    title="Tiempo para terminar la tarea, en horas"
                                    @change="saveSelect('hours', $event)"
                                />
                            </dd>
                        </div>
                        <!-- Inicio y cierre en el mismo calendario. -->
                        <div class="grid grid-cols-[7rem_1fr] items-center">
                            <dt class="text-muted-foreground">Fechas</dt>
                            <dd>
                                <DateRangePicker
                                    :start="task.start_date"
                                    :end="task.end_date"
                                    :disabled="!canEdit"
                                    ghost
                                    @change="save"
                                />
                            </dd>
                        </div>
                        <div
                            class="grid grid-cols-[7rem_1fr] items-start sm:col-span-2"
                        >
                            <dt class="pt-1.5 text-muted-foreground">
                                Vinculados
                            </dt>
                            <dd>
                                <MultiSelect
                                    v-if="canEdit"
                                    v-model="watchers"
                                    ghost
                                    :options="memberOptions"
                                    avatar-kind="user"
                                    placeholder="Nadie"
                                    empty-text="Solo personas de los teams del proyecto."
                                    @close="
                                        saveList(
                                            'watchers',
                                            watchers,
                                            task.watchers.map(
                                                (user) => user.id,
                                            ),
                                        )
                                    "
                                />
                                <span v-else class="px-2">{{
                                    task.watchers
                                        .map((user) =>
                                            withMe(user.full_name, user.id),
                                        )
                                        .join(', ') || '—'
                                }}</span>
                            </dd>
                        </div>
                        <div
                            class="grid grid-cols-[7rem_1fr] items-start sm:col-span-2"
                        >
                            <dt class="text-muted-foreground">Sprint</dt>
                            <dd class="px-2">
                                <span v-if="sprints.length">{{
                                    sprints
                                        .map((sprint) => sprint.name)
                                        .join(', ')
                                }}</span>
                                <span v-else class="text-muted-foreground"
                                    >Sin sprint</span
                                >
                            </dd>
                        </div>
                        <div
                            class="grid grid-cols-[7rem_1fr] items-start sm:col-span-2"
                        >
                            <dt class="pt-1.5 text-muted-foreground">
                                Sección
                            </dt>
                            <dd>
                                <MultiSelect
                                    v-model="groups"
                                    ghost
                                    :options="groupOptions"
                                    placeholder="Sin sección"
                                    @close="
                                        canEdit
                                            ? saveList(
                                                  'groups',
                                                  groups,
                                                  task.groups,
                                              )
                                            : reset()
                                    "
                                />
                            </dd>
                        </div>
                        <div
                            class="grid grid-cols-[7rem_1fr] items-start sm:col-span-2"
                        >
                            <dt class="pt-1.5 text-muted-foreground">Teams</dt>
                            <dd>
                                <MultiSelect
                                    v-model="teams"
                                    ghost
                                    :options="teamOptions"
                                    avatar-kind="team"
                                    placeholder="Sin teams"
                                    @close="
                                        canEdit
                                            ? saveList(
                                                  'teams',
                                                  teams,
                                                  task.teams,
                                              )
                                            : reset()
                                    "
                                />
                            </dd>
                        </div>
                        <div
                            class="grid grid-cols-[7rem_1fr] items-start sm:col-span-2"
                        >
                            <dt class="pt-1.5 text-muted-foreground">
                                Depende de
                            </dt>
                            <dd>
                                <MultiSelect
                                    v-model="dependencies"
                                    ghost
                                    :options="dependencyOptions"
                                    placeholder="Ninguna"
                                    @close="
                                        canEdit
                                            ? saveList(
                                                  'dependencies',
                                                  dependencies,
                                                  task.dependencies,
                                              )
                                            : reset()
                                    "
                                />
                            </dd>
                        </div>
                        <div
                            v-if="task.creator"
                            class="grid grid-cols-[7rem_1fr] items-center sm:col-span-2"
                        >
                            <dt class="text-muted-foreground">Creada por</dt>
                            <dd class="flex items-center gap-2 px-2">
                                <UserAvatar
                                    :user="task.creator"
                                    size="size-5"
                                />
                                {{
                                    withMe(
                                        task.creator.full_name,
                                        task.creator.id,
                                    )
                                }}
                                <Crown
                                    v-if="
                                        task.responsible?.id === task.creator.id
                                    "
                                    class="size-3 text-amber-500"
                                />
                            </dd>
                        </div>
                    </dl>

                    <section class="mt-6 flex flex-col gap-2">
                        <div class="flex items-center justify-between">
                            <h3 class="font-semibold">Descripción</h3>
                            <Button
                                v-if="canEdit && !editingDescription"
                                variant="ghost"
                                size="sm"
                                @click="startDescription"
                            >
                                <Pencil /> Editar
                            </Button>
                        </div>
                        <template v-if="editingDescription">
                            <RichTextEditor
                                v-model="description"
                                allow-images
                                :upload-image="
                                    can('files.create')
                                        ? uploadImage
                                        : undefined
                                "
                            />
                            <p
                                v-if="errors.description"
                                class="text-sm text-destructive"
                            >
                                {{ errors.description }}
                            </p>
                            <div class="flex justify-end gap-2">
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    @click="editingDescription = false"
                                    >Cancelar</Button
                                >
                                <Button size="sm" @click="saveDescription"
                                    ><Check /> Guardar</Button
                                >
                            </div>
                        </template>
                        <div
                            v-else
                            class="rounded-md px-1"
                            :class="{
                                'cursor-text hover:bg-muted/40': canEdit,
                            }"
                            @click="canEdit && startDescription()"
                        >
                            <RichTextView :html="task.description ?? null" />
                        </div>
                    </section>

                    <section class="mt-6 flex flex-col gap-2">
                        <div class="flex items-center justify-between">
                            <h3 class="font-semibold">Archivos</h3>
                            <Button
                                v-if="can('files.create')"
                                variant="ghost"
                                size="sm"
                                @click="filePicker?.click()"
                            >
                                <Paperclip /> Adjuntar
                            </Button>
                            <input
                                ref="filePicker"
                                type="file"
                                multiple
                                class="hidden"
                                @change="onPickFiles"
                            />
                        </div>
                        <FileList :files="task.files ?? []" />
                        <p
                            v-if="can('files.create')"
                            class="rounded-lg border border-dashed p-4 text-center text-sm text-muted-foreground"
                        >
                            Arrastra archivos a cualquier parte de esta ventana
                            para adjuntarlos.
                        </p>
                    </section>

                    <section
                        v-if="task.responses?.length"
                        class="mt-6 flex flex-col gap-3"
                    >
                        <h3 class="font-semibold">Respuestas del formulario</h3>
                        <dl class="flex flex-col gap-3 text-sm">
                            <div
                                v-for="response in task.responses"
                                :key="response.id"
                                class="flex flex-col gap-1"
                            >
                                <dt class="text-muted-foreground">
                                    {{ response.field }}
                                </dt>
                                <dd class="whitespace-pre-wrap">
                                    {{ response.value }}
                                </dd>
                                <FileList :files="response.files" />
                            </div>
                        </dl>
                    </section>
                </section>

                <!-- Derecha: comentarios, subtareas y actividad -->
                <aside
                    class="flex min-h-0 flex-col border-t bg-muted/30 lg:border-t-0 lg:border-l"
                >
                    <Tabs
                        default-value="comments"
                        class="flex min-h-0 flex-1 flex-col gap-0"
                    >
                        <TabsList class="m-3 grid grid-cols-3">
                            <TabsTrigger value="comments"
                                >Comentarios ({{
                                    comments.length
                                }})</TabsTrigger
                            >
                            <TabsTrigger value="subtasks"
                                >Subtareas ({{
                                    taskFamily?.subtasks.length ?? 0
                                }})</TabsTrigger
                            >
                            <TabsTrigger value="activity"
                                >Actividad</TabsTrigger
                            >
                        </TabsList>
                        <TabsContent
                            value="comments"
                            class="flex min-h-0 flex-1 flex-col px-3 pb-3"
                        >
                            <TaskComments
                                :key="`comments-${task.id}`"
                                :project-id="projectId"
                                :task-id="task.id"
                                :comments="comments"
                                :mention-options="mentionOptions"
                            />
                        </TabsContent>
                        <!-- Solo las subtareas directas de esta tarea (las de cada subtarea se ven al abrirla). -->
                        <TabsContent
                            value="subtasks"
                            class="flex min-h-0 flex-1 flex-col gap-2 overflow-y-auto px-3 pb-3"
                        >
                            <template v-if="taskFamily?.subtasks.length">
                                <h3
                                    class="flex items-center gap-2 font-semibold"
                                >
                                    <ListTree class="size-4" />
                                    Subtareas
                                    <span
                                        class="text-sm font-normal text-muted-foreground"
                                        >{{
                                            taskFamily.subtasks.filter(
                                                (item) => item.is_closed,
                                            ).length
                                        }}/{{
                                            taskFamily.subtasks.length
                                        }}
                                        cerradas</span
                                    >
                                </h3>
                                <ul class="divide-y rounded-lg border text-sm">
                                    <li
                                        v-for="subtask in taskFamily.subtasks"
                                        :key="subtask.id"
                                    >
                                        <button
                                            type="button"
                                            class="flex w-full items-center gap-2 px-3 py-2 text-left hover:bg-muted/50"
                                            @click="
                                                emit('openTask', subtask.id)
                                            "
                                        >
                                            <span
                                                class="size-2 shrink-0 rounded-full"
                                                :style="{
                                                    backgroundColor:
                                                        subtask.status?.color,
                                                }"
                                                :title="subtask.status?.name"
                                            />
                                            <span
                                                class="min-w-0 flex-1 truncate"
                                                :class="{
                                                    'text-muted-foreground line-through':
                                                        subtask.is_closed,
                                                }"
                                                :title="subtask.name"
                                                >{{ subtask.name }}</span
                                            >
                                            <span
                                                v-if="subtask.subtasks_count"
                                                class="flex items-center gap-0.5 text-xs text-muted-foreground"
                                                :title="`${subtask.subtasks_count} subtarea(s)`"
                                            >
                                                <ListTree class="size-3" />
                                                {{ subtask.subtasks_count }}
                                            </span>
                                            <span
                                                class="text-xs text-muted-foreground"
                                                >{{
                                                    subtask.status?.name
                                                }}</span
                                            >
                                        </button>
                                    </li>
                                </ul>
                            </template>
                            <p
                                v-else
                                class="py-8 text-center text-sm text-muted-foreground"
                            >
                                Esta tarea no tiene subtareas.
                            </p>
                        </TabsContent>
                        <TabsContent
                            value="activity"
                            class="flex min-h-0 flex-1 flex-col gap-3 overflow-y-auto px-3 pb-3"
                        >
                            <ActivityItem
                                v-for="item in activity"
                                :key="item.id"
                                :activity="item"
                            />
                            <p
                                v-if="!activity.length"
                                class="py-8 text-center text-sm text-muted-foreground"
                            >
                                Sin actividad todavía.
                            </p>
                        </TabsContent>
                    </Tabs>
                </aside>
            </div>
        </DialogContent>
    </Dialog>
</template>
