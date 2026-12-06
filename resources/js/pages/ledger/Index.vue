<script setup lang="ts">
import AppIcon from '@/components/AppIcon.vue';
import PeriodAccountFilterBar from '@/components/ledger/PeriodAccountFilterBar.vue';
import { useTableDensity } from '@/composables/useTableDensity';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AccountOption, LedgerRow, SharedData } from '@/types';
import { formatDateId, formatPeriodLabel, formatRupiah } from '@/utils/format';
import { getFundSourcePillClass } from '@/utils/transactionRules';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    ledger: {
        period: string;
        account_id: number | null;
        is_period_closed: boolean;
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
    filters: {
        period: string;
        account_id: number | null;
    };
    mode: 'all' | 'in' | 'out';
}>();

const page = usePage<SharedData>();
const isBendahara = computed(() => page.props.auth.user?.role === 'bendahara');
const { density } = useTableDensity();

const pageMeta = computed(() => {
    if (props.mode === 'in') return { title: 'Kas Masuk', icon: 'cash-in' as const, path: '/kas-masuk' };
    if (props.mode === 'out') return { title: 'Kas Keluar', icon: 'cash-out' as const, path: '/kas-keluar' };
    return { title: 'Buku Kas', icon: 'ledger' as const, path: '/buku-kas' };
});

function queryString(period: string, accountId: number | null): string {
    const params = new URLSearchParams({ period });
    if (accountId !== null) params.set('account_id', String(accountId));
    return `?${params.toString()}`;
}

function applyFilters(nextPeriod: string, nextAccountId: number | null) {
    const query: Record<string, string | number> = { period: nextPeriod };
    if (nextAccountId !== null) query.account_id = nextAccountId;
    router.get(pageMeta.value.path, query, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <Head :title="`${pageMeta.title} — Buku Kas Sekolah`" />

    <AppLayout :title="pageMeta.title" :icon="pageMeta.icon">
        <!-- Baris 2 — View & Actions Bar (44px) ala Attio Companies -->
        <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2 border-b border-[var(--border-default)] bg-[var(--bg-canvas)]">
            <div class="flex items-center gap-1 rounded-md border border-[var(--border-default)] bg-[var(--bg-subtle)] p-0.5 text-[12px]">
                <Link
                    :href="`/buku-kas${queryString(filters.period, filters.account_id)}`"
                    class="px-2.5 py-1 rounded font-medium transition"
                    :class="mode === 'all' ? 'bg-[var(--bg-surface)] text-[var(--text-primary)] shadow-sm' : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                >
                    Semua Buku Kas
                </Link>
                <Link
                    :href="`/kas-masuk${queryString(filters.period, filters.account_id)}`"
                    class="px-2.5 py-1 rounded font-medium transition"
                    :class="mode === 'in' ? 'bg-[var(--bg-surface)] text-[var(--in-fg)] shadow-sm' : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                >
                    Kas Masuk
                </Link>
                <Link
                    :href="`/kas-keluar${queryString(filters.period, filters.account_id)}`"
                    class="px-2.5 py-1 rounded font-medium transition"
                    :class="mode === 'out' ? 'bg-[var(--bg-surface)] text-[var(--out-fg)] shadow-sm' : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                >
                    Kas Keluar
                </Link>
            </div>

            <div class="flex items-center gap-2">
                <Link
                    v-if="isBendahara"
                    :href="mode === 'in' ? '/transactions/create?type=in' : '/transactions/create?type=out'"
                    class="attio-btn-primary"
                >
                    + Tambah Transaksi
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

        <!-- Catatan Lampiran B saat tab Kas Masuk / Kas Keluar -->
        <div
            v-if="mode !== 'all'"
            class="px-4 py-2 border-b border-[var(--brand-accent-border)] bg-[var(--brand-accent-soft)] text-[12px] text-[var(--link-fg)]"
        >
            Catatan Lampiran B (FR-LED-05): Baris {{ mode === 'in' ? 'Kas Keluar' : 'Kas Masuk' }} disembunyikan, namun tetap ikut menghitung kolom <strong>Saldo Berjalan</strong> sehingga angkanya identik dengan Buku Kas.
        </div>

        <!-- Data Grid Edge-to-Edge ala Attio -->
        <div class="flex-1 overflow-x-auto bg-[var(--bg-canvas)]">
            <table class="attio-grid" :class="density === 'comfortable' ? 'density-comfortable' : ''">
                <thead>
                    <tr>
                        <th class="w-[106px]">Tanggal</th>
                        <th class="w-[120px]">No. Bukti</th>
                        <th>Uraian &amp; Penerima</th>
                        <th class="w-[140px]">Kategori</th>
                        <th class="w-[112px]">Sumber Dana</th>
                        <th class="w-[138px]">Akun</th>
                        <th class="w-[70px] text-center">Bukti</th>
                        <th class="w-[132px] text-right">Kas Masuk</th>
                        <th class="w-[132px] text-right">Kas Keluar</th>
                        <th class="w-[144px] text-right">Saldo Berjalan</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Baris Saldo Awal Periode -->
                    <tr class="bg-[var(--bg-subtle)]/70">
                        <td class="tabular-nums text-[var(--text-muted)] text-[12px]">
                            {{ ledger.period }}-01
                        </td>
                        <td class="text-[var(--text-muted)] text-[12px] font-mono">SALDO AWAL</td>
                        <td colspan="7" class="font-medium text-[var(--text-secondary)]">
                            Saldo awal {{ formatPeriodLabel(ledger.period) }}
                            <span v-if="!filters.account_id">(gabungan seluruh akun)</span>
                        </td>
                        <td class="text-right tabular-nums font-semibold text-[var(--text-primary)] whitespace-nowrap">
                            {{ formatRupiah(ledger.opening_balance) }}
                        </td>
                    </tr>

                    <!-- Empty state -->
                    <tr v-if="ledger.rows.length === 0">
                        <td colspan="10" class="py-14 text-center">
                            <div class="flex flex-col items-center gap-2">
                                <AppIcon name="empty-folder" :size="60" />
                                <div class="text-[14px] font-semibold">Belum ada transaksi {{ mode === 'in' ? 'kas masuk' : mode === 'out' ? 'kas keluar' : '' }} pada periode ini</div>
                                <p class="text-[12.5px] text-[var(--text-secondary)]">
                                    Gunakan tombol <strong>+ Tambah Transaksi</strong> untuk mencatat arus kas baru.
                                </p>
                            </div>
                        </td>
                    </tr>

                    <!-- Baris Transaksi -->
                    <tr
                        v-for="row in ledger.rows"
                        :key="row.id"
                        :class="row.status === 'void' ? 'bg-[var(--bg-subtle)]/40 text-[var(--text-muted)]' : ''"
                    >
                        <td class="tabular-nums whitespace-nowrap">{{ formatDateId(row.trx_date) }}</td>
                        <td class="font-mono text-[12px] whitespace-nowrap">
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
                                    <div class="text-[11.5px] text-[var(--text-muted)] flex flex-wrap items-center gap-1.5">
                                        <span v-if="row.counterparty">{{ row.counterparty }}</span>
                                        <span
                                            v-if="row.status === 'void'"
                                            class="inline-flex items-center rounded border border-[var(--border-strong)] bg-[var(--bg-subtle)] px-1.5 py-0 text-[10.5px] font-semibold no-underline"
                                        >
                                            BATAL: {{ row.void_reason }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="whitespace-nowrap">
                            <span
                                v-if="row.category"
                                class="inline-flex items-center rounded-md border px-1.5 py-0.5 text-[11px] font-medium"
                                :class="row.type === 'in'
                                    ? 'border-[var(--in-border)] bg-[var(--in-bg)] text-[var(--in-fg)]'
                                    : 'border-[var(--out-border)] bg-[var(--out-bg)] text-[var(--out-fg)]'"
                            >
                                {{ row.category.name }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap">
                            <span
                                v-if="row.fund_source"
                                class="inline-flex items-center rounded-md border px-1.5 py-0.5 text-[11px] font-medium"
                                :class="getFundSourcePillClass(row.fund_source.name)"
                            >
                                {{ row.fund_source.name }}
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
                            <Link
                                v-if="row.attachments_count > 0"
                                :href="`/transactions/${row.id}`"
                                class="inline-flex items-center rounded border border-[var(--brand-accent-border)] bg-[var(--brand-accent-soft)] px-1.5 py-0.5 text-[11px] font-medium text-[var(--link-fg)]"
                            >
                                {{ row.attachments_count }} file
                            </Link>
                            <span v-else class="text-[var(--text-muted)] text-[11.5px]">—</span>
                        </td>
                        <td
                            class="text-right tabular-nums whitespace-nowrap"
                            :class="row.type === 'in' ? (row.status === 'void' ? 'line-through' : 'font-semibold text-[var(--in-fg)]') : 'text-[var(--text-muted)]'"
                        >
                            {{ row.type === 'in' ? formatRupiah(row.amount) : '—' }}
                        </td>
                        <td
                            class="text-right tabular-nums whitespace-nowrap"
                            :class="row.type === 'out' ? (row.status === 'void' ? 'line-through' : 'font-semibold text-[var(--out-fg)]') : 'text-[var(--text-muted)]'"
                        >
                            {{ row.type === 'out' ? formatRupiah(row.amount) : '—' }}
                        </td>
                        <td class="text-right tabular-nums font-semibold whitespace-nowrap">
                            {{ row.running_balance !== null ? formatRupiah(row.running_balance) : '—' }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Sticky Bottom Summary Bar (36px) ala Attio -->
        <footer class="sticky bottom-0 z-10 min-h-[36px] flex flex-wrap items-center justify-between gap-3 px-4 py-1.5 border-t border-[var(--border-strong)] bg-[var(--bg-sidebar)] text-[12px] tabular-nums">
            <div class="flex flex-wrap items-center gap-3 text-[var(--text-secondary)]">
                <span class="font-medium text-[var(--text-primary)]">
                    {{ ledger.rows.length }} baris
                </span>
                <span>
                    ({{ ledger.filtered_posted_count }} aktif<template v-if="ledger.filtered_void_count > 0">, {{ ledger.filtered_void_count }} batal</template>)
                </span>
                <span v-if="mode !== 'all'" class="font-medium">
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
    </AppLayout>
</template>
