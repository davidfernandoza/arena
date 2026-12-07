<script setup lang="ts">
/**
 * Muestra los líderes de los teams elegidos para un proyecto (bloque T).
 * Un proyecto no tiene líder propio: sus líderes son los de sus teams.
 */
import { Crown } from '@lucide/vue';
import { computed } from 'vue';
import EntityName from '@/components/common/EntityName.vue';
import type { SelectOption } from '@/types';

const props = defineProps<{
    /** Ids de los teams elegidos. */
    selected: number[];
    /** Opciones de teams (con leader). */
    options: SelectOption[];
}>();

const chosen = computed(() =>
    props.options.filter((option) => props.selected.includes(option.value)),
);
</script>

<template>
    <ul v-if="chosen.length" class="flex flex-col gap-1 text-xs">
        <li
            v-for="team in chosen"
            :key="team.value"
            class="flex items-center gap-1 text-muted-foreground"
        >
            <Crown class="size-3" />
            <EntityName
                kind="team"
                :name="team.label"
                :avatar="team.avatar"
                size="size-4"
                class="font-medium text-foreground"
            />:
            {{ team.leader ?? 'sin líder' }}
        </li>
    </ul>
</template>
