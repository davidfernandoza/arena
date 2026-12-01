<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { useDebounceFn } from '@vueuse/core';
import { Search } from '@lucide/vue';
import { ref } from 'vue';
import ActivityController from '@/actions/App/Http/Controllers/ActivityController';
import ActivityItem from '@/components/activity/ActivityItem.vue';
import DataTable from '@/components/common/DataTable.vue';
import Heading from '@/components/Heading.vue';
import { Input } from '@/components/ui/input';
import { useUrlQuery } from '@/composables/useUrlQuery';
import type { ActivityRow, Paginated, SelectOption } from '@/types';

const props = defineProps<{
    activities: Paginated<ActivityRow>;
    filters: { module?: string; causer?: string; search?: string };
    moduleOptions: { value: string; label: string }[];
    userOptions: SelectOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Actividad', href: ActivityController.index() }],
    },
});

const { visit } = useUrlQuery();
const search = ref(props.filters.search ?? '');
const onSearch = useDebounceFn(
    () => visit({ search: search.value, page: null }),
    300,
);

const columns = [{ key: 'detail', label: 'Cambio' }];
const selectClass =
    'h-9 rounded-md border border-input bg-transparent px-2 text-sm dark:bg-input/30';
</script>

<template>
    <Head title="Actividad" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            title="Actividad"
            description="Quién creó, editó, eliminó o restauró qué en tu empresa."
        />

        <div class="flex flex-wrap items-center gap-2">
            <div class="relative w-full max-w-xs">
                <Search
                    class="absolute top-2.5 left-2.5 size-4 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    class="pl-8"
                    placeholder="Buscar por nombre..."
                    @input="onSearch"
                />
            </div>
            <select
                :class="selectClass"
                :value="filters.module ?? ''"
                aria-label="Módulo"
                @change="
                    visit({
                        module: ($event.target as HTMLSelectElement).value,
                        page: null,
                    })
                "
            >
                <option value="">Todos los módulos</option>
                <option
                    v-for="module in moduleOptions"
                    :key="module.value"
                    :value="module.value"
                >
                    {{ module.label }}
                </option>
            </select>
            <select
                :class="selectClass"
                :value="filters.causer ?? ''"
                aria-label="Persona"
                @change="
                    visit({
                        causer: ($event.target as HTMLSelectElement).value,
                        page: null,
                    })
                "
            >
                <option value="">Cualquier persona</option>
                <option
                    v-for="user in userOptions"
                    :key="user.value"
                    :value="user.value"
                >
                    {{ user.label }}
                </option>
            </select>
        </div>

        <DataTable
            :columns="columns"
            :rows="activities"
            :searchable="false"
            empty-text="No hay actividad con estos filtros."
        >
            <template #cell-detail="{ row }">
                <ActivityItem :activity="row" show-subject />
            </template>
        </DataTable>
    </div>
</template>
