<script setup lang="ts">
import PeriodAccountFilterBar from '@/components/ledger/PeriodAccountFilterBar.vue';
import ReceiptPhotoViewer from '@/components/scans/ReceiptPhotoViewer.vue';
import {
    AccountingNumber,
    AreaTrendChart,
    Badge,
    Button,
    CurrencyInput,
    DonutChart,
    Drawer,
    Input,
    Tag,
    Tooltip,
    UiAlert,
    UiEmptyState,
    UiSelect,
} from '@/components/ui/kit';
import { useTableDensity } from '@/composables/useTableDensity';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AccountOption, CategoryOption, FundSourceOption, LedgerRow, SharedData } from '@/types';
import { formatDateId, formatPeriodLabel, formatRupiah, formatRupiahCompact } from '@/utils/format';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ArrowLeftRight, BarChart3, ExternalLink, Eye, FileText, Filter, Paperclip, Pencil, Plus, RotateCcw, Search } from 'lucide-vue-next';
import { computed, reactive, ref, watch } from 'vue';

interface LedgerFilters {
    period: string;
    account_id: number | null;
    q?: string;
    category_id?: number | null;
    fund_source_id?: number | null;
    status?: string | null;
    min_amount?: number | null;
    max_amount?: number | null;
    transfer?: string | null;
}

const props = defineProps<{
    ledger: {
        period: string;
        account_id: number | null;
        is_period_closed: boolean;
        has_active_filters: boolean;
        opening_balance: number;
        total_in: number;
        total_out: number;
        closing_balance: number;
        posted_count: number;
        void_count: number;
        filtered_posted_total: number;
        filtered_posted_count: number;
        filtered_void_count: number;
        rows: LedgerRow[];
    };
    accounts: AccountOption[];
    categories: CategoryOption[];
    fundSources: FundSourceOption[];
    filters: LedgerFilters;
    mode: 'all' | 'in' | 'out';
}>();

const page = usePage<SharedData>();
const isBendahara = computed(() => page.props.auth.user?.role === 'bendahara' || page.props.auth.user?.role === 'admin');
const { density } = useTableDensity();
const showVisualPanel = ref(props.ledger.rows.length > 0);
const isNavigating = ref(false);
const previewRow = ref<LedgerRow | null>(null);

const previewImageAttachments = computed(() =>
    (previewRow.value?.attachments ?? []).filter((a) => a.mime.startsWith('image/')),
);
const previewPdfAttachments = computed(() =>
    (previewRow.value?.attachments ?? []).filter((a) => !a.mime.startsWith('image/')),
);

const balanceTrend = computed(() => {
    const labels: string[] = ['Awal'];
    const data: number[] = [props.ledger.opening_balance];
    const dailyMap = new Map<string, number>();

    for (const row of props.ledger.rows) {
        if (row.running_balance === null || row.running_balance === undefined) continue;
        dailyMap.set(row.trx_date, row.running_balance);
    }

    const sortedDates = Array.from(dailyMap.keys()).sort();
    for (const iso of sortedDates) {
        labels.push(formatDateId(iso).replace(/\s\d{4}$/, ''));
        data.push(dailyMap.get(iso) ?? props.ledger.opening_balance);
    }

    return {
        labels,
        series: [{ name: 'Saldo Berjalan', data, color: '#266df0', fill: true }],
    };
});

const categoryComposition = computed(() => {
    const targetType = props.mode === 'in' ? 'in' : 'out';
    const map = new Map<string, { total: number; count: number }>();

    for (const row of props.ledger.rows) {
        if (row.status !== 'posted' || row.is_transfer) continue;
        if (row.type !== targetType) continue;
        const name = row.category?.name ?? 'Lainnya';
        const prev = map.get(name) ?? { total: 0, count: 0 };
        map.set(name, { total: prev.total + row.amount, count: prev.count + 1 });
    }

    return Array.from(map.entries())
        .sort((a, b) => b[1].total - a[1].total)
        .slice(0, 6)
        .map(([label, meta]) => ({
            label,
            value: meta.total,
            sublabel: `${meta.count} transaksi`,
        }));
});

const pageMeta = computed(() => {
    if (props.mode === 'in') return { title: 'Kas Masuk', icon: 'cash-in' as const, path: '/kas-masuk' };
    if (props.mode === 'out') return { title: 'Kas Keluar', icon: 'cash-out' as const, path: '/kas-keluar' };
    return { title: 'Buku Kas', icon: 'ledger' as const, path: '/buku-kas' };
});

const localFilters = reactive({
    q: props.filters.q ?? '',
    category_id: props.filters.category_id ? String(props.filters.category_id) : '',
    fund_source_id: props.filters.fund_source_id ? String(props.filters.fund_source_id) : '',
    status: props.filters.status ?? '',
    min_amount: props.filters.min_amount ?? 0,
    max_amount: props.filters.max_amount ?? 0,
    transfer: props.filters.transfer ?? '',
});

const showAdvancedPanel = ref(Boolean(props.ledger.has_active_filters));

watch(
    () => props.filters,
    (next) => {
        localFilters.q = next.q ?? '';
        localFilters.category_id = next.category_id ? String(next.category_id) : '';
        localFilters.fund_source_id = next.fund_source_id ? String(next.fund_source_id) : '';
        localFilters.status = next.status ?? '';
        localFilters.min_amount = next.min_amount ?? 0;
        localFilters.max_amount = next.max_amount ?? 0;
        localFilters.transfer = next.transfer ?? '';
    },
);

const categoryOptions = computed(() => [
    { value: '', label: 'Semua Kategori' },
    ...props.categories
        .filter((cat) => props.mode === 'all' || cat.type === props.mode)
        .map((cat) => ({
            value: String(cat.id),
            label: `${cat.name} (${cat.type === 'in' ? 'Masuk' : 'Keluar'})`,
        })),
]);

const fundSourceOptions = computed(() => [
    { value: '', label: 'Semua Sumber Dana' },
    ...props.fundSources.map((src) => ({
        value: String(src.id),
        label: src.name,
    })),
]);

const statusOptions = [
    { value: '', label: 'Semua Status' },
    { value: 'posted', label: 'Aktif' },
    { value: 'void', label: 'Dibatalkan' },
];

const transferOptions = [
    { value: '', label: 'Semua Transaksi' },
    { value: 'exclude', label: 'Sembunyikan Transfer' },
    { value: 'only', label: 'Hanya Transfer' },
];

interface ActiveChip {
    key: keyof typeof localFilters;
    label: string;
}

const activeChips = computed<ActiveChip[]>(() => {
    const chips: ActiveChip[] = [];
    if (props.filters.q) {
        chips.push({ key: 'q', label: `Cari: "${props.filters.q}"` });
    }
    if (props.filters.category_id) {
        const name = props.categories.find((c) => c.id === props.filters.category_id)?.name ?? `#${props.filters.category_id}`;
        chips.push({ key: 'category_id', label: `Kategori: ${name}` });
    }
    if (props.filters.fund_source_id) {
        const name = props.fundSources.find((f) => f.id === props.filters.fund_source_id)?.name ?? `#${props.filters.fund_source_id}`;
        chips.push({ key: 'fund_source_id', label: `Sumber Dana: ${name}` });
    }
    if (props.filters.status) {
        chips.push({ key: 'status', label: `Status: ${props.filters.status === 'posted' ? 'Aktif' : 'Dibatalkan'}` });
    }
    if (props.filters.min_amount !== null && props.filters.min_amount !== undefined && props.filters.min_amount > 0) {
        chips.push({ key: 'min_amount', label: `Min: ${formatRupiah(props.filters.min_amount)}` });
    }
    if (props.filters.max_amount !== null && props.filters.max_amount !== undefined && props.filters.max_amount > 0) {
        chips.push({ key: 'max_amount', label: `Maks: ${formatRupiah(props.filters.max_amount)}` });
    }
    if (props.filters.transfer) {
        chips.push({ key: 'transfer', label: props.filters.transfer === 'only' ? 'Hanya Transfer' : 'Tanpa Transfer' });
    }
    return chips;
});

function buildQueryParams(
    period: string,
    accountId: number | null,
    override: Partial<Record<keyof typeof localFilters, string | number | null>> = {},
): Record<string, string | number> {
    const params: Record<string, string | number> = { period };
    if (accountId !== null) params.account_id = accountId;

    const merged = {
        q: override.q !== undefined ? override.q : props.filters.q ?? '',
        category_id: override.category_id !== undefined ? override.category_id : props.filters.category_id ?? '',
        fund_source_id: override.fund_source_id !== undefined ? override.fund_source_id : props.filters.fund_source_id ?? '',
        status: override.status !== undefined ? override.status : props.filters.status ?? '',
        min_amount: override.min_amount !== undefined ? override.min_amount : props.filters.min_amount ?? '',
        max_amount: override.max_amount !== undefined ? override.max_amount : props.filters.max_amount ?? '',
        transfer: override.transfer !== undefined ? override.transfer : props.filters.transfer ?? '',
    };

    if (String(merged.q ?? '').trim() !== '') params.q = String(merged.q).trim();
    if (merged.category_id) params.category_id = Number(merged.category_id);
    if (merged.fund_source_id) params.fund_source_id = Number(merged.fund_source_id);
    if (merged.status) params.status = String(merged.status);
    if (merged.min_amount !== '' && merged.min_amount !== null && Number(merged.min_amount) > 0) {
        params.min_amount = Number(merged.min_amount);
    }
    if (merged.max_amount !== '' && merged.max_amount !== null && Number(merged.max_amount) > 0) {
        params.max_amount = Number(merged.max_amount);
    }
    if (merged.transfer) params.transfer = String(merged.transfer);

    return params;
}

function queryString(period: string, accountId: number | null): string {
    const q = buildQueryParams(period, accountId);
    const params = new URLSearchParams();
    Object.entries(q).forEach(([k, v]) => params.set(k, String(v)));
    return `?${params.toString()}`;
}

function applyFilters(nextPeriod: string, nextAccountId: number | null) {
    router.get(pageMeta.value.path, buildQueryParams(nextPeriod, nextAccountId), {
        preserveState: true,
        preserveScroll: true,
        onStart: () => { isNavigating.value = true; },
        onFinish: () => { isNavigating.value = false; },
    });
}

function applyAdvancedFilters() {
    router.get(
        pageMeta.value.path,
        buildQueryParams(props.filters.period, props.filters.account_id, {
            q: localFilters.q.trim(),
            category_id: localFilters.category_id || null,
            fund_source_id: localFilters.fund_source_id || null,
            status: localFilters.status || null,
            min_amount: localFilters.min_amount > 0 ? localFilters.min_amount : null,
            max_amount: localFilters.max_amount > 0 ? localFilters.max_amount : null,
            transfer: localFilters.transfer || null,
        }),
        {
            preserveState: true,
            preserveScroll: true,
            onStart: () => { isNavigating.value = true; },
            onFinish: () => { isNavigating.value = false; },
        },
    );
}

function removeChip(key: keyof typeof localFilters) {
    if (key === 'min_amount' || key === 'max_amount') {
        localFilters[key] = 0;
    } else {
        localFilters[key] = '';
    }
    router.get(
        pageMeta.value.path,
        buildQueryParams(props.filters.period, props.filters.account_id, { [key]: null }),
        { preserveState: true, preserveScroll: true },
    );
}

function resetAdvancedFilters() {
    localFilters.q = '';
    localFilters.category_id = '';
    localFilters.fund_source_id = '';
    localFilters.status = '';
    localFilters.min_amount = 0;
    localFilters.max_amount = 0;
    localFilters.transfer = '';
    const base: Record<string, string | number> = { period: props.filters.period };
    if (props.filters.account_id !== null) base.account_id = props.filters.account_id;
    router.get(pageMeta.value.path, base, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <Head :title="`${pageMeta.title} · Buku Kas Sekolah`" />

    <AppLayout
        :title="pageMeta.title"
        :icon="pageMeta.icon"
        :breadcrumbs="[{ label: pageMeta.title }]"
    >
        <!-- Baris 2 — View & Actions Bar (44px) ala Attio Companies -->
        <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2 border-b border-[var(--border-default)] bg-[var(--bg-canvas)]">
            <div class="flex items-center gap-1 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-subtle)] p-0.5 text-[12px]">
                <Link
                    :href="`/buku-kas${queryString(filters.period, filters.account_id)}`"
                    class="px-2.5 py-1 rounded-[var(--radius-xs)] font-medium transition"
                    :class="mode === 'all' ? 'bg-[var(--bg-surface)] text-[var(--text-primary)] shadow-attio-xs' : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                >
                    Semua Buku Kas
                </Link>
                <Link
                    :href="`/kas-masuk${queryString(filters.period, filters.account_id)}`"
                    class="px-2.5 py-1 rounded-[var(--radius-xs)] font-medium transition"
                    :class="mode === 'in' ? 'bg-[var(--bg-surface)] text-[var(--in-fg)] shadow-attio-xs' : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                >
                    Kas Masuk
                </Link>
                <Link
                    :href="`/kas-keluar${queryString(filters.period, filters.account_id)}`"
                    class="px-2.5 py-1 rounded-[var(--radius-xs)] font-medium transition"
                    :class="mode === 'out' ? 'bg-[var(--bg-surface)] text-[var(--out-fg)] shadow-attio-xs' : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                >
                    Kas Keluar
                </Link>
            </div>

            <div class="flex items-center gap-2">
                <Tooltip :text="showVisualPanel ? 'Sembunyikan grafik ringkasan' : 'Tampilkan grafik ringkasan'">
                    <Button
                        type="button"
                        :variant="showVisualPanel ? 'secondary' : 'ghost'"
                        size="icon"
                        class="!h-8 !w-8"
                        :aria-label="showVisualPanel ? 'Sembunyikan grafik ringkasan' : 'Tampilkan grafik ringkasan'"
                        :aria-pressed="showVisualPanel"
                        @click="showVisualPanel = !showVisualPanel"
                    >
                        <BarChart3 class="w-4 h-4" aria-hidden="true" />
                    </Button>
                </Tooltip>
                <Link v-if="isBendahara" href="/transfers/create">
                    <Button variant="secondary" size="sm">
                        <template #icon-left>
                            <ArrowLeftRight class="w-3.5 h-3.5" aria-hidden="true" />
                        </template>
                        Transfer Antar Akun
                    </Button>
                </Link>
                <Link
                    v-if="isBendahara"
                    :href="mode === 'in' ? '/transactions/create?type=in' : '/transactions/create?type=out'"
                >
                    <Button variant="primary" size="sm">
                        <template #icon-left>
                            <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                        </template>
                        Tambah Transaksi
                    </Button>
                </Link>
            </div>
        </div>

        <!-- Baris 3 — Sort & Filter Strip -->
        <PeriodAccountFilterBar
            :period="filters.period"
            :account-id="filters.account_id"
            :accounts="accounts"
            :is-period-closed="ledger.is_period_closed"
            show-density-toggle
            @update:period="(p) => applyFilters(p, filters.account_id)"
            @update:account-id="(a) => applyFilters(filters.period, a)"
        />

        <!-- Baris 4 — Pencarian Cepat & Toggle Filter Lanjutan (FR-LED-07) -->
        <div class="px-4 py-2 border-b border-[var(--border-default)] bg-[var(--bg-surface)] space-y-2.5">
            <form class="flex flex-wrap items-center gap-2" @submit.prevent="applyAdvancedFilters">
                <div class="flex-1 min-w-[220px] max-w-md">
                    <Input
                        id="ledger-search"
                        v-model="localFilters.q"
                        size="sm"
                        clearable
                        placeholder="Cari uraian, toko/penyetor, no. bukti, atau #ID..."
                        @clear="removeChip('q')"
                    >
                        <template #prefix>
                            <Search class="w-3.5 h-3.5 text-[var(--text-muted)]" aria-hidden="true" />
                        </template>
                    </Input>
                </div>

                <Button type="submit" variant="secondary" size="sm">
                    Cari
                </Button>

                <Button
                    type="button"
                    :variant="showAdvancedPanel || activeChips.length > 0 ? 'primary' : 'outline'"
                    size="sm"
                    @click="showAdvancedPanel = !showAdvancedPanel"
                >
                    <template #icon-left>
                        <Filter class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    Filter Lanjutan
                    <span
                        v-if="activeChips.length > 0"
                        class="ml-1 inline-flex items-center justify-center rounded-full bg-white/20 px-1.5 text-[10.5px] font-sans tabular-nums"
                    >
                        {{ activeChips.length }}
                    </span>
                </Button>

                <Button
                    v-if="activeChips.length > 0"
                    type="button"
                    variant="ghost"
                    size="sm"
                    @click="resetAdvancedFilters"
                >
                    <template #icon-left>
                        <RotateCcw class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    Reset
                </Button>
            </form>

            <!-- Panel Filter Lanjutan -->
            <div
                v-if="showAdvancedPanel"
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5 pt-2.5 border-t border-[var(--border-subtle)]"
            >
                <UiSelect
                    id="filter-category"
                    v-model="localFilters.category_id"
                    :options="categoryOptions"
                    label="Kategori"
                    size="sm"
                    searchable
                />
                <UiSelect
                    id="filter-fund-source"
                    v-model="localFilters.fund_source_id"
                    :options="fundSourceOptions"
                    label="Sumber Dana"
                    size="sm"
                />
                <UiSelect
                    id="filter-status"
                    v-model="localFilters.status"
                    :options="statusOptions"
                    label="Status"
                    size="sm"
                />
                <UiSelect
                    id="filter-transfer"
                    v-model="localFilters.transfer"
                    :options="transferOptions"
                    label="Transfer Antar Akun"
                    size="sm"
                />
                <CurrencyInput
                    id="filter-min-amount"
                    v-model="localFilters.min_amount"
                    label="Nominal Min."
                    placeholder="Rp 0"
                    :show-stepper="false"
                    :show-terbilang="false"
                    :min="0"
                />
                <CurrencyInput
                    id="filter-max-amount"
                    v-model="localFilters.max_amount"
                    label="Nominal Maks."
                    placeholder="Tanpa batas"
                    :show-stepper="false"
                    :show-terbilang="false"
                    :min="0"
                />
                <div class="sm:col-span-2 lg:col-span-6 flex items-center justify-end gap-2 pt-1">
                    <Button type="button" variant="secondary" size="sm" @click="resetAdvancedFilters">
                        Reset Filter
                    </Button>
                    <Button type="button" variant="primary" size="sm" @click="applyAdvancedFilters">
                        Terapkan Filter
                    </Button>
                </div>
            </div>

            <!-- Deretan Chip Filter Aktif -->
            <div v-if="activeChips.length > 0" class="flex flex-wrap items-center gap-1.5">
                <Tag
                    v-for="chip in activeChips"
                    :key="chip.key"
                    variant="brand"
                    size="sm"
                    removable
                    @remove="removeChip(chip.key)"
                >
                    {{ chip.label }}
                </Tag>
            </div>
        </div>

        <!-- Strip Ringkasan 4 Angka Cepat (Saldo Awal -> Masuk -> Keluar -> Akhir) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 border-b border-[var(--border-default)] bg-[var(--bg-surface)] text-[12px]">
            <div class="px-4 py-2.5 border-r border-b lg:border-b-0 border-[var(--border-subtle)]">
                <div class="text-[11px] text-[var(--text-muted)]">Saldo Awal</div>
                <div class="mt-0.5 text-[14px] font-semibold font-sans tabular-nums text-[var(--text-primary)]">
                    {{ formatRupiah(ledger.opening_balance) }}
                </div>
            </div>
            <div class="px-4 py-2.5 lg:border-r border-b lg:border-b-0 border-[var(--border-subtle)]">
                <div class="text-[11px] text-[var(--text-muted)]">Kas Masuk</div>
                <div class="mt-0.5 text-[14px] font-semibold font-sans tabular-nums text-[var(--in-fg)]">
                    +{{ formatRupiah(ledger.total_in) }}
                </div>
            </div>
            <div class="px-4 py-2.5 border-r border-[var(--border-subtle)]">
                <div class="text-[11px] text-[var(--text-muted)]">Kas Keluar</div>
                <div class="mt-0.5 text-[14px] font-semibold font-sans tabular-nums text-[var(--out-fg)]">
                    -{{ formatRupiah(ledger.total_out) }}
                </div>
            </div>
            <div class="px-4 py-2.5">
                <div class="text-[11px] text-[var(--text-muted)]">Saldo Akhir</div>
                <div
                    class="mt-0.5 text-[14px] font-semibold font-sans tabular-nums"
                    :class="ledger.closing_balance < 0 ? 'text-[var(--danger-fg)]' : 'text-[var(--text-primary)]'"
                >
                    {{ formatRupiah(ledger.closing_balance) }}
                </div>
            </div>
        </div>

        <!-- Panel Visualisasi Ringkas (Dapat Dilipat) -->
        <section
            v-if="showVisualPanel"
            class="px-4 py-3.5 border-b border-[var(--border-default)] bg-[var(--bg-surface)]"
        >
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <div class="lg:col-span-2 rounded-[var(--radius-md)] border border-[var(--border-subtle)] bg-[var(--bg-canvas)] p-3.5 space-y-2">
                    <div>
                        <h2 class="text-[13px] font-semibold text-[var(--text-primary)]">Pergerakan Saldo Berjalan</h2>
                        <p class="text-[11px] text-[var(--text-muted)]">Saldo akhir harian sepanjang {{ formatPeriodLabel(ledger.period) }}.</p>
                    </div>
                    <AreaTrendChart
                        :labels="balanceTrend.labels"
                        :series="balanceTrend.series"
                        :height="175"
                        :format-value="formatRupiah"
                        :format-axis="formatRupiahCompact"
                        :show-legend="false"
                        empty-text="Belum ada pergerakan saldo pada periode ini."
                    />
                </div>

                <div class="rounded-[var(--radius-md)] border border-[var(--border-subtle)] bg-[var(--bg-canvas)] p-3.5 space-y-2">
                    <div>
                        <h2 class="text-[13px] font-semibold text-[var(--text-primary)]">
                            {{ mode === 'in' ? 'Komposisi Kas Masuk' : 'Komposisi Kas Keluar' }}
                        </h2>
                        <p class="text-[11px] text-[var(--text-muted)]">Berdasarkan transaksi aktif (tanpa transfer).</p>
                    </div>
                    <DonutChart
                        :items="categoryComposition"
                        :center-label="mode === 'in' ? 'Masuk' : 'Keluar'"
                        :format-value="formatRupiah"
                        :size="140"
                        :thickness="20"
                        empty-text="Belum ada data kategori pada tampilan ini."
                    />
                </div>
            </div>
        </section>

        <!-- Catatan saat tab Kas Masuk / Kas Keluar atau filter lanjutan aktif -->
        <div
            v-if="mode !== 'all' || ledger.has_active_filters"
            class="px-4 py-2 border-b border-[var(--border-default)] bg-[var(--bg-canvas)] space-y-2"
        >
            <UiAlert v-if="mode !== 'all'" variant="info">
                Catatan: Baris {{ mode === 'in' ? 'Kas Keluar' : 'Kas Masuk' }} sedang disembunyikan, namun tetap dihitung pada kolom <strong>Saldo Berjalan</strong> agar angkanya sama dengan Buku Kas.
            </UiAlert>
            <UiAlert v-if="ledger.has_active_filters" variant="info">
                Filter sedang aktif. Daftar transaksi disaring sesuai pilihan Anda, sementara <strong>Saldo Berjalan</strong> dan ringkasan periode di bawah tetap dihitung dari seluruh transaksi aktif periode ini.
            </UiAlert>
        </div>

        <!-- Data Grid Edge-to-Edge ala Attio -->
        <div
            class="flex-1 overflow-x-auto bg-[var(--bg-canvas)] transition-opacity duration-150"
            :class="isNavigating ? 'opacity-60 pointer-events-none' : ''"
        >
            <table class="attio-grid" :class="density === 'comfortable' ? 'density-comfortable' : ''">
                <thead>
                    <tr>
                        <th class="w-[106px]">Tanggal</th>
                        <th class="w-[120px]">No. Bukti</th>
                        <th>Uraian &amp; Penerima</th>
                        <th class="w-[140px]">Kategori</th>
                        <th class="w-[112px]">Sumber Dana</th>
                        <th class="w-[138px]">Akun</th>
                        <th class="w-[76px] text-center">Bukti</th>
                        <th class="w-[132px] text-right">Kas Masuk</th>
                        <th class="w-[132px] text-right">Kas Keluar</th>
                        <th class="w-[144px] text-right">Saldo Berjalan</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Baris Saldo Awal Periode -->
                    <tr class="bg-[var(--bg-subtle)]/70">
                        <td class="font-sans tabular-nums text-[var(--text-muted)] text-[12px]">
                            {{ ledger.period }}-01
                        </td>
                        <td class="text-[var(--text-muted)] text-[11.5px] font-semibold font-sans tabular-nums">
                            SALDO AWAL
                        </td>
                        <td colspan="7" class="font-medium text-[var(--text-secondary)]">
                            Saldo awal {{ formatPeriodLabel(ledger.period) }}
                            <span v-if="!filters.account_id">(gabungan seluruh akun)</span>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <AccountingNumber :value="ledger.opening_balance" negative-format="minus" bold class="w-full" />
                        </td>
                    </tr>

                    <!-- Empty state -->
                    <tr v-if="ledger.rows.length === 0">
                        <td colspan="10">
                            <UiEmptyState
                                :title="ledger.has_active_filters ? 'Tidak ada transaksi yang cocok dengan filter' : `Belum ada transaksi ${mode === 'in' ? 'kas masuk' : mode === 'out' ? 'kas keluar' : ''} pada periode ini`"
                                :description="ledger.has_active_filters ? 'Coba ubah atau reset filter pencarian Anda.' : 'Gunakan tombol Tambah Transaksi untuk mencatat arus kas baru.'"
                                sticker="empty-folder"
                            />
                        </td>
                    </tr>

                    <!-- Baris Transaksi -->
                    <tr
                        v-for="row in ledger.rows"
                        :key="row.id"
                        :class="[
                            row.status === 'void' ? 'bg-[var(--bg-subtle)]/40 text-[var(--text-muted)]' : '',
                            row.is_transfer && !filters.account_id && row.status === 'posted' ? 'bg-blue-500/[0.03]' : '',
                        ]"
                    >
                        <td class="font-sans tabular-nums whitespace-nowrap">{{ formatDateId(row.trx_date) }}</td>
                        <td class="font-sans tabular-nums text-[12px] font-medium whitespace-nowrap">
                            <Link :href="`/transactions/${row.id}`" class="text-[var(--link-fg)] hover:underline">
                                {{ row.reference_no || `#${row.id}` }}
                            </Link>
                        </td>
                        <td class="min-w-[220px]">
                            <div class="flex items-start gap-2">
                                <div class="min-w-0">
                                    <Link
                                        :href="`/transactions/${row.id}`"
                                        class="font-medium hover:underline block"
                                        :class="row.status === 'void' ? 'line-through' : 'text-[var(--text-primary)]'"
                                    >
                                        {{ row.description }}
                                    </Link>
                                    <div class="text-[11.5px] text-[var(--text-muted)] flex flex-wrap items-center gap-1.5 mt-0.5">
                                        <span v-if="row.counterparty">{{ row.counterparty }}</span>
                                        <Badge v-if="row.is_transfer" variant="info" size="sm">
                                            <ArrowLeftRight class="w-3 h-3 shrink-0" aria-hidden="true" />
                                            <span>
                                                Transfer{{ row.transfer_pair_account_name ? ` · ${row.type === 'out' ? 'ke' : 'dari'} ${row.transfer_pair_account_name}` : '' }}
                                            </span>
                                        </Badge>
                                        <span
                                            v-if="row.is_transfer && !filters.account_id && row.status === 'posted'"
                                            class="text-[10.5px] italic text-[var(--text-muted)]"
                                        >
                                            (netral di total gabungan)
                                        </span>
                                        <Badge v-if="row.status === 'void'" variant="danger" size="sm">
                                            BATAL: {{ row.void_reason }}
                                        </Badge>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="whitespace-nowrap">
                            <span
                                v-if="row.category"
                                class="inline-flex items-center gap-1.5 text-[12.5px] text-[var(--text-primary)]"
                            >
                                <span
                                    class="w-1.5 h-1.5 rounded-full shrink-0"
                                    :class="row.is_transfer ? 'bg-blue-500' : row.type === 'in' ? 'bg-emerald-500' : 'bg-rose-500'"
                                    aria-hidden="true"
                                />
                                <span>{{ row.category.name }}</span>
                            </span>
                        </td>
                        <td class="whitespace-nowrap">
                            <span
                                v-if="row.fund_source"
                                class="inline-flex items-center gap-1.5 text-[12.5px] text-[var(--text-secondary)]"
                            >
                                <span class="w-1.5 h-1.5 rounded-full bg-[var(--border-strong)] shrink-0" aria-hidden="true" />
                                <span>{{ row.fund_source.name }}</span>
                            </span>
                        </td>
                        <td class="whitespace-nowrap text-[var(--text-secondary)]">
                            <span v-if="row.account" class="inline-flex items-center gap-1.5">
                                <span
                                    class="w-2 h-2 rounded-full shrink-0"
                                    :class="row.account.type === 'bank' ? 'bg-blue-500' : 'bg-emerald-500'"
                                />
                                {{ row.account.name }}
                            </span>
                        </td>
                        <td class="text-center whitespace-nowrap">
                            <div class="inline-flex items-center justify-center gap-1">
                                <Tooltip text="Pratinjau cepat">
                                    <button
                                        type="button"
                                        class="w-6 h-6 rounded-[var(--radius-xs)] inline-flex items-center justify-center text-[var(--text-muted)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                                        :aria-label="`Pratinjau cepat ${row.reference_no || `#${row.id}`}`"
                                        @click="previewRow = row"
                                    >
                                        <Eye class="w-3.5 h-3.5" aria-hidden="true" />
                                    </button>
                                </Tooltip>
                                <button
                                    v-if="row.attachments_count > 0"
                                    type="button"
                                    class="inline-flex items-center gap-1 text-[12px] font-medium font-sans tabular-nums text-[var(--link-fg)] hover:underline"
                                    :aria-label="`Lihat ${row.attachments_count} lampiran bukti`"
                                    @click="previewRow = row"
                                >
                                    <Paperclip class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                    <span>{{ row.attachments_count }}</span>
                                </button>
                            </div>
                        </td>
                        <td
                            class="text-right whitespace-nowrap"
                            :class="[
                                row.type === 'in' && row.status === 'void' ? 'line-through' : '',
                                row.is_transfer && !filters.account_id ? 'opacity-65' : '',
                            ]"
                        >
                            <AccountingNumber
                                v-if="row.type === 'in'"
                                :value="row.amount"
                                :color-mode="row.status === 'void' || (row.is_transfer && !filters.account_id) ? 'none' : 'income'"
                                :bold="row.status !== 'void' && !(row.is_transfer && !filters.account_id)"
                                class="w-full"
                            />
                            <span v-else class="text-[var(--text-muted)]">-</span>
                        </td>
                        <td
                            class="text-right whitespace-nowrap"
                            :class="[
                                row.type === 'out' && row.status === 'void' ? 'line-through' : '',
                                row.is_transfer && !filters.account_id ? 'opacity-65' : '',
                            ]"
                        >
                            <AccountingNumber
                                v-if="row.type === 'out'"
                                :value="row.amount"
                                :color-mode="row.status === 'void' || (row.is_transfer && !filters.account_id) ? 'none' : 'expense'"
                                :bold="row.status !== 'void' && !(row.is_transfer && !filters.account_id)"
                                class="w-full"
                            />
                            <span v-else class="text-[var(--text-muted)]">-</span>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <AccountingNumber
                                :value="row.running_balance"
                                negative-format="minus"
                                bold
                                class="w-full"
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Sticky Bottom Summary Bar (36px) ala Attio -->
        <footer class="sticky bottom-0 z-10 min-h-[36px] flex flex-wrap items-center justify-between gap-3 px-4 py-1.5 border-t border-[var(--border-strong)] bg-[var(--bg-sidebar)] text-[12px] font-sans tabular-nums">
            <div class="flex flex-wrap items-center gap-3 text-[var(--text-secondary)]">
                <span class="font-medium text-[var(--text-primary)]">
                    {{ ledger.rows.length }} baris
                </span>
                <span>
                    ({{ ledger.filtered_posted_count }} aktif<template v-if="ledger.filtered_void_count > 0">, {{ ledger.filtered_void_count }} batal</template>)
                </span>
                <span v-if="mode !== 'all' || ledger.has_active_filters" class="font-medium">
                    Total tampil: {{ formatRupiah(ledger.filtered_posted_total) }}
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <span class="text-[var(--in-fg)] font-medium">
                    Masuk: {{ formatRupiah(ledger.total_in) }}
                </span>
                <span class="text-[var(--out-fg)] font-medium">
                    Keluar: {{ formatRupiah(ledger.total_out) }}
                </span>
                <span
                    class="font-semibold"
                    :class="ledger.closing_balance < 0 ? 'text-[var(--danger-fg)]' : 'text-[var(--text-primary)]'"
                >
                    Saldo Akhir: {{ formatRupiah(ledger.closing_balance) }}
                </span>
            </div>
        </footer>

        <!-- Drawer Pratinjau Cepat Transaksi -->
        <Drawer
            :open="previewRow !== null"
            side="right"
            size="md"
            :title="previewRow ? `Pratinjau ${previewRow.reference_no || `#${previewRow.id}`}` : 'Pratinjau Transaksi'"
            :description="previewRow ? formatDateId(previewRow.trx_date, 'long') : ''"
            @close="previewRow = null"
        >
            <div v-if="previewRow" class="space-y-4 text-[13px]">
                <div class="rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-subtle)] p-3.5 flex items-center justify-between gap-3">
                    <div>
                        <div class="text-[11px] font-medium text-[var(--text-muted)]">
                            {{ previewRow.type === 'in' ? 'Kas Masuk' : 'Kas Keluar' }}
                        </div>
                        <AccountingNumber
                            :value="previewRow.type === 'in' ? previewRow.amount : -previewRow.amount"
                            show-sign
                            negative-format="minus"
                            bold
                            :color-mode="previewRow.status === 'void' ? 'none' : previewRow.type === 'in' ? 'income' : 'expense'"
                            class="text-lg"
                        />
                    </div>
                    <Badge :variant="previewRow.status === 'posted' ? 'success' : 'danger'" size="sm" dot>
                        {{ previewRow.status === 'posted' ? 'Aktif' : 'Dibatalkan' }}
                    </Badge>
                </div>

                <div>
                    <div class="text-[11px] font-medium text-[var(--text-muted)]">Uraian</div>
                    <div class="font-medium text-[var(--text-primary)] mt-0.5">{{ previewRow.description }}</div>
                    <div v-if="previewRow.void_reason" class="mt-1.5 text-[12px] text-[var(--danger-fg)]">
                        Alasan pembatalan: {{ previewRow.void_reason }}
                    </div>
                </div>

                <dl class="grid grid-cols-2 gap-3 text-[12.5px] border-t border-[var(--border-subtle)] pt-3">
                    <div>
                        <dt class="text-[11px] text-[var(--text-muted)]">Akun Kas</dt>
                        <dd class="font-medium text-[var(--text-primary)]">{{ previewRow.account?.name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] text-[var(--text-muted)]">Kategori</dt>
                        <dd class="font-medium text-[var(--text-primary)]">{{ previewRow.category?.name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] text-[var(--text-muted)]">Sumber Dana</dt>
                        <dd class="font-medium text-[var(--text-primary)]">{{ previewRow.fund_source?.name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] text-[var(--text-muted)]">Pihak Terkait</dt>
                        <dd class="font-medium text-[var(--text-primary)]">{{ previewRow.counterparty || '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] text-[var(--text-muted)]">Saldo Berjalan</dt>
                        <dd class="font-semibold font-sans tabular-nums text-[var(--text-primary)]">
                            {{ previewRow.running_balance !== null ? formatRupiah(previewRow.running_balance) : '-' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[11px] text-[var(--text-muted)]">Dicatat oleh</dt>
                        <dd class="font-medium text-[var(--text-primary)]">{{ previewRow.creator_name || '-' }}</dd>
                    </div>
                </dl>

                <div v-if="previewImageAttachments.length > 0" class="space-y-2 border-t border-[var(--border-subtle)] pt-3">
                    <div class="text-[12px] font-semibold text-[var(--text-primary)]">Foto Bukti ({{ previewImageAttachments.length }})</div>
                    <ReceiptPhotoViewer :attachments="previewImageAttachments" />
                </div>

                <div v-if="previewPdfAttachments.length > 0" class="space-y-2 border-t border-[var(--border-subtle)] pt-3">
                    <div class="text-[12px] font-semibold text-[var(--text-primary)]">Dokumen PDF ({{ previewPdfAttachments.length }})</div>
                    <div
                        v-for="pdf in previewPdfAttachments"
                        :key="pdf.id"
                        class="flex items-center justify-between gap-2 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-subtle)] px-3 py-2 text-[12px]"
                    >
                        <span class="inline-flex items-center gap-2 min-w-0">
                            <FileText class="w-4 h-4 text-[var(--text-secondary)] shrink-0" aria-hidden="true" />
                            <span class="truncate">{{ pdf.original_name }}</span>
                        </span>
                        <a :href="pdf.url" target="_blank" rel="noopener" class="text-[var(--link-fg)] font-medium hover:underline shrink-0">
                            Buka
                        </a>
                    </div>
                </div>

                <div
                    v-if="previewImageAttachments.length === 0 && previewPdfAttachments.length === 0"
                    class="rounded-[var(--radius-sm)] border border-dashed border-[var(--border-default)] p-3 text-center text-[12px] text-[var(--text-muted)]"
                >
                    Belum ada lampiran bukti pada transaksi ini.
                </div>
            </div>

            <template #footer>
                <div class="w-full flex flex-wrap items-center justify-end gap-2">
                    <Button variant="secondary" size="sm" @click="previewRow = null">Tutup</Button>
                    <Link
                        v-if="previewRow && isBendahara && previewRow.status === 'posted' && !ledger.is_period_closed && !previewRow.is_transfer"
                        :href="`/transactions/${previewRow.id}/edit`"
                    >
                        <Button variant="secondary" size="sm">
                            <template #icon-left>
                                <Pencil class="w-3.5 h-3.5" aria-hidden="true" />
                            </template>
                            Ubah
                        </Button>
                    </Link>
                    <Link v-if="previewRow" :href="`/transactions/${previewRow.id}`">
                        <Button variant="primary" size="sm">
                            <template #icon-left>
                                <ExternalLink class="w-3.5 h-3.5" aria-hidden="true" />
                            </template>
                            Halaman Detail
                        </Button>
                    </Link>
                </div>
            </template>
        </Drawer>
    </AppLayout>
</template>
