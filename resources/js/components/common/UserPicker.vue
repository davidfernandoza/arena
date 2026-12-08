<script setup lang="ts">
/**
 * Elegir UNA persona (ej. responsable de una tarea) con buscador y avatares.
 * Con name envía un input oculto (formularios). "Sin asignar" deja el valor en null.
 * compact: el botón muestra solo el avatar (lista de tareas).
 */
import { Check, ChevronsUpDown, UserRound } from '@lucide/vue';
import { computed, ref } from 'vue';
import UserAvatar from '@/components/common/UserAvatar.vue';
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
        id?: string;
        placeholder?: string;
        /** Botón sin borde (detalle de la tarea). */
        ghost?: boolean;
    }>(),
    {
        name: undefined,
        id: undefined,
        placeholder: 'Sin asignar',
        ghost: false,
    },
);

const value = defineModel<number | null>({ default: null });
const emit = defineEmits<{ change: [value: number | null] }>();
const open = ref(false);

const current = computed(
    () => props.options.find((option) => option.value === value.value) ?? null,
);

function choose(id: number | null): void {
    open.value = false;

    if (id !== value.value) {
        value.value = id;
        emit('change', id);
    }
}
</script>

<template>
    <input v-if="name" type="hidden" :name="name" :value="value ?? ''" />
    <Popover v-model:open="open">
        <PopoverTrigger as-child>
            <Button
                :id="id"
                type="button"
                :variant="ghost ? 'ghost' : 'outline'"
                role="combobox"
                class="justify-between font-normal"
                :class="ghost ? 'h-8 px-2' : 'w-full'"
            >
                <span class="flex min-w-0 items-center gap-2">
                    <UserAvatar
                        v-if="current"
                        :user="{
                            full_name: current.label,
                            avatar: current.avatar,
                        }"
                        size="size-5"
                    />
                    <span
                        class="truncate"
                        :class="{ 'text-muted-foreground': !current }"
                        >{{ current?.label ?? placeholder }}</span
                    >
                </span>
                <ChevronsUpDown v-if="!ghost" class="size-4 opacity-50" />
            </Button>
        </PopoverTrigger>
        <PopoverContent class="w-64 p-0" align="start">
            <Command>
                <CommandInput placeholder="Buscar persona..." />
                <CommandList>
                    <CommandEmpty>Sin resultados.</CommandEmpty>
                    <CommandGroup>
                        <CommandItem value="__none" @select="choose(null)">
                            <UserRound class="size-5 text-muted-foreground" />
                            {{ placeholder }}
                            <Check
                                v-if="value === null"
                                class="ml-auto size-4"
                            />
                        </CommandItem>
                        <CommandItem
                            v-for="option in options"
                            :key="option.value"
                            :value="option.label"
                            @select="choose(option.value)"
                        >
                            <UserAvatar
                                :user="{
                                    full_name: option.label,
                                    avatar: option.avatar,
                                }"
                                size="size-5"
                            />
                            <span class="truncate">{{ option.label }}</span>
                            <Check
                                v-if="option.value === value"
                                class="ml-auto size-4"
                            />
                        </CommandItem>
                    </CommandGroup>
                </CommandList>
            </Command>
        </PopoverContent>
    </Popover>
</template>
