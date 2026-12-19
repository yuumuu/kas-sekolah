<script setup lang="ts">
import type { AppIconName } from '@/components/iconRegistry';
import UiSkeleton from '@/components/ui/Feedback/UiSkeleton.vue';
import Checkbox from '@/components/ui/Forms/Checkbox.vue';
import { router } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, ArrowUpDown, ChevronLeft, ChevronRight, Search, X } from 'lucide-vue-next';
import { computed } from 'vue';
import UiEmptyState from './UiEmptyState.vue';

export interface DataTableColumn {
    key: string;
    label: string;
    sortable?: boolean;
    align?: 'left' | 'center' | 'right';
    width?: string;
}

export interface InertiaPaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface DataTablePagination {
    current_page: number;
    last_page: number;
    total: number;
    from?: number | null;
    to?: number | null;
    links?: InertiaPaginationLink[];
}

const props = withDefaults(
    defineProps<{
        columns: DataTableColumn[];
        rows: Array<Record<string, unknown>>;
        rowKey?: string;
        loading?: boolean;
        skeletonRows?: number;
        searchable?: boolean;
        search?: string;
        searchPlaceholder?: string;
        selectable?: boolean;
        selectedKeys?: Array<string | number>;
        sortBy?: string | null;
        sortDir?: 'asc' | 'desc';
        clientSide?: boolean;
        density?: 'compact' | 'comfortable';
        pagination?: DataTablePagination | null;
        emptyTitle?: string;
        emptyDescription?: string;
        emptySticker?: AppIconName;
        rowClass?: (row: Record<string, unknown>) => string;
    }>(),
    {
        rowKey: 'id',
        loading: false,
        skeletonRows: 5,
        searchable: true,
        search: '',
        searchPlaceholder: 'Cari data...',
        selectable: false,
        selectedKeys: () => [],
        sortBy: null,
        sortDir: 'asc',
        clientSide: false,
        density: 'compact',
        pagination: null,
        emptyTitle: 'Tidak ada data',
        emptyDescription: 'Ubah kata kunci pencarian atau tambahkan data baru.',
    },
);

const emit = defineEmits<{
    (e: 'update:search', value: string): void;
    (e: 'update:sortBy', key: string | null): void;
    (e: 'update:sortDir', dir: 'asc' | 'desc'): void;
    (e: 'sort', payload: { key: string; dir: 'asc' | 'desc' }): void;
    (e: 'update:selectedKeys', keys: Array<string | number>): void;
    (e: 'page-change', page: number): void;
}>();

function getKey(row: Record<string, unknown>, idx: number): string | number {
    const raw = row[props.rowKey];
    return typeof raw === 'string' || typeof raw === 'number' ? raw : idx;
}

const processedRows = computed(() => {
    let list = [...props.rows];
    if (props.clientSide) {
        const q = props.search.trim().toLowerCase();
        if (q) {
            list = list.filter((row) =>
                Object.values(row).some((val) => String(val ?? '').toLowerCase().includes(q)),
            );
        }

        if (props.sortBy) {
            const key = props.sortBy;
            const factor = props.sortDir === 'asc' ? 1 : -1;
            list.sort((a, b) => {
                const av = a[key];
                const bv = b[key];
                if (typeof av === 'number' && typeof bv === 'number') {
                    return (av - bv) * factor;
                }
                return String(av ?? '').localeCompare(String(bv ?? ''), 'id') * factor;
            });
        }
    }
    return list;
});

const visibleKeys = computed(() => processedRows.value.map((row, idx) => getKey(row, idx)));
const allSelected = computed(
    () => visibleKeys.value.length > 0 && visibleKeys.value.every((k) => props.selectedKeys.includes(k)),
);
const someSelected = computed(
    () => visibleKeys.value.some((k) => props.selectedKeys.includes(k)) && !allSelected.value,
);

function toggleAll(checked: boolean) {
    if (checked) {
        const merged = Array.from(new Set([...props.selectedKeys, ...visibleKeys.value]));
        emit('update:selectedKeys', merged);
    } else {
        emit('update:selectedKeys', props.selectedKeys.filter((k) => !visibleKeys.value.includes(k)));
    }
}

function toggleRow(key: string | number, checked: boolean) {
    if (checked) {
        emit('update:selectedKeys', Array.from(new Set([...props.selectedKeys, key])));
    } else {
        emit('update:selectedKeys', props.selectedKeys.filter((k) => k !== key));
    }
}

function handleSort(col: DataTableColumn) {
    if (!col.sortable) return;
    const nextDir: 'asc' | 'desc' = props.sortBy === col.key && props.sortDir === 'asc' ? 'desc' : 'asc';
    emit('update:sortBy', col.key);
    emit('update:sortDir', nextDir);
    emit('sort', { key: col.key, dir: nextDir });
}

function navigateLink(url: string | null) {
    if (!url) return;
    router.visit(url, { preserveState: true, preserveScroll: true });
}

function totalColSpan(): number {
    return props.columns.length + (props.selectable ? 1 : 0);
}
</script>

<template>
    <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-canvas)] overflow-hidden">
        <!-- Toolbar pencarian & aksi massal -->
        <div
            v-if="searchable || (selectable && selectedKeys.length > 0) || $slots.toolbar"
            class="flex flex-wrap items-center justify-between gap-2 px-3 py-2.5 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]"
        >
            <div class="flex flex-wrap items-center gap-2">
                <div v-if="searchable" class="relative flex items-center">
                    <Search class="w-3.5 h-3.5 text-[var(--text-muted)] absolute left-2.5 pointer-events-none" aria-hidden="true" />
                    <input
                        :value="search"
                        type="text"
                        :placeholder="searchPlaceholder"
                        class="h-8 w-56 sm:w-64 rounded-[var(--radius-sm)] border border-[var(--border-strong)] bg-[var(--bg-surface)] pl-8 pr-7 text-[12.5px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:outline-none focus:border-[var(--brand-accent)] focus:ring-2 focus:ring-[var(--brand-accent)]/20"
                        @input="emit('update:search', ($event.target as HTMLInputElement).value)"
                    />
                    <button
                        v-if="search"
                        type="button"
                        aria-label="Hapus pencarian"
                        class="absolute right-2 text-[var(--text-muted)] hover:text-[var(--text-primary)]"
                        @click="emit('update:search', '')"
                    >
                        <X class="w-3.5 h-3.5" aria-hidden="true" />
                    </button>
                </div>

                <div v-if="selectable && selectedKeys.length > 0" class="inline-flex items-center gap-2 text-[12px]">
                    <span class="font-semibold text-[var(--link-fg)] tabular-nums">{{ selectedKeys.length }} dipilih</span>
                    <slot name="bulk-actions" :selected-keys="selectedKeys" :clear="() => emit('update:selectedKeys', [])" />
                </div>
            </div>

            <div v-if="$slots.toolbar" class="flex items-center gap-2">
                <slot name="toolbar" />
            </div>
        </div>

        <!-- Tabel -->
        <div class="overflow-x-auto">
            <table class="attio-grid" :class="density === 'comfortable' ? 'density-comfortable' : ''">
                <thead>
                    <tr>
                        <th v-if="selectable" class="w-10 text-center">
                            <Checkbox
                                :model-value="allSelected"
                                :indeterminate="someSelected"
                                aria-label="Pilih semua baris"
                                @update:model-value="toggleAll"
                            />
                        </th>
                        <th
                            v-for="col in columns"
                            :key="col.key"
                            :style="col.width ? { width: col.width } : undefined"
                            :class="col.align === 'right' ? 'text-right' : col.align === 'center' ? 'text-center' : 'text-left'"
                        >
                            <button
                                v-if="col.sortable"
                                type="button"
                                class="inline-flex items-center gap-1 hover:text-[var(--text-primary)] transition font-medium"
                                :class="col.align === 'right' ? 'flex-row-reverse' : ''"
                                @click="handleSort(col)"
                            >
                                <span>{{ col.label }}</span>
                                <ArrowUp v-if="sortBy === col.key && sortDir === 'asc'" class="w-3 h-3 text-[var(--link-fg)]" aria-hidden="true" />
                                <ArrowDown v-else-if="sortBy === col.key && sortDir === 'desc'" class="w-3 h-3 text-[var(--link-fg)]" aria-hidden="true" />
                                <ArrowUpDown v-else class="w-3 h-3 opacity-45" aria-hidden="true" />
                            </button>
                            <span v-else>{{ col.label }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Loading skeleton -->
                    <template v-if="loading">
                        <tr v-for="n in skeletonRows" :key="`sk-${n}`">
                            <td v-for="c in totalColSpan()" :key="`sk-${n}-${c}`">
                                <UiSkeleton variant="text" :lines="1" />
                            </td>
                        </tr>
                    </template>

                    <!-- Empty state -->
                    <tr v-else-if="processedRows.length === 0">
                        <td :colspan="totalColSpan()">
                            <UiEmptyState :title="emptyTitle" :description="emptyDescription" :sticker="emptySticker">
                                <template v-if="$slots.empty" #action>
                                    <slot name="empty" />
                                </template>
                            </UiEmptyState>
                        </td>
                    </tr>

                    <!-- Baris data -->
                    <tr
                        v-for="(row, idx) in processedRows"
                        v-else
                        :key="getKey(row, idx)"
                        :class="[
                            selectedKeys.includes(getKey(row, idx)) ? 'bg-[var(--brand-accent-soft)]/50' : '',
                            rowClass ? rowClass(row) : '',
                        ]"
                    >
                        <td v-if="selectable" class="w-10 text-center">
                            <Checkbox
                                :model-value="selectedKeys.includes(getKey(row, idx))"
                                :aria-label="`Pilih baris ${idx + 1}`"
                                @update:model-value="(checked) => toggleRow(getKey(row, idx), checked)"
                            />
                        </td>
                        <td
                            v-for="col in columns"
                            :key="col.key"
                            :class="col.align === 'right' ? 'text-right' : col.align === 'center' ? 'text-center' : 'text-left'"
                        >
                            <slot :name="`cell-${col.key}`" :row="row" :value="row[col.key]">
                                {{ row[col.key] ?? '—' }}
                            </slot>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Footer / Pagination (mendukung Inertia links) -->
        <footer
            v-if="pagination || $slots.footer"
            class="min-h-[38px] flex flex-wrap items-center justify-between gap-2 px-3 py-1.5 border-t border-[var(--border-strong)] bg-[var(--bg-sidebar)] text-[12px]"
        >
            <div class="text-[var(--text-secondary)] tabular-nums">
                <slot name="footer">
                    <template v-if="pagination">
                        Menampilkan {{ pagination.from ?? 0 }}–{{ pagination.to ?? processedRows.length }} dari {{ pagination.total }} data
                    </template>
                </slot>
            </div>

            <div v-if="pagination" class="flex items-center gap-1">
                <template v-if="pagination.links && pagination.links.length > 0">
                    <button
                        v-for="(link, idx) in pagination.links"
                        :key="idx"
                        type="button"
                        :disabled="!link.url"
                        class="h-7 min-w-[28px] px-2 rounded-[var(--radius-xs)] border text-[11.5px] transition disabled:opacity-40 disabled:cursor-not-allowed"
                        :class="link.active
                            ? 'border-[var(--brand-accent)] bg-[var(--brand-accent-soft)] text-[var(--link-fg)] font-semibold'
                            : 'border-[var(--border-default)] bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)]'"
                        @click="navigateLink(link.url)"
                    >
                        <span v-html="link.label" />
                    </button>
                </template>
                <template v-else>
                    <button
                        type="button"
                        :disabled="pagination.current_page <= 1"
                        aria-label="Halaman sebelumnya"
                        class="h-7 w-7 rounded-[var(--radius-xs)] border border-[var(--border-default)] bg-[var(--bg-surface)] grid place-items-center disabled:opacity-40"
                        @click="emit('page-change', pagination.current_page - 1)"
                    >
                        <ChevronLeft class="w-3.5 h-3.5" aria-hidden="true" />
                    </button>
                    <span class="px-2 tabular-nums text-[var(--text-secondary)]">
                        {{ pagination.current_page }} / {{ pagination.last_page }}
                    </span>
                    <button
                        type="button"
                        :disabled="pagination.current_page >= pagination.last_page"
                        aria-label="Halaman berikutnya"
                        class="h-7 w-7 rounded-[var(--radius-xs)] border border-[var(--border-default)] bg-[var(--bg-surface)] grid place-items-center disabled:opacity-40"
                        @click="emit('page-change', pagination.current_page + 1)"
                    >
                        <ChevronRight class="w-3.5 h-3.5" aria-hidden="true" />
                    </button>
                </template>
            </div>
        </footer>
    </div>
</template>
