<script setup lang="ts">
/**
 * Un registro de auditoría: "Ana editó la tarea «Login»", cuándo y qué cambió (antes → después).
 */
import type { ActivityRow } from '@/types';

defineProps<{
    activity: ActivityRow;
    showSubject?: boolean;
}>();

const format = (value: unknown): string => {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    if (typeof value === 'boolean') {
        return value ? 'Sí' : 'No';
    }

    return typeof value === 'object' ? JSON.stringify(value) : String(value);
};
</script>

<template>
    <article class="flex flex-col gap-1 text-sm">
        <p>
            <span class="font-medium">{{ activity.who }}</span>
            {{ activity.action }}
            <span v-if="showSubject && activity.subject" class="font-medium"
                >«{{ activity.subject }}»</span
            >
            <time
                :datetime="activity.created_at ?? undefined"
                class="ml-1 text-xs text-muted-foreground"
            >
                {{ activity.created_at_diff }}
            </time>
        </p>
        <p v-if="activity.relation" class="text-xs text-muted-foreground">
            {{ activity.relation.name }}:
            <span v-if="activity.relation.attached"
                >+{{ activity.relation.attached }}</span
            >
            <span v-if="activity.relation.detached">
                −{{ activity.relation.detached }}</span
            >
        </p>
        <ul
            v-if="activity.event === 'updated' && activity.changes.length"
            class="text-xs text-muted-foreground"
        >
            <li v-for="change in activity.changes" :key="change.field">
                {{ change.field }}: <s>{{ format(change.old) }}</s> →
                {{ format(change.new) }}
            </li>
        </ul>
    </article>
</template>
