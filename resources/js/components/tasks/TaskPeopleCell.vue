<script setup lang="ts">
/**
 * Columna "Personas" de la lista de tareas: solo avatares, primero el responsable (con
 * anillo de color) y después los vinculados. Cada avatar tiene title con el nombre
 * completo. Con permiso de editar, clic abre una ventanita para cambiar responsable y
 * vinculados (buscador con avatares) y guarda en la misma línea.
 */
import { UserPlus } from '@lucide/vue';
import { ref } from 'vue';
import MultiSelect from '@/components/common/MultiSelect.vue';
import UserAvatar from '@/components/common/UserAvatar.vue';
import UserPicker from '@/components/common/UserPicker.vue';
import { Label } from '@/components/ui/label';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { useMe } from '@/composables/useMe';
import type { SelectOption, UserRef } from '@/types';

const props = defineProps<{
    responsible: UserRef | null;
    watchers: UserRef[];
    memberOptions: SelectOption[];
    canEdit: boolean;
}>();

const emit = defineEmits<{
    save: [fields: Record<string, unknown>];
}>();

const { withMe } = useMe();
const watcherIds = ref<number[]>([]);

function onOpen(open: boolean): void {
    if (open) {
        watcherIds.value = props.watchers.map((user) => user.id);
    }
}

function saveWatchers(): void {
    const current = props.watchers.map((user) => user.id);
    const same =
        current.length === watcherIds.value.length &&
        current.every((id) => watcherIds.value.includes(id));

    if (!same) {
        emit('save', { watchers: watcherIds.value });
    }
}
</script>

<template>
    <Popover @update:open="onOpen">
        <PopoverTrigger as-child :disabled="!canEdit">
            <button
                type="button"
                class="flex min-h-7 items-center rounded-md px-1 hover:bg-muted disabled:cursor-default disabled:hover:bg-transparent"
                :disabled="!canEdit"
                aria-label="Personas de la tarea"
            >
                <span class="flex -space-x-1.5">
                    <span
                        v-if="responsible"
                        :title="`Responsable: ${withMe(responsible.full_name, responsible.id)}`"
                    >
                        <UserAvatar
                            :user="responsible"
                            size="size-6 ring-2 ring-primary"
                        />
                    </span>
                    <span
                        v-for="user in watchers"
                        :key="user.id"
                        :title="withMe(user.full_name, user.id)"
                    >
                        <UserAvatar
                            :user="user"
                            size="size-6 ring-2 ring-background"
                        />
                    </span>
                </span>
                <UserPlus
                    v-if="!responsible && !watchers.length"
                    class="size-4 text-muted-foreground"
                />
            </button>
        </PopoverTrigger>
        <PopoverContent class="grid w-72 gap-3" align="start">
            <div class="grid gap-1.5">
                <Label>Responsable</Label>
                <UserPicker
                    :model-value="responsible?.id ?? null"
                    :options="memberOptions"
                    placeholder="Sin responsable"
                    @change="(id) => emit('save', { id_responsible: id })"
                />
            </div>
            <div class="grid gap-1.5">
                <Label>Vinculados</Label>
                <MultiSelect
                    v-model="watcherIds"
                    :options="memberOptions"
                    avatar-kind="user"
                    placeholder="Elegir personas"
                    empty-text="Solo personas de los teams del proyecto."
                    @close="saveWatchers"
                />
            </div>
        </PopoverContent>
    </Popover>
</template>
