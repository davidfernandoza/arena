<script setup lang="ts">
/**
 * Selector múltiple con buscador (ej. miembros de un team).
 * Funciona con el componente <Form> de Inertia: genera inputs ocultos "name[]".
 * Se cierra con "Listo", clic afuera o Esc. Emite "close" al cerrarse (para guardar
 * en el lugar, bloque 0.1).
 * Con avatarKind (project/team/user) cada opción se ve con su miniatura (EntityName).
 * Si la opción trae members (teams), muestra cuántos miembros tiene (MemberCount).
 */
import { Check, ChevronsUpDown, X } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import EntityName from '@/components/common/EntityName.vue';
import MemberCount from '@/components/teams/MemberCount.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Command,
    CommandEmpty,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
} from '@/components/ui/command';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import type { SelectOption } from '@/types';

const props = withDefaults(
    defineProps<{
        options: SelectOption[];
        name?: string;
        placeholder?: string;
        emptyText?: string;
        /** Se ve como texto (nombres elegidos) en vez de botón con etiquetas (detalle de tarea). */
        ghost?: boolean;
        /** Si las opciones son proyectos, teams o personas: muestra su avatar junto al nombre. */
        avatarKind?: 'project' | 'team' | 'user';
    }>(),
    {
        name: undefined,
        placeholder: 'Seleccionar...',
        emptyText: 'Sin resultados.',
        ghost: false,
        avatarKind: undefined,
    },
);

const selected = defineModel<number[]>({ default: () => [] });
const emit = defineEmits<{ close: [] }>();
const open = ref(false);

watch(open, (isOpen) => {
    if (!isOpen) {
        emit('close');
    }
});

const selectedOptions = computed(() =>
    props.options.filter((option) => selected.value.includes(option.value)),
);

function toggle(value: number): void {
    selected.value = selected.value.includes(value)
        ? selected.value.filter((id) => id !== value)
        : [...selected.value, value];
}
</script>

<template>
    <div class="grid gap-2">
        <input
            v-for="id in selected"
            :key="id"
            type="hidden"
            :name="name ? `${name}[]` : undefined"
            :value="id"
        />

        <Popover v-model:open="open">
            <PopoverTrigger as-child>
                <Button
                    type="button"
                    :variant="ghost ? 'ghost' : 'outline'"
                    role="combobox"
                    class="w-full justify-between font-normal"
                    :class="{ 'h-auto min-h-8 px-2 py-1 text-left': ghost }"
                >
                    <span
                        v-if="ghost && avatarKind && selectedOptions.length"
                        class="flex flex-wrap gap-x-3 gap-y-1"
                    >
                        <EntityName
                            v-for="option in selectedOptions"
                            :key="option.value"
                            :kind="avatarKind"
                            :name="option.label"
                            :avatar="option.avatar"
                        />
                    </span>
                    <span
                        v-else-if="ghost"
                        class="whitespace-normal"
                        :class="{ 'text-muted-foreground': !selected.length }"
                    >
                        {{
                            selectedOptions.length
                                ? selectedOptions
                                      .map((option) => option.label)
                                      .join(', ')
                                : placeholder
                        }}
                    </span>
                    <span v-else class="truncate text-muted-foreground">
                        {{
                            selected.length
                                ? `${selected.length} seleccionado(s)`
                                : placeholder
                        }}
                    </span>
                    <ChevronsUpDown v-if="!ghost" class="size-4 opacity-50" />
                </Button>
            </PopoverTrigger>
            <PopoverContent
                class="w-(--reka-popover-trigger-width) p-0"
                align="start"
            >
                <Command>
                    <CommandInput placeholder="Buscar..." />
                    <CommandList>
                        <CommandEmpty>{{ emptyText }}</CommandEmpty>
                        <CommandGroup>
                            <CommandItem
                                v-for="option in options"
                                :key="option.value"
                                :value="option.label"
                                @select.prevent="toggle(option.value)"
                            >
                                <Check
                                    class="size-4"
                                    :class="
                                        selected.includes(option.value)
                                            ? 'opacity-100'
                                            : 'opacity-0'
                                    "
                                />
                                <EntityName
                                    v-if="avatarKind"
                                    :kind="avatarKind"
                                    :name="option.label"
                                    :avatar="option.avatar"
                                />
                                <template v-else>{{ option.label }}</template>
                                <!-- Teams: cuántos miembros tiene (title con sus primeros nombres). -->
                                <MemberCount
                                    v-if="option.members"
                                    :names="option.members"
                                    class="ml-auto text-xs"
                                />
                            </CommandItem>
                        </CommandGroup>
                    </CommandList>
                </Command>
                <div class="flex justify-end border-t p-1">
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        @click="open = false"
                    >
                        Listo
                    </Button>
                </div>
            </PopoverContent>
        </Popover>

        <div
            v-if="selectedOptions.length && !ghost"
            class="flex flex-wrap gap-1"
        >
            <Badge
                v-for="option in selectedOptions"
                :key="option.value"
                variant="secondary"
            >
                <EntityName
                    v-if="avatarKind"
                    :kind="avatarKind"
                    :name="option.label"
                    :avatar="option.avatar"
                    size="size-4"
                />
                <template v-else>{{ option.label }}</template>
                <MemberCount
                    v-if="option.members"
                    :names="option.members"
                    compact
                    class="ml-1"
                />
                <button
                    type="button"
                    class="ml-1 rounded-full hover:text-destructive"
                    :aria-label="`Quitar ${option.label}`"
                    @click="toggle(option.value)"
                >
                    <X class="size-3" />
                </button>
            </Badge>
        </div>
    </div>
</template>
