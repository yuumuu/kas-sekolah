<script setup lang="ts">
import PeriodAccountFilterBar from '@/components/ledger/PeriodAccountFilterBar.vue';
import {
    AccountingNumber,
    Badge,
    Button,
    UiAlert,
    UiEmptyState,
} from '@/components/ui/kit';
import { useTableDensity } from '@/composables/useTableDensity';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AccountOption, LedgerRow, SharedData } from '@/types';
import { formatDateId, formatPeriodLabel, formatRupiah } from '@/utils/format';
import { getFundSourcePillClass } from '@/utils/transactionRules';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Paperclip, Plus } from 'lucide-vue-next';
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

        <!-- Catatan Lampiran B saat tab Kas Masuk / Kas Keluar -->
        <div v-if="mode !== 'all'" class="px-4 py-2 border-b border-[var(--border-default)] bg-[var(--bg-canvas)]">
            <UiAlert variant="info">
                Catatan Lampiran B (FR-LED-05): Baris {{ mode === 'in' ? 'Kas Keluar' : 'Kas Masuk' }} disembunyikan, namun tetap ikut menghitung kolom <strong>Saldo Berjalan</strong> sehingga angkanya identik dengan Buku Kas.
            </UiAlert>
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
                                :title="`Belum ada transaksi ${mode === 'in' ? 'kas masuk' : mode === 'out' ? 'kas keluar' : ''} pada periode ini`"
                                description="Gunakan tombol Tambah Transaksi untuk mencatat arus kas baru."
                                sticker="empty-folder"
                            />
                        </td>
                    </tr>

                    <!-- Baris Transaksi -->
                    <tr
                        v-for="row in ledger.rows"
                        :key="row.id"
                        :class="row.status === 'void' ? 'bg-[var(--bg-subtle)]/40 text-[var(--text-muted)]' : ''"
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
                                        <Badge v-if="row.status === 'void'" variant="danger" size="sm">
                                            BATAL: {{ row.void_reason }}
                                        </Badge>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="whitespace-nowrap">
                            <Badge
                                v-if="row.category"
                                :variant="row.type === 'in' ? 'success' : 'danger'"
                                size="sm"
                            >
                                {{ row.category.name }}
                            </Badge>
                        </td>
                        <td class="whitespace-nowrap">
                            <Badge
                                v-if="row.fund_source"
                                variant="neutral"
                                size="sm"
                                :class="getFundSourcePillClass(row.fund_source.name)"
                            >
                                {{ row.fund_source.name }}
                            </Badge>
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
                            <Link v-if="row.attachments_count > 0" :href="`/transactions/${row.id}`">
                                <Badge variant="brand" size="sm" class="tabular-nums">
                                    <Paperclip class="w-3 h-3 shrink-0" aria-hidden="true" />
                                    <span>{{ row.attachments_count }}</span>
                                </Badge>
                            </Link>
                            <span v-else class="text-[var(--text-muted)] text-[11.5px]">—</span>
                        </td>
                        <td
                            class="text-right whitespace-nowrap"
                            :class="row.type === 'in' && row.status === 'void' ? 'line-through' : ''"
                        >
                            <AccountingNumber
                                v-if="row.type === 'in'"
                                :value="row.amount"
                                :color-mode="row.status === 'void' ? 'none' : 'income'"
                                :bold="row.status !== 'void'"
                                class="w-full"
                            />
                            <span v-else class="text-[var(--text-muted)]">—</span>
                        </td>
                        <td
                            class="text-right whitespace-nowrap"
                            :class="row.type === 'out' && row.status === 'void' ? 'line-through' : ''"
                        >
                            <AccountingNumber
                                v-if="row.type === 'out'"
                                :value="row.amount"
                                :color-mode="row.status === 'void' ? 'none' : 'expense'"
                                :bold="row.status !== 'void'"
                                class="w-full"
                            />
                            <span v-else class="text-[var(--text-muted)]">—</span>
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
