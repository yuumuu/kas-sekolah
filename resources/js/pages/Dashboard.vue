<script setup lang="ts">
import AppIcon from '@/components/AppIcon.vue';
import PeriodAccountFilterBar from '@/components/ledger/PeriodAccountFilterBar.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AccountOption, LedgerRow, SharedData } from '@/types';
import { formatDateId, formatPeriodLabel, formatRupiah } from '@/utils/format';
import { getFundSourcePillClass } from '@/utils/transactionRules';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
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
        weekly_cashflow: CashflowBucket[];
        monthly_cashflow: CashflowBucket[];
        recent_transactions: LedgerRow[];
        account_balances: AccountBalanceRow[];
    };
    accounts: AccountOption[];
    filters: {
        period: string;
        account_id: number | null;
    };
}>();

const page = usePage<SharedData>();
const isBendahara = computed(() => page.props.auth.user?.role === 'bendahara');
const chartMode = ref<'weekly' | 'monthly'>('weekly');

const chartData = computed(() =>
    chartMode.value === 'weekly' ? props.summary.weekly_cashflow : props.summary.monthly_cashflow,
);

const maxChartValue = computed(() => {
    let max = 0;
    for (const item of chartData.value) {
        if (item.total_in > max) max = item.total_in;
        if (item.total_out > max) max = item.total_out;
    }
    return max > 0 ? max : 1;
});

function barHeightPct(value: number): string {
    if (value <= 0) return '0%';
    return `${Math.max(4, Math.round((value / maxChartValue.value) * 100))}%`;
}

function applyFilters(nextPeriod: string, nextAccountId: number | null) {
    const query: Record<string, string | number> = { period: nextPeriod };
    if (nextAccountId !== null) query.account_id = nextAccountId;
    router.get('/dashboard', query, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <Head title="Dashboard — Buku Kas Sekolah" />

    <AppLayout title="Dashboard" icon="dashboard">
        <template #header-actions>
            <Link
                v-if="isBendahara"
                href="/transactions/create"
                class="attio-btn-primary text-[12px] min-h-[28px] py-0.5 px-2.5"
            >
                + Tambah Transaksi
            </Link>
        </template>

        <PeriodAccountFilterBar
            :period="filters.period"
            :account-id="filters.account_id"
            :accounts="accounts"
            :is-period-closed="summary.is_period_closed"
            @update:period="(p) => applyFilters(p, filters.account_id)"
            @update:account-id="(a) => applyFilters(filters.period, a)"
        />

        <div class="p-4 md:p-5 space-y-5">
            <!-- Baris judul & info ringkas -->
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-[15px] font-semibold text-[var(--text-primary)]">
                        Ringkasan Kas — {{ formatPeriodLabel(summary.period) }}
                    </h2>
                    <p class="text-[12px] text-[var(--text-secondary)]">
                        Seluruh angka dihitung tunggal oleh LedgerService dan identik dengan Buku Kas ({{ summary.posted_count }} transaksi aktif<span v-if="summary.void_count > 0">, {{ summary.void_count }} batal</span>).
                    </p>
                </div>
                <Link
                    :href="`/buku-kas?period=${summary.period}${summary.account_id ? `&account_id=${summary.account_id}` : ''}`"
                    class="attio-btn-secondary text-[12px]"
                >
                    Lihat Buku Kas →
                </Link>
            </div>

            <!-- 4 Kartu KPI Hairline ala Attio (FR-LED-03) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 border border-[var(--border-default)] rounded-lg bg-[var(--bg-surface)] overflow-hidden">
                <div class="p-4 border-b sm:border-r lg:border-b-0 border-[var(--border-default)]">
                    <div class="flex items-center justify-between text-[12px] text-[var(--text-secondary)]">
                        <span>Saldo Akhir</span>
                        <AppIcon name="wallet" :size="20" />
                    </div>
                    <div
                        class="mt-2 text-[22px] font-semibold tabular-nums tracking-tight"
                        :class="summary.closing_balance < 0 ? 'text-[var(--danger-fg)]' : 'text-[var(--text-primary)]'"
                    >
                        {{ formatRupiah(summary.closing_balance) }}
                    </div>
                </div>

                <div class="p-4 border-b lg:border-r lg:border-b-0 border-[var(--border-default)]">
                    <div class="flex items-center justify-between text-[12px] text-[var(--text-secondary)]">
                        <span>Saldo Awal Periode</span>
                        <AppIcon name="safe" :size="20" />
                    </div>
                    <div class="mt-2 text-[22px] font-semibold tabular-nums tracking-tight text-[var(--text-primary)]">
                        {{ formatRupiah(summary.opening_balance) }}
                    </div>
                </div>

                <div class="p-4 border-b sm:border-b-0 sm:border-r border-[var(--border-default)]">
                    <div class="flex items-center justify-between text-[12px] text-[var(--text-secondary)]">
                        <span>Kas Masuk</span>
                        <AppIcon name="plus-circle" :size="20" />
                    </div>
                    <div class="mt-2 text-[22px] font-semibold tabular-nums tracking-tight text-[var(--in-fg)]">
                        {{ formatRupiah(summary.total_in) }}
                    </div>
                </div>

                <div class="p-4">
                    <div class="flex items-center justify-between text-[12px] text-[var(--text-secondary)]">
                        <span>Kas Keluar</span>
                        <AppIcon name="minus-circle" :size="20" />
                    </div>
                    <div class="mt-2 text-[22px] font-semibold tabular-nums tracking-tight text-[var(--out-fg)]">
                        {{ formatRupiah(summary.total_out) }}
                    </div>
                </div>
            </div>

            <!-- Grid Grafik Arus Kas & Saldo per Akun -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <!-- Grafik Batang Arus Kas (Mingguan / 6 Bulan) -->
                <section class="lg:col-span-2 border border-[var(--border-default)] rounded-lg bg-[var(--bg-surface)] p-4 flex flex-col gap-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-[13.5px] font-semibold">Grafik Arus Kas</h3>
                            <p class="text-[11.5px] text-[var(--text-muted)]">Perbandingan penerimaan dan pengeluaran aktif (tanpa transaksi void).</p>
                        </div>
                        <div class="inline-flex rounded-md border border-[var(--border-default)] bg-[var(--bg-subtle)] p-0.5 text-[11.5px]">
                            <button
                                type="button"
                                class="px-2.5 py-1 rounded font-medium transition"
                                :class="chartMode === 'weekly' ? 'bg-[var(--bg-surface)] text-[var(--text-primary)] shadow-sm' : 'text-[var(--text-secondary)]'"
                                @click="chartMode = 'weekly'"
                            >
                                Mingguan
                            </button>
                            <button
                                type="button"
                                class="px-2.5 py-1 rounded font-medium transition"
                                :class="chartMode === 'monthly' ? 'bg-[var(--bg-surface)] text-[var(--text-primary)] shadow-sm' : 'text-[var(--text-secondary)]'"
                                @click="chartMode = 'monthly'"
                            >
                                6 Bulan
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center gap-4 text-[11.5px] text-[var(--text-secondary)]">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-sm bg-emerald-500"></span> Kas Masuk
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-sm bg-rose-500"></span> Kas Keluar
                        </span>
                    </div>

                    <div class="h-[196px] flex items-end gap-3 pt-4 border-b border-[var(--border-subtle)] px-2">
                        <div
                            v-for="(item, idx) in chartData"
                            :key="idx"
                            class="flex-1 h-full flex flex-col justify-end items-center gap-2 min-w-0"
                        >
                            <div class="w-full h-[160px] flex items-end justify-center gap-1.5">
                                <div
                                    class="w-4 sm:w-6 rounded-t bg-emerald-500/85 hover:bg-emerald-500 transition-all"
                                    :style="{ height: barHeightPct(item.total_in) }"
                                    :title="`Masuk ${item.label}: ${formatRupiah(item.total_in)}`"
                                />
                                <div
                                    class="w-4 sm:w-6 rounded-t bg-rose-500/85 hover:bg-rose-500 transition-all"
                                    :style="{ height: barHeightPct(item.total_out) }"
                                    :title="`Keluar ${item.label}: ${formatRupiah(item.total_out)}`"
                                />
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-2 px-2 text-center" :style="{ gridTemplateColumns: `repeat(${chartData.length}, minmax(0, 1fr))` }">
                        <div v-for="(item, idx) in chartData" :key="idx" class="min-w-0">
                            <div class="text-[11.5px] font-medium text-[var(--text-primary)] truncate">
                                {{ item.short_label ?? item.label }}
                            </div>
                            <div class="text-[10.5px] text-[var(--in-fg)] tabular-nums truncate">
                                +{{ formatRupiah(item.total_in) }}
                            </div>
                            <div class="text-[10.5px] text-[var(--out-fg)] tabular-nums truncate">
                                -{{ formatRupiah(item.total_out) }}
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Saldo per Akun -->
                <section class="border border-[var(--border-default)] rounded-lg bg-[var(--bg-surface)] overflow-hidden flex flex-col">
                    <div class="flex items-center justify-between px-4 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                        <h3 class="text-[13.5px] font-semibold">Saldo per Akun</h3>
                        <Link
                            v-if="isBendahara"
                            :href="route('settings.accounts.index')"
                            class="text-[11.5px] font-medium text-[var(--link-fg)] hover:underline"
                        >
                            Kelola →
                        </Link>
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
                                <span
                                    class="text-[13.5px] font-semibold tabular-nums shrink-0"
                                    :class="acc.closing_balance < 0 ? 'text-[var(--danger-fg)]' : 'text-[var(--text-primary)]'"
                                >
                                    {{ formatRupiah(acc.closing_balance) }}
                                </span>
                            </div>
                            <div class="mt-1 flex items-center justify-between text-[11px] text-[var(--text-muted)] tabular-nums">
                                <span>{{ acc.type === 'bank' ? 'Rekening' : 'Kas Tunai' }}</span>
                                <span>+{{ formatRupiah(acc.period_in) }} / -{{ formatRupiah(acc.period_out) }}</span>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Transaksi Terbaru Periode -->
            <section class="border border-[var(--border-default)] rounded-lg overflow-hidden bg-[var(--bg-canvas)]">
                <div class="flex items-center justify-between px-4 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                    <h3 class="text-[13.5px] font-semibold">Transaksi Terbaru Periode Ini</h3>
                    <Link
                        :href="`/buku-kas?period=${summary.period}${summary.account_id ? `&account_id=${summary.account_id}` : ''}`"
                        class="text-[12px] font-medium text-[var(--link-fg)] hover:underline"
                    >
                        Semua transaksi →
                    </Link>
                </div>

                <div v-if="summary.recent_transactions.length === 0" class="py-10 px-4 text-center flex flex-col items-center gap-2">
                    <AppIcon name="empty-folder" :size="56" />
                    <div class="text-[13.5px] font-semibold">Belum ada transaksi pada periode ini</div>
                    <p class="text-[12px] text-[var(--text-secondary)]">Catat kas masuk atau kas keluar untuk mulai memantau saldo berjalan.</p>
                    <Link v-if="isBendahara" href="/transactions/create" class="attio-btn-primary mt-1">+ Tambah Transaksi</Link>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="attio-grid">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>No. Bukti</th>
                                <th>Uraian</th>
                                <th>Akun</th>
                                <th>Sumber Dana</th>
                                <th class="text-right">Nominal</th>
                                <th class="text-right">Saldo Berjalan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in summary.recent_transactions"
                                :key="row.id"
                                :class="row.status === 'void' ? 'opacity-60 line-through text-[var(--text-muted)]' : ''"
                            >
                                <td class="tabular-nums whitespace-nowrap">{{ formatDateId(row.trx_date) }}</td>
                                <td class="font-mono text-[12px] whitespace-nowrap">
                                    <Link :href="`/transactions/${row.id}`" class="text-[var(--link-fg)] hover:underline">
                                        {{ row.reference_no || `#${row.id}` }}
                                    </Link>
                                </td>
                                <td class="min-w-[200px]">
                                    <Link :href="`/transactions/${row.id}`" class="hover:underline font-medium">
                                        {{ row.description }}
                                    </Link>
                                </td>
                                <td class="whitespace-nowrap text-[var(--text-secondary)]">{{ row.account?.name ?? '—' }}</td>
                                <td class="whitespace-nowrap">
                                    <span
                                        v-if="row.fund_source"
                                        class="inline-flex items-center rounded-md border px-1.5 py-0.5 text-[11px] font-medium"
                                        :class="getFundSourcePillClass(row.fund_source.name)"
                                    >
                                        {{ row.fund_source.name }}
                                    </span>
                                </td>
                                <td
                                    class="text-right tabular-nums font-semibold whitespace-nowrap"
                                    :class="row.status === 'void' ? '' : row.type === 'in' ? 'text-[var(--in-fg)]' : 'text-[var(--out-fg)]'"
                                >
                                    {{ row.type === 'in' ? '+' : '-' }}{{ formatRupiah(row.amount) }}
                                </td>
                                <td class="text-right tabular-nums font-medium whitespace-nowrap">
                                    {{ row.running_balance !== null ? formatRupiah(row.running_balance) : '—' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
