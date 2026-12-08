<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppHeader from '@/components/AppHeader.vue';
import AppShell from '@/components/AppShell.vue';
import AppTour from '@/components/AppTour.vue';
import ForcePasswordChangeDialog from '@/components/ForcePasswordChangeDialog.vue';
import WelcomeDialog from '@/components/WelcomeDialog.vue';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <AppShell variant="header">
        <AppHeader :breadcrumbs="breadcrumbs" />
        <AppContent variant="header">
            <slot />
        </AppContent>
        <Toaster />
        <ForcePasswordChangeDialog />
        <WelcomeDialog />
        <AppTour />
    </AppShell>
</template>
