<script setup lang="ts">
import {
    AreaTrendChart,
    AuditDiffViewer,
    Button,
    DateRangePicker,
    DonutChart,
    ExpandableDataTable,
    Tooltip,
    UiPagination,
    UiSelect,
    type DateRangeValue,
    type ExpandableColumn,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import {
    AUDIT_FIELD_LABELS,
    auditActionDotClass,
    formatAuditAction,
    formatAuditEntity,
    formatAuditValue,
} from '@/utils/auditFormatters';
import { Head, router } from '@inertiajs/vue3';
import { BarChart3, Eye, EyeOff, RotateCcw } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface AuditRow {
    id: number;
    actor_name: string;
    actor_role: string | null;
    entity_type: string;
    entity_label: string;
    entity_id: number;
    action: string;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    ip: string | null;
    created_at: string | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    logs: {
        data: AuditRow[];
        links: PaginationLink[];
        current_page: number;
        last_page: number;
        total: number;
        from: number | null;
        to: number | null;
    };
    users: Array<{ id: number; name: string }>;
    entityTypes: Array<{ value: string; label: string }>;
    actions: string[];
    analytics?: {
        daily_activity: Array<{ date: string; label: string; count: number }>;
        action_breakdown: Array<{ label: string; value: number; color: string }>;
    };
    filters: {
        user_id: number | null;
        entity_type: string;
        action: string;
        date_from: string;
        date_to: string;
    };
}>();

const userId = ref<string>(props.filters.user_id ? String(props.filters.user_id) : '');
const entityType = ref(props.filters.entity_type);
const action = ref(props.filters.action);
const dateRange = ref<DateRangeValue>({
    start: props.filters.date_from || null,
    end: props.filters.date_to || null,
});
const expandedKeys = ref<Array<string | number>>([]);
const showAnalytics = ref(true);

const dailyLabels = computed(() => (props.analytics?.daily_activity ?? []).map((d) => d.label));
const dailySeries = computed(() => [
    {
        name: 'Aktivitas Tercatat',
        data: (props.analytics?.daily_activity ?? []).map((d) => d.count),
        color: '#266df0',
        fill: true,
    },
]);
const breakdownItems = computed(() => props.analytics?.action_breakdown ?? []);

const columns: ExpandableColumn[] = [
    { key: 'created_at', label: 'Waktu (WIB)', width: '170px' },
    { key: 'actor_name', label: 'Pengguna', width: '170px' },
    { key: 'entity_label', label: 'Bagian Data', width: '150px' },
    { key: 'action', label: 'Aktivitas', width: '190px' },
    { key: 'ip', label: 'Alamat IP', width: '120px' },
];

const auditRows = computed(() => props.logs.data as unknown as Record<string, unknown>[]);
const asAuditRow = (row: Record<string, unknown>) => row as unknown as AuditRow;

function toggleExpanded(id: number) {
    expandedKeys.value = expandedKeys.value.includes(id) ? [] : [id];
}

const userOptions = computed(() => [
    { value: '', label: 'Semua Pengguna' },
    ...props.users.map((u) => ({ value: String(u.id), label: u.name })),
]);

const entityOptions = computed(() => [
    { value: '', label: 'Semua Bagian Data' },
    ...props.entityTypes.map((e) => ({ value: e.value, label: formatAuditEntity(e.label) })),
]);

const actionOptions = computed(() => [
    { value: '', label: 'Semua Aktivitas' },
    ...props.actions.map((act) => ({ value: act, label: formatAuditAction(act) })),
]);

function buildFilterQuery(pageNumber?: number): Record<string, string | number> {
    const query: Record<string, string | number> = {};
    if (userId.value) query.user_id = userId.value;
    if (entityType.value) query.entity_type = entityType.value;
    if (action.value) query.action = action.value;
    if (dateRange.value.start) query.date_from = dateRange.value.start;
    if (dateRange.value.end) query.date_to = dateRange.value.end;
    if (pageNumber && pageNumber > 1) query.page = pageNumber;
    return query;
}

function applyFilter() {
    router.get('/audit-log', buildFilterQuery(), { preserveState: true, preserveScroll: true });
}

function goToPage(pageNumber: number) {
    router.get('/audit-log', buildFilterQuery(pageNumber), { preserveState: true, preserveScroll: false });
}

function resetFilter() {
    userId.value = '';
    entityType.value = '';
    action.value = '';
    dateRange.value = { start: null, end: null };
    router.get('/audit-log');
}

function formatDateTimeWib(iso: string | null): string {
    if (!iso) return '-';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return iso;
    return (
        new Intl.DateTimeFormat('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            timeZone: 'Asia/Jakarta',
        }).format(d) + ' WIB'
    );
}
</script>

<template>
    <Head title="Riwayat Aktivitas · Buku Kas Sekolah" />

    <AppLayout
        title="Riwayat Aktivitas"
        icon="audit"
        :breadcrumbs="[{ label: 'Riwayat Aktivitas' }]"
    >
        <!-- Strip Filter -->
        <form
            class="flex flex-wrap items-end gap-2.5 px-4 py-3 border-b border-[var(--border-default)] bg-[var(--bg-canvas)] text-[12px]"
            @submit.prevent="applyFilter"
        >
            <div class="min-w-[160px]">
                <UiSelect id="audit-user" v-model="userId" :options="userOptions" label="Pengguna" />
            </div>
            <div class="min-w-[160px]">
                <UiSelect id="audit-entity" v-model="entityType" :options="entityOptions" label="Bagian Data" />
            </div>
            <div class="min-w-[190px]">
                <UiSelect id="audit-action" v-model="action" :options="actionOptions" label="Aktivitas" />
            </div>
            <div class="min-w-[230px]">
                <DateRangePicker
                    id="audit-date-range"
                    v-model="dateRange"
                    label="Rentang Tanggal"
                    placeholder="Semua tanggal"
                />
            </div>
            <div class="flex items-center gap-1.5 pb-0.5">
                <Button type="submit" variant="primary" size="md">Terapkan</Button>
                <Tooltip text="Reset filter">
                    <Button type="button" variant="secondary" size="icon" class="!h-9 !w-9" aria-label="Reset filter" @click="resetFilter">
                        <RotateCcw class="w-4 h-4" aria-hidden="true" />
                    </Button>
                </Tooltip>
                <Tooltip :text="showAnalytics ? 'Sembunyikan grafik aktivitas' : 'Tampilkan grafik aktivitas'">
                    <Button
                        type="button"
                        :variant="showAnalytics ? 'secondary' : 'ghost'"
                        size="icon"
                        class="!h-9 !w-9"
                        :aria-label="showAnalytics ? 'Sembunyikan grafik aktivitas' : 'Tampilkan grafik aktivitas'"
                        :aria-pressed="showAnalytics"
                        @click="showAnalytics = !showAnalytics"
                    >
                        <BarChart3 class="w-4 h-4" aria-hidden="true" />
                    </Button>
                </Tooltip>
            </div>
        </form>

        <!-- Ringkasan Visual Aktivitas (Dapat Dilipat) -->
        <section
            v-if="showAnalytics && analytics"
            class="px-4 md:px-5 pt-4 bg-[var(--bg-canvas)]"
        >
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-3.5">
                <div class="lg:col-span-2 rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-4 space-y-2">
                    <div>
                        <h2 class="text-[13px] font-semibold text-[var(--text-primary)]">Tren Aktivitas 14 Hari Terakhir</h2>
                        <p class="text-[11px] text-[var(--text-muted)]">Jumlah perubahan dan pencatatan harian oleh seluruh pengguna.</p>
                    </div>
                    <AreaTrendChart
                        :labels="dailyLabels"
                        :series="dailySeries"
                        :height="155"
                        :show-legend="false"
                        empty-text="Belum ada aktivitas dalam 14 hari terakhir."
                    />
                </div>

                <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-4 space-y-2">
                    <div>
                        <h2 class="text-[13px] font-semibold text-[var(--text-primary)]">Komposisi Jenis Aktivitas</h2>
                        <p class="text-[11px] text-[var(--text-muted)]">Perbandingan tambah, ubah, dan pembatalan data.</p>
                    </div>
                    <DonutChart
                        :items="breakdownItems"
                        center-label="Total Log"
                        :size="136"
                        :thickness="18"
                        empty-text="Belum ada catatan aktivitas."
                    />
                </div>
            </div>
        </section>

        <!-- Tabel Riwayat Aktivitas -->
        <div class="flex-1 p-4 md:p-5 bg-[var(--bg-canvas)]">
            <ExpandableDataTable
                v-model:expanded-keys="expandedKeys"
                :columns="columns"
                :rows="auditRows"
                row-key="id"
                accordion
                sticky-actions
                actions-label="Rincian"
                empty-title="Belum ada riwayat aktivitas"
                empty-description="Tidak ada catatan aktivitas yang cocok dengan filter yang dipilih."
                empty-sticker="audit"
            >
                <template #cell-created_at="{ row }">
                    <span class="font-sans tabular-nums whitespace-nowrap text-[12px]">
                        {{ formatDateTimeWib(asAuditRow(row).created_at) }}
                    </span>
                </template>

                <template #cell-actor_name="{ row }">
                    <div class="font-medium">
                        {{ asAuditRow(row).actor_name }}
                        <span v-if="asAuditRow(row).actor_role" class="block text-[11px] text-[var(--text-muted)] font-normal">
                            {{ asAuditRow(row).actor_role === 'admin' ? 'Admin Sistem' : asAuditRow(row).actor_role === 'bendahara' ? 'Bendahara' : 'Pembaca' }}
                        </span>
                    </div>
                </template>

                <template #cell-entity_label="{ row }">
                    <span class="font-sans tabular-nums text-[12.5px] text-[var(--text-secondary)]">
                        {{ formatAuditEntity(asAuditRow(row).entity_label) }} #{{ asAuditRow(row).entity_id }}
                    </span>
                </template>

                <template #cell-action="{ row }">
                    <span class="inline-flex items-center gap-2 text-[12.5px] font-medium text-[var(--text-primary)] whitespace-nowrap">
                        <span
                            class="w-2 h-2 rounded-full shrink-0"
                            :class="auditActionDotClass(asAuditRow(row).action)"
                            aria-hidden="true"
                        />
                        <span>{{ formatAuditAction(asAuditRow(row).action) }}</span>
                    </span>
                </template>

                <template #cell-ip="{ row }">
                    <span class="font-sans tabular-nums text-[11.5px] text-[var(--text-muted)]">
                        {{ asAuditRow(row).ip || '-' }}
                    </span>
                </template>

                <template #actions="{ row, expanded }">
                    <Tooltip :text="expanded ? 'Tutup rincian' : 'Lihat rincian perubahan'">
                        <Button
                            size="icon"
                            variant="ghost"
                            class="!h-7 !w-7"
                            :aria-label="expanded ? 'Tutup rincian' : 'Lihat rincian perubahan'"
                            @click="toggleExpanded(asAuditRow(row).id)"
                        >
                            <EyeOff v-if="expanded" class="w-3.5 h-3.5" aria-hidden="true" />
                            <Eye v-else class="w-3.5 h-3.5" aria-hidden="true" />
                        </Button>
                    </Tooltip>
                </template>

                <template #expanded="{ row }">
                    <div class="p-1">
                        <AuditDiffViewer
                            :before="asAuditRow(row).old_values"
                            :after="asAuditRow(row).new_values"
                            :field-labels="AUDIT_FIELD_LABELS"
                            :value-formatter="formatAuditValue"
                            :only-changed="Boolean(asAuditRow(row).old_values)"
                        />
                    </div>
                </template>
            </ExpandableDataTable>
        </div>

        <!-- Paginasi -->
        <footer class="sticky bottom-0 z-10 min-h-[44px] px-4 py-2 border-t border-[var(--border-strong)] bg-[var(--bg-sidebar)]">
            <UiPagination
                :current-page="logs.current_page"
                :total-pages="logs.last_page"
                :total-items="logs.total"
                @update:current-page="goToPage"
            />
        </footer>
    </AppLayout>
</template>
