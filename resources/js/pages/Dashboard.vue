<script setup lang="ts">
import PeriodAccountFilterBar from '@/components/ledger/PeriodAccountFilterBar.vue';
import {
    AccountingNumber,
    Badge,
    Button,
    DataTable,
    DonutChart,
    GroupedBarChart,
    StatCard,
    Tabs,
    UiProgress,
    type DataTableColumn,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AccountOption, LedgerRow, SharedData } from '@/types';
import { formatDateId, formatPeriodLabel, formatRupiah, formatRupiahCompact } from '@/utils/format';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ArrowLeftRight, ArrowRight, Plus, ScanLine } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface AccountBalanceRow {
    id: number;
    name: string;
    type: 'bank' | 'cash';
    is_active: boolean;
    opening_date: string;
    opening_balance: number;
    period_in: number;
    period_out: number;
    closing_balance: number;
}

interface CashflowBucket {
    label: string;
    short_label?: string;
    period?: string;
    total_in: number;
    total_out: number;
}

interface TopExpenseCategory {
    category_name: string;
    total: number;
    count: number;
    share_pct: number;
}

interface FundSourceSummaryItem {
    name: string;
    total_in: number;
    total_out: number;
    net_flow: number;
}

interface PeriodComparison {
    prev_period: string;
    prev_period_label: string;
    prev_total_in: number;
    prev_total_out: number;
    prev_closing_balance: number;
    in_diff: number;
    out_diff: number;
    balance_diff: number;
    in_change_pct: number | null;
    out_change_pct: number | null;
    balance_change_pct: number | null;
}

interface BudgetOverview {
    period_key: string;
    period_label: string;
    total_budget: number;
    total_realized: number;
    overall_pct: number;
    warning_count: number;
    exceeded_count: number;
    ok_count: number;
    rows_count: number;
}

const props = defineProps<{
    summary: {
        period: string;
        account_id: number | null;
        is_period_closed: boolean;
        opening_balance: number;
        total_in: number;
        total_out: number;
        closing_balance: number;
        posted_count: number;
        void_count: number;
        comparison?: PeriodComparison;
        top_expense_categories?: TopExpenseCategory[];
        fund_source_summary?: FundSourceSummaryItem[];
        weekly_cashflow: CashflowBucket[];
        monthly_cashflow: CashflowBucket[];
        sparklines?: {
            in: number[];
            out: number[];
            balance: number[];
        };
        cash_health?: {
            status: 'healthy' | 'watch' | 'critical';
            runway_months: number | null;
            avg_monthly_expense: number;
            months_sampled: number;
        };
        recent_transactions: LedgerRow[];
        account_balances: AccountBalanceRow[];
    };
    budgetOverview?: BudgetOverview;
    accounts: AccountOption[];
    filters: {
        period: string;
        account_id: number | null;
    };
}>();

const page = usePage<SharedData>();
const isBendahara = computed(() => page.props.auth.user?.role === 'bendahara' || page.props.auth.user?.role === 'admin');
const isNavigating = ref(false);

function formatTrendLabel(pct: number | null | undefined, prevLabel?: string): string | undefined {
    if (pct === null || pct === undefined || !prevLabel) return undefined;
    if (pct === 0) return `Sama dengan ${prevLabel}`;
    return `dari ${prevLabel}`;
}

const topCategories = computed(() => props.summary.top_expense_categories ?? []);
const categoryDonutItems = computed(() =>
    topCategories.value.map((cat) => ({
        label: cat.category_name,
        value: cat.total,
        sublabel: `${cat.count} transaksi`,
    })),
);
const fundSourceSummary = computed(() => props.summary.fund_source_summary ?? []);
const maxFundFlow = computed(() =>
    Math.max(
        ...fundSourceSummary.value.flatMap((s) => [s.total_in, s.total_out]),
        1,
    ),
);
const accountComposition = computed(() => {
    let bank = 0;
    let cash = 0;
    for (const acc of props.summary.account_balances) {
        if (acc.closing_balance <= 0) continue;
        if (acc.type === 'bank') bank += acc.closing_balance;
        else cash += acc.closing_balance;
    }
    return [
        { label: 'Rekening Bank', value: bank, color: '#266df0' },
        { label: 'Kas Tunai', value: cash, color: '#10b981' },
    ];
});
const bankCashTotal = computed(() =>
    accountComposition.value.reduce((sum, item) => sum + item.value, 0),
);
const cashHealthMeta = computed(() => {
    const ch = props.summary.cash_health;
    if (!ch) return null;

    const runwayText = ch.runway_months !== null
        ? ch.runway_months.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 1 })
        : null;

    if (ch.status === 'critical') {
        return {
            status: ch.status,
            badge: 'Menipis',
            variant: 'danger' as const,
            message: props.summary.closing_balance <= 0
                ? 'Saldo kas berada di posisi nol atau negatif. Segera periksa catatan kas masuk dan pengeluaran.'
                : `Saldo saat ini hanya cukup untuk sekitar ${runwayText} bulan pengeluaran rutin.`,
            markerPct: ch.runway_months !== null ? Math.min(16, Math.max(2, (ch.runway_months / 6) * 100)) : 2,
            avgExpense: ch.avg_monthly_expense,
            monthsSampled: ch.months_sampled,
            runwayText,
        };
    }

    if (ch.status === 'watch') {
        return {
            status: ch.status,
            badge: 'Perlu Perhatian',
            variant: 'warning' as const,
            message: `Saldo saat ini diperkirakan cukup untuk sekitar ${runwayText} bulan pengeluaran rutin.`,
            markerPct: ch.runway_months !== null ? Math.min(49, Math.max(17, (ch.runway_months / 6) * 100)) : 33,
            avgExpense: ch.avg_monthly_expense,
            monthsSampled: ch.months_sampled,
            runwayText,
        };
    }

    return {
        status: ch.status,
        badge: 'Sehat',
        variant: 'success' as const,
        message: runwayText !== null
            ? `Saldo saat ini diperkirakan cukup untuk sekitar ${runwayText} bulan pengeluaran rutin.`
            : 'Saldo dalam posisi positif dan belum ada beban pengeluaran rutin tercatat.',
        markerPct: ch.runway_months !== null ? Math.min(98, Math.max(51, (ch.runway_months / 6) * 100)) : 95,
        avgExpense: ch.avg_monthly_expense,
        monthsSampled: ch.months_sampled,
        runwayText,
    };
});

const budgetTone = computed<'success' | 'warning' | 'danger'>(() => {
    const ov = props.budgetOverview;
    if (!ov) return 'success';
    if (ov.exceeded_count > 0 || ov.overall_pct >= 100) return 'danger';
    if (ov.warning_count > 0 || ov.overall_pct >= 80) return 'warning';
    return 'success';
});
const chartMode = ref<'weekly' | 'monthly'>('weekly');
const chartModeTabs = [
    { key: 'weekly', label: 'Mingguan' },
    { key: 'monthly', label: '6 Bulan' },
];

const recentColumns: DataTableColumn[] = [
    { key: 'trx_date', label: 'Tanggal' },
    { key: 'reference_no', label: 'No. Bukti' },
    { key: 'description', label: 'Uraian' },
    { key: 'account', label: 'Akun' },
    { key: 'fund_source', label: 'Sumber Dana' },
    { key: 'amount', label: 'Nominal', align: 'right' },
    { key: 'running_balance', label: 'Saldo Berjalan', align: 'right' },
];

const recentRows = computed(() => props.summary.recent_transactions as unknown as Record<string, unknown>[]);
const asLedgerRow = (row: Record<string, unknown>) => row as unknown as LedgerRow;

function recentRowClass(row: Record<string, unknown>): string {
    return asLedgerRow(row).status === 'void' ? 'opacity-60 line-through text-[var(--text-muted)]' : '';
}

const chartData = computed(() =>
    chartMode.value === 'weekly' ? props.summary.weekly_cashflow : props.summary.monthly_cashflow,
);

const cashflowCategories = computed(() => chartData.value.map((item) => item.short_label ?? item.label));
const cashflowSeries = computed(() => [
    { name: 'Kas Masuk', data: chartData.value.map((item) => item.total_in), color: '#10b981' },
    { name: 'Kas Keluar', data: chartData.value.map((item) => item.total_out), color: '#f43f5e' },
]);

function applyFilters(nextPeriod: string, nextAccountId: number | null) {
    const query: Record<string, string | number> = { period: nextPeriod };
    if (nextAccountId !== null) query.account_id = nextAccountId;
    router.get('/dashboard', query, {
        preserveState: true,
        preserveScroll: true,
        onStart: () => { isNavigating.value = true; },
        onFinish: () => { isNavigating.value = false; },
    });
}
</script>

<template>
    <Head title="Dashboard · Buku Kas Sekolah" />

    <AppLayout
        title="Dashboard"
        icon="dashboard"
        :breadcrumbs="[{ label: 'Dashboard' }]"
    >
        <PeriodAccountFilterBar
            :period="filters.period"
            :account-id="filters.account_id"
            :accounts="accounts"
            :is-period-closed="summary.is_period_closed"
            @update:period="(p) => applyFilters(p, filters.account_id)"
            @update:account-id="(a) => applyFilters(filters.period, a)"
        />

        <div
            class="p-4 md:p-5 space-y-5 transition-opacity duration-150"
            :class="isNavigating ? 'opacity-60 pointer-events-none' : ''"
        >
            <!-- Page Header & Action Bar (CTA utama berada di dalam konten) -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-[16px] font-semibold text-[var(--text-primary)]">
                        Ringkasan Kas · {{ formatPeriodLabel(summary.period) }}
                    </h1>
                    <p class="text-[12px] text-[var(--text-secondary)]">
                        Seluruh angka dihitung langsung dari Buku Kas ({{ summary.posted_count }} transaksi aktif<span v-if="summary.void_count > 0">, {{ summary.void_count }} batal</span>).
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Link :href="`/buku-kas?period=${summary.period}${summary.account_id ? `&account_id=${summary.account_id}` : ''}`">
                        <Button variant="ghost" size="sm">
                            Lihat Buku Kas
                            <template #icon-right>
                                <ArrowRight class="w-3.5 h-3.5" aria-hidden="true" />
                            </template>
                        </Button>
                    </Link>
                    <Link v-if="isBendahara" href="/transfers/create">
                        <Button variant="secondary" size="sm">
                            <template #icon-left>
                                <ArrowLeftRight class="w-3.5 h-3.5" aria-hidden="true" />
                            </template>
                            Transfer
                        </Button>
                    </Link>
                    <Link v-if="isBendahara" href="/scans/create">
                        <Button variant="secondary" size="sm">
                            <template #icon-left>
                                <ScanLine class="w-3.5 h-3.5" aria-hidden="true" />
                            </template>
                            Pindai Kuitansi
                        </Button>
                    </Link>
                    <Link v-if="isBendahara" href="/transactions/create">
                        <Button variant="primary" size="sm">
                            <template #icon-left>
                                <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                            </template>
                            Tambah Transaksi
                        </Button>
                    </Link>
                </div>
            </div>

            <!-- 4 Kartu KPI dengan Tren Bulan Lalu, Sparkline 6 Bulan & Dual-Icon Sticker -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                <StatCard
                    title="Saldo Akhir"
                    :value="formatRupiah(summary.closing_balance)"
                    :numeric-value="summary.closing_balance"
                    :format-numeric="formatRupiah"
                    :trend="summary.comparison?.balance_change_pct ?? undefined"
                    :trend-label="formatTrendLabel(summary.comparison?.balance_change_pct, summary.comparison?.prev_period_label)"
                    :sparkline="summary.sparklines?.balance"
                    :tone="summary.closing_balance < 0 ? 'danger' : 'brand'"
                    sticker="wallet"
                />
                <StatCard
                    title="Saldo Awal Periode"
                    :value="formatRupiah(summary.opening_balance)"
                    :numeric-value="summary.opening_balance"
                    :format-numeric="formatRupiah"
                    tone="neutral"
                    sticker="safe"
                />
                <StatCard
                    title="Kas Masuk"
                    :value="formatRupiah(summary.total_in)"
                    :numeric-value="summary.total_in"
                    :format-numeric="formatRupiah"
                    :trend="summary.comparison?.in_change_pct ?? undefined"
                    :trend-label="formatTrendLabel(summary.comparison?.in_change_pct, summary.comparison?.prev_period_label)"
                    :sparkline="summary.sparklines?.in"
                    tone="success"
                    sticker="plus-circle"
                />
                <StatCard
                    title="Kas Keluar"
                    :value="formatRupiah(summary.total_out)"
                    :numeric-value="summary.total_out"
                    :format-numeric="formatRupiah"
                    :trend="summary.comparison?.out_change_pct ?? undefined"
                    :trend-label="formatTrendLabel(summary.comparison?.out_change_pct, summary.comparison?.prev_period_label)"
                    :sparkline="summary.sparklines?.out"
                    invert-trend
                    tone="danger"
                    sticker="minus-circle"
                />
            </div>

            <!-- Indikator Kesehatan Kas / Estimasi Ketahanan Saldo -->
            <section
                v-if="cashHealthMeta"
                class="border border-[var(--border-default)] rounded-[var(--radius-lg)] bg-[var(--bg-surface)] p-4 flex flex-col md:flex-row md:items-center justify-between gap-4"
            >
                <div class="space-y-1 min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">Kesehatan Kas &amp; Ketahanan Saldo</h2>
                        <Badge :variant="cashHealthMeta.variant" size="sm" dot>
                            {{ cashHealthMeta.badge }}
                        </Badge>
                    </div>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">
                        {{ cashHealthMeta.message }}
                    </p>
                    <p v-if="cashHealthMeta.avgExpense > 0" class="text-[11.5px] text-[var(--text-muted)] font-sans tabular-nums">
                        Rata-rata belanja bulanan ({{ cashHealthMeta.monthsSampled }} bulan):
                        <strong class="text-[var(--text-secondary)]">{{ formatRupiah(cashHealthMeta.avgExpense) }}</strong>
                    </p>
                </div>

                <div class="w-full md:w-[300px] shrink-0 space-y-1.5">
                    <div class="relative h-2.5 w-full rounded-full overflow-hidden flex">
                        <div class="w-[16.6%] bg-rose-500/80" title="Menipis (< 1 bulan)" />
                        <div class="w-[33.4%] bg-amber-400/85" title="Perlu Perhatian (1–3 bulan)" />
                        <div class="w-[50%] bg-emerald-500/85" title="Sehat (≥ 3 bulan)" />
                        <span
                            class="absolute top-1/2 -translate-y-1/2 -translate-x-1/2 w-3.5 h-3.5 rounded-full bg-white border-2 border-[var(--text-primary)] shadow-sm transition-all duration-300"
                            :style="{ left: `${cashHealthMeta.markerPct}%` }"
                            aria-hidden="true"
                        />
                    </div>
                    <div class="flex items-center justify-between text-[10.5px] text-[var(--text-muted)] font-sans tabular-nums">
                        <span>0 bln</span>
                        <span>1 bln</span>
                        <span>3 bln</span>
                        <span>6+ bln</span>
                    </div>
                </div>
            </section>

            <!-- Grid Grafik Arus Kas & Saldo per Akun -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <!-- Grafik Batang Arus Kas (Mingguan / 6 Bulan) -->
                <section class="lg:col-span-2 border border-[var(--border-default)] rounded-[var(--radius-lg)] bg-[var(--bg-surface)] p-4 flex flex-col gap-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-[13.5px] font-semibold">Grafik Arus Kas</h3>
                            <p class="text-[11.5px] text-[var(--text-muted)]">Arahkan kursor ke batang untuk melihat rincian masuk, keluar, dan selisih bersih.</p>
                        </div>
                        <Tabs
                            :model-value="chartMode"
                            variant="pills"
                            :items="chartModeTabs"
                            @update:model-value="(val) => (chartMode = val as 'weekly' | 'monthly')"
                        />
                    </div>

                    <GroupedBarChart
                        :categories="cashflowCategories"
                        :series="cashflowSeries"
                        :height="210"
                        :format-value="formatRupiah"
                        :format-axis="formatRupiahCompact"
                        show-net-diff
                        empty-text="Belum ada arus kas pada rentang waktu ini."
                    />
                </section>

                <!-- Saldo per Akun -->
                <section class="border border-[var(--border-default)] rounded-[var(--radius-lg)] bg-[var(--bg-surface)] overflow-hidden flex flex-col">
                    <div class="flex items-center justify-between px-4 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                        <h3 class="text-[13.5px] font-semibold">Saldo per Akun</h3>
                        <Link
                            v-if="isBendahara"
                            :href="route('settings.accounts.index')"
                            class="inline-flex items-center gap-1 text-[11.5px] font-medium text-[var(--link-fg)] hover:underline"
                        >
                            <span>Kelola</span>
                            <ArrowRight class="w-3 h-3" aria-hidden="true" />
                        </Link>
                    </div>
                    <div v-if="bankCashTotal > 0" class="px-4 py-2.5 border-b border-[var(--border-subtle)] space-y-1.5 bg-[var(--bg-surface)]">
                        <div class="h-2 w-full rounded-full overflow-hidden flex bg-[var(--bg-subtle)]">
                            <div
                                class="h-full bg-blue-500 transition-all duration-300"
                                :style="{ width: `${Math.round((accountComposition[0].value / bankCashTotal) * 100)}%` }"
                                :title="`Rekening Bank: ${formatRupiah(accountComposition[0].value)}`"
                            />
                            <div
                                class="h-full bg-emerald-500 transition-all duration-300"
                                :style="{ width: `${Math.round((accountComposition[1].value / bankCashTotal) * 100)}%` }"
                                :title="`Kas Tunai: ${formatRupiah(accountComposition[1].value)}`"
                            />
                        </div>
                        <div class="flex items-center justify-between text-[10.5px] text-[var(--text-secondary)] font-sans tabular-nums">
                            <span class="inline-flex items-center gap-1">
                                <span class="w-2 h-2 rounded-full bg-blue-500" aria-hidden="true" />
                                Bank {{ Math.round((accountComposition[0].value / bankCashTotal) * 100) }}%
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <span class="w-2 h-2 rounded-full bg-emerald-500" aria-hidden="true" />
                                Tunai {{ Math.round((accountComposition[1].value / bankCashTotal) * 100) }}%
                            </span>
                        </div>
                    </div>
                    <div class="divide-y divide-[var(--border-subtle)] flex-1">
                        <div
                            v-for="acc in summary.account_balances"
                            :key="acc.id"
                            class="px-4 py-3 hover:bg-[var(--bg-hover)] cursor-pointer transition"
                            @click="applyFilters(summary.period, summary.account_id === acc.id ? null : acc.id)"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-2 text-[13px] font-medium min-w-0">
                                    <span
                                        class="w-2 h-2 rounded-full shrink-0"
                                        :class="acc.type === 'bank' ? 'bg-blue-500' : 'bg-emerald-500'"
                                    />
                                    <span class="truncate">{{ acc.name }}</span>
                                </span>
                                <AccountingNumber
                                    :value="acc.closing_balance"
                                    negative-format="minus"
                                    bold
                                    :color-mode="acc.closing_balance < 0 ? 'expense' : 'none'"
                                    class="text-[13.5px] shrink-0"
                                />
                            </div>
                            <div class="mt-1 flex items-center justify-between text-[11px] text-[var(--text-muted)] font-sans tabular-nums">
                                <span>{{ acc.type === 'bank' ? 'Rekening' : 'Kas Tunai' }}</span>
                                <span>+{{ formatRupiah(acc.period_in) }} / -{{ formatRupiah(acc.period_out) }}</span>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Ringkasan Kategori Pengeluaran & Arus per Sumber Dana -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <section class="border border-[var(--border-default)] rounded-[var(--radius-lg)] bg-[var(--bg-surface)] p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-[13.5px] font-semibold">Pengeluaran Terbesar per Kategori</h3>
                            <p class="text-[11.5px] text-[var(--text-muted)]">Porsi belanja aktif selama periode ini.</p>
                        </div>
                        <Link
                            :href="`/kas-keluar?period=${summary.period}${summary.account_id ? `&account_id=${summary.account_id}` : ''}`"
                            class="text-[11.5px] font-medium text-[var(--link-fg)] hover:underline whitespace-nowrap"
                        >
                            Rincian
                        </Link>
                    </div>

                    <DonutChart
                        :items="categoryDonutItems"
                        center-label="Total Keluar"
                        :format-value="formatRupiah"
                        :size="168"
                        :thickness="24"
                        empty-text="Belum ada pengeluaran aktif pada periode ini."
                    />
                </section>

                <section class="border border-[var(--border-default)] rounded-[var(--radius-lg)] bg-[var(--bg-surface)] overflow-hidden flex flex-col">
                    <div class="flex items-center justify-between px-4 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                        <div>
                            <h3 class="text-[13.5px] font-semibold">Arus Dana per Sumber</h3>
                            <p class="text-[11.5px] text-[var(--text-muted)]">Perbandingan masuk dan keluar periode ini.</p>
                        </div>
                        <Link
                            :href="`/laporan/bulanan?period=${summary.period}`"
                            class="text-[11.5px] font-medium text-[var(--link-fg)] hover:underline whitespace-nowrap"
                        >
                            Laporan
                        </Link>
                    </div>

                    <div v-if="fundSourceSummary.length === 0" class="py-8 px-4 text-center text-[12.5px] text-[var(--text-muted)]">
                        Belum ada pergerakan sumber dana pada periode ini.
                    </div>
                    <div v-else class="divide-y divide-[var(--border-subtle)] flex-1">
                        <div
                            v-for="src in fundSourceSummary"
                            :key="src.name"
                            class="px-4 py-3 space-y-2 text-[12.5px]"
                        >
                            <div class="flex items-center justify-between gap-3">
                                <div class="font-medium text-[var(--text-primary)] truncate">{{ src.name }}</div>
                                <AccountingNumber
                                    :value="src.net_flow"
                                    show-sign
                                    negative-format="minus"
                                    bold
                                    :color-mode="src.net_flow > 0 ? 'income' : src.net_flow < 0 ? 'expense' : 'none'"
                                    class="shrink-0"
                                />
                            </div>
                            <div class="space-y-1 text-[11px] font-sans tabular-nums">
                                <div class="flex items-center gap-2">
                                    <span class="w-12 text-[var(--in-fg)] shrink-0">Masuk</span>
                                    <div class="flex-1 h-1.5 rounded-full bg-[var(--bg-subtle)] overflow-hidden">
                                        <div
                                            class="h-full rounded-full bg-emerald-500"
                                            :style="{ width: `${src.total_in > 0 ? Math.max(4, Math.round((src.total_in / maxFundFlow) * 100)) : 0}%` }"
                                        />
                                    </div>
                                    <span class="w-24 text-right text-[var(--text-secondary)] shrink-0">{{ formatRupiah(src.total_in) }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="w-12 text-[var(--out-fg)] shrink-0">Keluar</span>
                                    <div class="flex-1 h-1.5 rounded-full bg-[var(--bg-subtle)] overflow-hidden">
                                        <div
                                            class="h-full rounded-full bg-rose-500"
                                            :style="{ width: `${src.total_out > 0 ? Math.max(4, Math.round((src.total_out / maxFundFlow) * 100)) : 0}%` }"
                                        />
                                    </div>
                                    <span class="w-24 text-right text-[var(--text-secondary)] shrink-0">{{ formatRupiah(src.total_out) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Kartu Ringkas Pemantauan Anggaran Bulan Ini -->
            <section
                v-if="budgetOverview && budgetOverview.rows_count > 0"
                class="border border-[var(--border-default)] rounded-[var(--radius-lg)] bg-[var(--bg-surface)] p-4 space-y-3"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-[13.5px] font-semibold">Pemantauan Anggaran · {{ budgetOverview.period_label }}</h3>
                        <p class="text-[11.5px] text-[var(--text-muted)] font-sans tabular-nums">
                            Terpakai {{ formatRupiah(budgetOverview.total_realized) }} dari pagu {{ formatRupiah(budgetOverview.total_budget) }} ({{ budgetOverview.overall_pct }}%)
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-[12px]">
                        <span class="inline-flex items-center gap-1.5 text-[var(--in-fg)] font-sans tabular-nums">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500" aria-hidden="true" />
                            {{ budgetOverview.ok_count }} aman
                        </span>
                        <span v-if="budgetOverview.warning_count > 0" class="inline-flex items-center gap-1.5 text-[var(--warn-fg)] font-sans tabular-nums">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500" aria-hidden="true" />
                            {{ budgetOverview.warning_count }} mendekati batas
                        </span>
                        <span v-if="budgetOverview.exceeded_count > 0" class="inline-flex items-center gap-1.5 text-[var(--danger-fg)] font-sans tabular-nums font-medium">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500" aria-hidden="true" />
                            {{ budgetOverview.exceeded_count }} terlampaui
                        </span>
                        <Link :href="`/anggaran?period_type=monthly&period_key=${budgetOverview.period_key}`">
                            <Button variant="secondary" size="xs">Lihat Anggaran</Button>
                        </Link>
                    </div>
                </div>
                <UiProgress :value="budgetOverview.overall_pct" :variant="budgetTone" show-actual-value :max-decimals="1" />
            </section>

            <!-- Transaksi Terbaru Periode -->
            <section class="border border-[var(--border-default)] rounded-[var(--radius-lg)] overflow-hidden bg-[var(--bg-canvas)]">
                <div class="flex items-center justify-between px-4 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                    <h3 class="text-[13.5px] font-semibold">Transaksi Terbaru Periode Ini</h3>
                    <Link
                        :href="`/buku-kas?period=${summary.period}${summary.account_id ? `&account_id=${summary.account_id}` : ''}`"
                        class="inline-flex items-center gap-1 text-[12px] font-medium text-[var(--link-fg)] hover:underline"
                    >
                        <span>Semua transaksi</span>
                        <ArrowRight class="w-3.5 h-3.5" aria-hidden="true" />
                    </Link>
                </div>

                <DataTable
                    :columns="recentColumns"
                    :rows="recentRows"
                    row-key="id"
                    :searchable="false"
                    :row-class="recentRowClass"
                    empty-title="Belum ada transaksi pada periode ini"
                    empty-description="Catat kas masuk atau kas keluar untuk mulai memantau saldo berjalan."
                    empty-sticker="empty-folder"
                    class="!border-0 !rounded-none"
                >
                    <template v-if="isBendahara" #empty>
                        <Link href="/transactions/create">
                            <Button variant="primary" size="sm">
                                <template #icon-left>
                                    <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                                </template>
                                Tambah Transaksi
                            </Button>
                        </Link>
                    </template>

                    <template #cell-trx_date="{ row }">
                        <span class="font-sans tabular-nums whitespace-nowrap">{{ formatDateId(asLedgerRow(row).trx_date) }}</span>
                    </template>

                    <template #cell-reference_no="{ row }">
                        <Link :href="`/transactions/${asLedgerRow(row).id}`" class="font-sans tabular-nums text-[12px] font-medium whitespace-nowrap text-[var(--link-fg)] hover:underline">
                            {{ asLedgerRow(row).reference_no || `#${asLedgerRow(row).id}` }}
                        </Link>
                    </template>

                    <template #cell-description="{ row }">
                        <div class="flex flex-wrap items-center gap-1.5 min-w-[200px]">
                            <Link :href="`/transactions/${asLedgerRow(row).id}`" class="hover:underline font-medium">
                                {{ asLedgerRow(row).description }}
                            </Link>
                            <Badge v-if="asLedgerRow(row).is_transfer" variant="info" size="sm">
                                Transfer
                            </Badge>
                        </div>
                    </template>

                    <template #cell-account="{ row }">
                        <span class="whitespace-nowrap text-[var(--text-secondary)]">{{ asLedgerRow(row).account?.name ?? '-' }}</span>
                    </template>

                    <template #cell-fund_source="{ row }">
                        <span
                            v-if="asLedgerRow(row).fund_source"
                            class="inline-flex items-center gap-1.5 whitespace-nowrap text-[12px] text-[var(--text-secondary)]"
                        >
                            <span class="w-1.5 h-1.5 rounded-full bg-[var(--border-strong)] shrink-0" aria-hidden="true" />
                            <span>{{ asLedgerRow(row).fund_source!.name }}</span>
                        </span>
                    </template>

                    <template #cell-amount="{ row }">
                        <AccountingNumber
                            :value="asLedgerRow(row).type === 'in' ? asLedgerRow(row).amount : -asLedgerRow(row).amount"
                            negative-format="minus"
                            show-sign
                            bold
                            :color-mode="asLedgerRow(row).status === 'void' ? 'none' : asLedgerRow(row).type === 'in' ? 'income' : 'expense'"
                            class="w-full"
                        />
                    </template>

                    <template #cell-running_balance="{ row }">
                        <AccountingNumber
                            :value="asLedgerRow(row).running_balance"
                            negative-format="minus"
                            bold
                            class="w-full"
                        />
                    </template>
                </DataTable>
            </section>
        </div>
    </AppLayout>
</template>
