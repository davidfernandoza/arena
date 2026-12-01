<script setup lang="ts">
/**
 * Selector múltiple con buscador (ej. miembros de un team).
 * Funciona con el componente <Form> de Inertia: genera inputs ocultos "name[]".
 */
import { Check, ChevronsUpDown, X } from '@lucide/vue';
import { computed, ref } from 'vue';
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
    }>(),
    {
        name: undefined,
        placeholder: 'Seleccionar...',
        emptyText: 'Sin resultados.',
    },
);

const selected = defineModel<number[]>({ default: () => [] });
const open = ref(false);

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
                    variant="outline"
                    role="combobox"
                    class="w-full justify-between font-normal"
                >
                    <span class="truncate text-muted-foreground">
                        {{
                            selected.length
                                ? `${selected.length} seleccionado(s)`
                                : placeholder
                        }}
                    </span>
                    <ChevronsUpDown class="size-4 opacity-50" />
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
                                {{ option.label }}
                            </CommandItem>
                        </CommandGroup>
                    </CommandList>
                </Command>
            </PopoverContent>
        </Popover>

        <div v-if="selectedOptions.length" class="flex flex-wrap gap-1">
            <Badge
                v-for="option in selectedOptions"
                :key="option.value"
                variant="secondary"
            >
                {{ option.label }}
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
