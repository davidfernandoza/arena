<script setup lang="ts">
/**
 * Select simple (nativo) con el estilo de los inputs. Envía su valor dentro del
 * componente <Form> de Inertia por su atributo name.
 */
import type { SelectOption } from '@/types';

withDefaults(
    defineProps<{
        // Acepta opciones con value numérico (ids) o texto (enums como tipo de documento).
        options: (Pick<SelectOption, 'label'> & { value: number | string })[];
        name?: string;
        id?: string;
        placeholder?: string;
    }>(),
    { name: undefined, id: undefined, placeholder: 'Seleccionar...' },
);

const model = defineModel<number | string | null>({ default: null });
</script>

<template>
    <select
        :id="id"
        v-model="model"
        :name="name"
        class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
    >
        <option :value="null" disabled>{{ placeholder }}</option>
        <option
            v-for="option in options"
            :key="option.value"
            :value="option.value"
        >
            {{ option.label }}
        </option>
    </select>
</template>
