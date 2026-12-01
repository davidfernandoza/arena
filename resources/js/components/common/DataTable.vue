<script setup lang="ts" generic="T extends { id: number | string }">
/**
 * Tabla reutilizable para todos los CRUDs: columnas por props, celdas por slot,
 * buscador (query string "search") y paginación del paginador de Laravel.
 *
 * Slots:
 * - cell-<key>="{ row }": contenido personalizado de una columna.
 * - actions="{ row }": botones al final de cada fila.
 * - toolbar: botones junto al buscador (ej. "Nuevo").
 */
import { useDebounceFn } from '@vueuse/core';
import { Search } from '@lucide/vue';
import { ref } from 'vue';
import { Input } from '@/components/ui/input';
import {
    Pagination,
    PaginationContent,
    PaginationEllipsis,
    PaginationItem,
    PaginationNext,
    PaginationPrevious,
} from '@/components/ui/pagination';
import {
    Table,
    TableBody,
    TableCell,
    TableEmpty,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useUrlQuery } from '@/composables/useUrlQuery';
import type { Paginated } from '@/types';

export type Column = {
    key: string;
    label: string;
    class?: string;
};

const props = withDefaults(
    defineProps<{
        columns: Column[];
        rows: Paginated<T>;
        searchable?: boolean;
        emptyText?: string;
    }>(),
    {
        searchable: true,
        emptyText: 'No hay registros.',
    },
);

const { current, visit } = useUrlQuery();

const search = ref(current().search ?? '');

const onSearch = useDebounceFn(
    () => visit({ search: search.value, page: null }),
    300,
);

const cellValue = (row: T, key: string): unknown =>
    (row as Record<string, unknown>)[key];
</script>

<template>
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div v-if="searchable" class="relative w-full max-w-sm">
                <Search
                    class="absolute top-2.5 left-2.5 size-4 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    class="pl-8"
                    placeholder="Buscar..."
                    @input="onSearch"
                />
            </div>
            <div class="ml-auto flex gap-2">
                <slot name="toolbar" />
            </div>
        </div>

        <div class="rounded-xl border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead
                            v-for="column in columns"
                            :key="column.key"
                            :class="column.class"
                        >
                            {{ column.label }}
                        </TableHead>
                        <TableHead v-if="$slots.actions" class="w-px text-right"
                            >Acciones</TableHead
                        >
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="row in rows.data" :key="row.id">
                        <TableCell
                            v-for="column in columns"
                            :key="column.key"
                            :class="column.class"
                        >
                            <slot :name="`cell-${column.key}`" :row="row">
                                {{ cellValue(row, column.key) }}
                            </slot>
                        </TableCell>
                        <TableCell
                            v-if="$slots.actions"
                            class="text-right whitespace-nowrap"
                        >
                            <slot name="actions" :row="row" />
                        </TableCell>
                    </TableRow>
                    <TableEmpty
                        v-if="rows.data.length === 0"
                        :colspan="columns.length + 1"
                    >
                        {{ emptyText }}
                    </TableEmpty>
                </TableBody>
            </Table>
        </div>

        <div
            v-if="rows.meta.last_page > 1"
            class="flex flex-wrap items-center justify-between gap-2"
        >
            <p class="text-sm text-muted-foreground">
                Mostrando {{ rows.meta.from }}–{{ rows.meta.to }} de
                {{ rows.meta.total }}
            </p>
            <Pagination
                v-slot="{ page }"
                :total="rows.meta.total"
                :items-per-page="rows.meta.per_page"
                :page="rows.meta.current_page"
                :sibling-count="1"
                show-edges
                class="mx-0 w-auto"
                @update:page="(page: number) => visit({ page })"
            >
                <PaginationContent v-slot="{ items }">
                    <PaginationPrevious />
                    <template v-for="(item, index) in items" :key="index">
                        <PaginationItem
                            v-if="item.type === 'page'"
                            :value="item.value"
                            :is-active="item.value === page"
                        >
                            {{ item.value }}
                        </PaginationItem>
                        <PaginationEllipsis v-else :index="index" />
                    </template>
                    <PaginationNext />
                </PaginationContent>
            </Pagination>
        </div>
    </div>
</template>
