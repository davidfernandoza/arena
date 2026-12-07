<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 40 40"
        :class="className"
        v-bind="$attrs"
    >
        <path
            fill="currentColor"
            fill-rule="evenodd"
            clip-rule="evenodd"
            d="M4 40 L4 18 Q4 4 20 4 Q36 4 36 18 L36 40 Z M12 40 L12 22 Q12 12 20 12 Q28 12 28 22 L28 40 Z"
        />
    </svg>
</template>
