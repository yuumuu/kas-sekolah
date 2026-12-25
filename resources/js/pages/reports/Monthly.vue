<script setup lang="ts">
import PeriodAccountFilterBar from '@/components/ledger/PeriodAccountFilterBar.vue';
import { Button, DocumentStamp, Tabs, UiSelect } from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AccountOption, LedgerRow, SharedData } from '@/types';
import { formatDateId, formatRupiah } from '@/utils/format';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Download, FileSpreadsheet, Lock, Printer } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface TemplateOption {
    id: number;
    name: string;
    is_default: boolean;
}

interface ReportConfig {
    title: string;
    subtitle: string;
    show_logo: boolean;
    show_opening_balance: boolean;
    show_transactions: boolean;
    show_void_transactions: boolean;
    show_category_recap: boolean;
    show_account_recap: boolean;
    show_fund_source_recap: boolean;
    show_attachment_list: boolean;
    left_signer_label: string;
    left_signer_name: string;
    right_signer_label: string;
    right_signer_name: string;
    footer_note: string;
}

const props = defineProps<{
    report: {
        period: string;
        period_label: string;
        account_id: number | null;
        account_name: string;
        is_period_closed: boolean;
        generated_at: string;
        school: {
            name: string;
            address: string;
            logo_url: string | null;
        };
        template: {
            id: number | null;
            name: string;
            is_default: boolean;
        };
        config: ReportConfig;
        summary: {
            opening_balance: number;
            total_in: number;
            total_out: number;
            closing_balance: number;
            posted_count: number;
            void_count: number;
        };
        transactions: LedgerRow[];
        category_recap: Array<{ category_id: number | null; category_name: string; type: 'in' | 'out'; count: number; total: number }>;
        account_recap: Array<{ id: number; name: string; type: 'bank' | 'cash'; opening_balance: number; period_in: number; period_out: number; closing_balance: number }>;
        fund_source_recap: Array<{ fund_source_id: number | null; fund_source_name: string; count: number; total_in: number; total_out: number; net_flow: number }>;
        attachment_list: Array<{
            transaction_id: number;
            reference_no: string;
            trx_date: string;
            type: 'in' | 'out';
            description: string;
            amount: number;
            files: Array<{ id: number; original_name: string; mime: string }>;
        }>;
        signers: {
            left_label: string;
            left_name: string;
            right_label: string;
            right_name: string;
        };
    };
    accounts: AccountOption[];
    templates: TemplateOption[];
    filters: {
        period: string;
        account_id: number | null;
        template_id: number | null;
    };
}>();

const page = usePage<SharedData>();
const canManage = computed(() => page.props.auth.user?.role === 'bendahara' || page.props.auth.user?.role === 'admin');
const orientation = ref<'landscape' | 'portrait'>('landscape');

const orientationTabs = [
    { key: 'landscape', label: 'Mendatar (Landscape)' },
    { key: 'portrait', label: 'Tegak (Portrait)' },
];

const templateOptions = computed(() =>
    props.templates.map((tpl) => ({
        value: String(tpl.id),
        label: `${tpl.name}${tpl.is_default ? ' (Utama)' : ''}`,
    })),
);

function applyFilters(nextPeriod: string, nextAccountId: number | null, nextTemplateId: number | null) {
    const query: Record<string, string | number> = { period: nextPeriod };
    if (nextAccountId !== null) query.account_id = nextAccountId;
    if (nextTemplateId !== null) query.template_id = nextTemplateId;
    router.get('/laporan/bulanan', query, { preserveState: true, preserveScroll: true });
}

function onTemplateChange(raw: string) {
    applyFilters(props.filters.period, props.filters.account_id, raw === '' ? null : Number(raw));
}

function exportUrl(format: 'pdf' | 'excel'): string {
    const params = new URLSearchParams({
        format,
        period: props.filters.period,
    });
    if (format === 'pdf') params.set('orientation', orientation.value);
    if (props.filters.account_id !== null) params.set('account_id', String(props.filters.account_id));
    if (props.filters.template_id !== null) params.set('template_id', String(props.filters.template_id));
    return `/laporan/bulanan/export?${params.toString()}`;
}

function printReport() {
    const styleId = 'kas-print-page-orientation';
    let styleEl = document.getElementById(styleId) as HTMLStyleElement | null;
    if (!styleEl) {
        styleEl = document.createElement('style');
        styleEl.id = styleId;
        document.head.appendChild(styleEl);
    }
    styleEl.textContent = `@media print { @page { size: A4 ${orientation.value}; margin: 10mm; } }`;
    window.print();
}
</script>

<template>
    <Head :title="`Laporan Bulanan ${report.period_label} · Buku Kas Sekolah`" />

    <AppLayout
        title="Laporan Bulanan"
        icon="report"
        :breadcrumbs="[{ label: 'Laporan Bulanan' }]"
    >
        <!-- Toolbar Aksi (Disembunyikan saat cetak — FR-RPT-04) -->
        <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2 border-b border-[var(--border-default)] bg-[var(--bg-canvas)] no-print">
            <div class="flex flex-wrap items-center gap-3">
                <div class="min-w-[200px]">
                    <UiSelect
                        :model-value="filters.template_id === null ? '' : String(filters.template_id)"
                        :options="templateOptions"
                        aria-label="Pilih template laporan"
                        @update:model-value="onTemplateChange"
                    />
                </div>
                <Link
                    v-if="canManage"
                    href="/pengaturan/template"
                    class="text-[12px] font-medium text-[var(--link-fg)] hover:underline"
                >
                    Kelola Template
                </Link>
                <Link
                    v-if="canManage"
                    href="/pengaturan/periode"
                    class="text-[12px] font-medium text-[var(--text-secondary)] hover:text-[var(--text-primary)] hover:underline"
                >
                    Kelola Tutup Periode
                </Link>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <Tabs
                    :model-value="orientation"
                    variant="pills"
                    :items="orientationTabs"
                    @update:model-value="(val) => (orientation = val as 'landscape' | 'portrait')"
                />
                <Button variant="secondary" size="sm" @click="printReport">
                    <template #icon-left>
                        <Printer class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    Cetak
                </Button>
                <a :href="exportUrl('excel')">
                    <Button variant="secondary" size="sm">
                        <template #icon-left>
                            <FileSpreadsheet class="w-3.5 h-3.5" aria-hidden="true" />
                        </template>
                        Unduh Excel (.xlsx)
                    </Button>
                </a>
                <a :href="exportUrl('pdf')">
                    <Button variant="primary" size="sm">
                        <template #icon-left>
                            <Download class="w-3.5 h-3.5" aria-hidden="true" />
                        </template>
                        Unduh PDF
                    </Button>
                </a>
            </div>
        </div>

        <div class="no-print">
            <PeriodAccountFilterBar
                :period="filters.period"
                :account-id="filters.account_id"
                :accounts="accounts"
                :is-period-closed="report.is_period_closed"
                @update:period="(p) => applyFilters(p, filters.account_id, filters.template_id)"
                @update:account-id="(a) => applyFilters(filters.period, a, filters.template_id)"
            />
        </div>

        <!-- Pratinjau Kertas A4 (Otomatis forced-light saat cetak) -->
        <div class="p-4 md:p-6 bg-[var(--bg-subtle)] print:bg-white print:p-0 flex-1">
            <article
                class="printable-sheet relative mx-auto bg-white text-[#1b1d21] border border-[#d0d5dd] shadow-sm print:border-0 print:shadow-none rounded-lg print:rounded-none p-5 md:p-8 space-y-6 print:max-w-none print:w-full"
                :class="orientation === 'landscape' ? 'max-w-[1080px]' : 'max-w-[820px]'"
            >
                <DocumentStamp
                    v-if="report.is_period_closed"
                    status="approved"
                    label="PERIODE TERTUTUP"
                    position="top-right"
                    size="sm"
                    class="opacity-85"
                />
                <!-- Kop Sekolah -->
                <header class="flex items-center gap-4 pb-4 border-b-2 border-[#1b1d21]">
                    <img
                        v-if="report.config.show_logo && report.school.logo_url"
                        :src="report.school.logo_url"
                        alt="Logo sekolah"
                        class="w-14 h-14 object-contain shrink-0"
                    />
                    <div class="min-w-0">
                        <div class="text-lg font-bold leading-tight text-[#1b1d21]">{{ report.school.name }}</div>
                        <div v-if="report.school.address" class="text-[12.5px] text-[#555e6d] mt-0.5">
                            {{ report.school.address }}
                        </div>
                    </div>
                </header>

                <!-- Judul & Meta Laporan -->
                <div class="text-center space-y-1">
                    <h2 class="text-base md:text-lg font-bold tracking-wide text-[#1b1d21]">
                        {{ report.config.title }}
                    </h2>
                    <p v-if="report.config.subtitle" class="text-[13px] text-[#555e6d]">
                        {{ report.config.subtitle }}
                    </p>
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-1 text-[12.5px] border border-[#e4e7ec] rounded-md p-3 bg-[#fafafa]">
                    <div class="flex gap-2">
                        <dt class="w-28 text-[#667085]">Periode</dt>
                        <dd class="font-semibold font-sans tabular-nums">: {{ report.period_label }} ({{ report.period }})</dd>
                    </div>
                    <div class="flex gap-2">
                        <dt class="w-28 text-[#667085]">Status Periode</dt>
                        <dd class="font-semibold inline-flex items-center gap-1">
                            :
                            <Lock v-if="report.is_period_closed" class="w-3.5 h-3.5 text-amber-700 shrink-0" aria-hidden="true" />
                            {{ report.is_period_closed ? 'Tertutup (Terkunci)' : 'Terbuka' }}
                        </dd>
                    </div>
                    <div class="flex gap-2">
                        <dt class="w-28 text-[#667085]">Cakupan Akun</dt>
                        <dd class="font-semibold">: {{ report.account_name }}</dd>
                    </div>
                    <div class="flex gap-2">
                        <dt class="w-28 text-[#667085]">Template</dt>
                        <dd class="font-semibold">: {{ report.template.name }}</dd>
                    </div>
                </dl>

                <!-- 4 Ringkasan Angka -->
                <div class="grid grid-cols-2 md:grid-cols-4 border border-[#d0d5dd] rounded-md overflow-hidden bg-[#fafafa]">
                    <div class="p-3 border-r border-b md:border-b-0 border-[#d0d5dd]">
                        <div class="text-[11px] uppercase tracking-wide text-[#667085]">Saldo Awal Periode</div>
                        <div class="mt-1 text-[15px] font-bold font-sans tabular-nums">{{ formatRupiah(report.summary.opening_balance) }}</div>
                    </div>
                    <div class="p-3 md:border-r border-b md:border-b-0 border-[#d0d5dd]">
                        <div class="text-[11px] uppercase tracking-wide text-[#667085]">Total Kas Masuk</div>
                        <div class="mt-1 text-[15px] font-bold font-sans tabular-nums text-[#047857]">{{ formatRupiah(report.summary.total_in) }}</div>
                    </div>
                    <div class="p-3 border-r border-[#d0d5dd]">
                        <div class="text-[11px] uppercase tracking-wide text-[#667085]">Total Kas Keluar</div>
                        <div class="mt-1 text-[15px] font-bold font-sans tabular-nums text-[#be123c]">{{ formatRupiah(report.summary.total_out) }}</div>
                    </div>
                    <div class="p-3">
                        <div class="text-[11px] uppercase tracking-wide text-[#667085]">Saldo Akhir</div>
                        <div class="mt-1 text-[15px] font-bold font-sans tabular-nums">{{ formatRupiah(report.summary.closing_balance) }}</div>
                    </div>
                </div>

                <!-- Rincian Transaksi -->
                <section v-if="report.config.show_transactions" class="space-y-2">
                    <h3 class="text-[13.5px] font-bold border-b border-[#e4e7ec] pb-1">
                        Rincian Transaksi ({{ report.summary.posted_count }} aktif<template v-if="report.config.show_void_transactions && report.summary.void_count > 0">, {{ report.summary.void_count }} batal</template>)
                    </h3>
                    <div class="overflow-visible">
                        <table
                            class="w-full table-fixed border-collapse"
                            :class="orientation === 'portrait' ? 'text-[10.5px]' : 'text-[11.5px]'"
                        >
                            <thead>
                                <tr class="bg-[#f4f5f7]">
                                    <th class="border border-[#d0d5dd] px-1.5 py-1.5 text-left w-[9%]">Tanggal</th>
                                    <th class="border border-[#d0d5dd] px-1.5 py-1.5 text-left w-[10%]">No. Bukti</th>
                                    <th class="border border-[#d0d5dd] px-1.5 py-1.5 text-left w-[22%]">Uraian</th>
                                    <th class="border border-[#d0d5dd] px-1.5 py-1.5 text-left w-[11%]">Kategori</th>
                                    <th class="border border-[#d0d5dd] px-1.5 py-1.5 text-left w-[8%]">Sumber</th>
                                    <th class="border border-[#d0d5dd] px-1.5 py-1.5 text-left w-[10%]">Akun</th>
                                    <th class="border border-[#d0d5dd] px-1.5 py-1.5 text-right w-[10%]">Masuk</th>
                                    <th class="border border-[#d0d5dd] px-1.5 py-1.5 text-right w-[10%]">Keluar</th>
                                    <th class="border border-[#d0d5dd] px-1.5 py-1.5 text-right w-[10%]">Saldo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="report.config.show_opening_balance" class="bg-[#f9fafb] font-semibold">
                                    <td class="border border-[#e4e7ec] px-2 py-1.5 font-sans tabular-nums">{{ report.period }}-01</td>
                                    <td class="border border-[#e4e7ec] px-2 py-1.5 font-sans tabular-nums text-[10.5px]">SALDO AWAL</td>
                                    <td colspan="6" class="border border-[#e4e7ec] px-2 py-1.5">Saldo awal periode {{ report.period_label }}</td>
                                    <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums whitespace-nowrap">{{ formatRupiah(report.summary.opening_balance) }}</td>
                                </tr>
                                <tr v-if="report.transactions.length === 0">
                                    <td colspan="9" class="border border-[#e4e7ec] px-2 py-4 text-center text-[#667085]">
                                        Tidak ada transaksi pada periode ini.
                                    </td>
                                </tr>
                                <tr
                                    v-for="row in report.transactions"
                                    :key="row.id"
                                    class="break-inside-avoid"
                                    :class="row.status === 'void' ? 'text-[#64748b] line-through' : ''"
                                >
                                    <td class="border border-[#e4e7ec] px-1.5 py-1.5 font-sans tabular-nums break-words">{{ formatDateId(row.trx_date) }}</td>
                                    <td class="border border-[#e4e7ec] px-1.5 py-1.5 font-sans tabular-nums text-[10px] break-words">{{ row.reference_no || `#${row.id}` }}</td>
                                    <td class="border border-[#e4e7ec] px-1.5 py-1.5 break-words whitespace-normal">
                                        {{ row.description }}
                                        <span v-if="row.counterparty" class="block text-[10px] text-[#667085]">{{ row.counterparty }}</span>
                                        <span v-if="row.status === 'void' && row.void_reason" class="block text-[10px]">[BATAL: {{ row.void_reason }}]</span>
                                    </td>
                                    <td class="border border-[#e4e7ec] px-1.5 py-1.5 break-words whitespace-normal">{{ row.category?.name ?? '-' }}</td>
                                    <td class="border border-[#e4e7ec] px-1.5 py-1.5 break-words whitespace-normal">{{ row.fund_source?.name ?? '-' }}</td>
                                    <td class="border border-[#e4e7ec] px-1.5 py-1.5 break-words whitespace-normal">{{ row.account?.name ?? '-' }}</td>
                                    <td class="border border-[#e4e7ec] px-1.5 py-1.5 text-right font-sans tabular-nums break-words" :class="row.type === 'in' && row.status === 'posted' ? 'text-[#047857]' : ''">
                                        {{ row.type === 'in' ? formatRupiah(row.amount) : '-' }}
                                    </td>
                                    <td class="border border-[#e4e7ec] px-1.5 py-1.5 text-right font-sans tabular-nums break-words" :class="row.type === 'out' && row.status === 'posted' ? 'text-[#be123c]' : ''">
                                        {{ row.type === 'out' ? formatRupiah(row.amount) : '-' }}
                                    </td>
                                    <td class="border border-[#e4e7ec] px-1.5 py-1.5 text-right font-sans tabular-nums font-medium break-words">
                                        {{ row.running_balance !== null ? formatRupiah(row.running_balance) : '-' }}
                                    </td>
                                </tr>
                                <tr class="bg-[#f4f5f7] font-bold">
                                    <td colspan="6" class="border border-[#d0d5dd] px-2 py-1.5 text-right">Total Periode &amp; Saldo Akhir</td>
                                    <td class="border border-[#d0d5dd] px-2 py-1.5 text-right font-sans tabular-nums text-[#047857] whitespace-nowrap">{{ formatRupiah(report.summary.total_in) }}</td>
                                    <td class="border border-[#d0d5dd] px-2 py-1.5 text-right font-sans tabular-nums text-[#be123c] whitespace-nowrap">{{ formatRupiah(report.summary.total_out) }}</td>
                                    <td class="border border-[#d0d5dd] px-2 py-1.5 text-right font-sans tabular-nums whitespace-nowrap">{{ formatRupiah(report.summary.closing_balance) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Rekap per Kategori -->
                <section v-if="report.config.show_category_recap" class="space-y-2 break-inside-avoid">
                    <h3 class="text-[13.5px] font-bold border-b border-[#e4e7ec] pb-1">Rekap per Kategori</h3>
                    <table class="w-full border-collapse text-[12px]">
                        <thead>
                            <tr class="bg-[#f4f5f7]">
                                <th class="border border-[#d0d5dd] px-2 py-1.5 text-left w-28">Jenis</th>
                                <th class="border border-[#d0d5dd] px-2 py-1.5 text-left">Kategori</th>
                                <th class="border border-[#d0d5dd] px-2 py-1.5 text-right w-24">Transaksi</th>
                                <th class="border border-[#d0d5dd] px-2 py-1.5 text-right w-40">Total Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="report.category_recap.length === 0">
                                <td colspan="4" class="border border-[#e4e7ec] px-2 py-3 text-center text-[#667085]">Belum ada transaksi aktif.</td>
                            </tr>
                            <tr v-for="(item, idx) in report.category_recap" :key="idx">
                                <td class="border border-[#e4e7ec] px-2 py-1.5">{{ item.type === 'in' ? 'Kas Masuk' : 'Kas Keluar' }}</td>
                                <td class="border border-[#e4e7ec] px-2 py-1.5">{{ item.category_name }}</td>
                                <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums">{{ item.count }}</td>
                                <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums font-medium">{{ formatRupiah(item.total) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <!-- Rekap per Akun -->
                <section v-if="report.config.show_account_recap" class="space-y-2 break-inside-avoid">
                    <h3 class="text-[13.5px] font-bold border-b border-[#e4e7ec] pb-1">Rekap per Akun Kas &amp; Rekening</h3>
                    <div class="overflow-visible">
                        <table class="w-full table-fixed border-collapse text-[11.5px]">
                            <thead>
                                <tr class="bg-[#f4f5f7]">
                                    <th class="border border-[#d0d5dd] px-2 py-1.5 text-left w-[24%]">Nama Akun</th>
                                    <th class="border border-[#d0d5dd] px-2 py-1.5 text-left w-[14%]">Tipe</th>
                                    <th class="border border-[#d0d5dd] px-2 py-1.5 text-right w-[15.5%]">Saldo Awal</th>
                                    <th class="border border-[#d0d5dd] px-2 py-1.5 text-right w-[15.5%]">Masuk</th>
                                    <th class="border border-[#d0d5dd] px-2 py-1.5 text-right w-[15.5%]">Keluar</th>
                                    <th class="border border-[#d0d5dd] px-2 py-1.5 text-right w-[15.5%]">Saldo Akhir</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="acc in report.account_recap" :key="acc.id">
                                    <td class="border border-[#e4e7ec] px-2 py-1.5 font-medium">{{ acc.name }}</td>
                                    <td class="border border-[#e4e7ec] px-2 py-1.5">{{ acc.type === 'bank' ? 'Rekening' : 'Kas Tunai' }}</td>
                                    <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums">{{ formatRupiah(acc.opening_balance) }}</td>
                                    <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums text-[#047857]">{{ formatRupiah(acc.period_in) }}</td>
                                    <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums text-[#be123c]">{{ formatRupiah(acc.period_out) }}</td>
                                    <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums font-bold">{{ formatRupiah(acc.closing_balance) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Rekap Arus per Sumber Dana (BR-10) -->
                <section v-if="report.config.show_fund_source_recap" class="space-y-2 break-inside-avoid">
                    <h3 class="text-[13.5px] font-bold border-b border-[#e4e7ec] pb-1">Rekap Arus per Sumber Dana</h3>
                    <div class="overflow-visible">
                        <table class="w-full table-fixed border-collapse text-[11.5px]">
                            <thead>
                                <tr class="bg-[#f4f5f7]">
                                    <th class="border border-[#d0d5dd] px-2 py-1.5 text-left w-[24%]">Sumber Dana</th>
                                    <th class="border border-[#d0d5dd] px-2 py-1.5 text-right w-[13%]">Transaksi</th>
                                    <th class="border border-[#d0d5dd] px-2 py-1.5 text-right w-[21%]">Arus Masuk</th>
                                    <th class="border border-[#d0d5dd] px-2 py-1.5 text-right w-[21%]">Arus Keluar</th>
                                    <th class="border border-[#d0d5dd] px-2 py-1.5 text-right w-[21%]">Selisih Periode</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="report.fund_source_recap.length === 0">
                                    <td colspan="5" class="border border-[#e4e7ec] px-2 py-3 text-center text-[#667085]">Belum ada transaksi aktif.</td>
                                </tr>
                                <tr v-for="(src, idx) in report.fund_source_recap" :key="idx">
                                    <td class="border border-[#e4e7ec] px-2 py-1.5 font-medium">{{ src.fund_source_name }}</td>
                                    <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums">{{ src.count }}</td>
                                    <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums text-[#047857]">{{ formatRupiah(src.total_in) }}</td>
                                    <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums text-[#be123c]">{{ formatRupiah(src.total_out) }}</td>
                                    <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums font-medium">{{ formatRupiah(src.net_flow) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-[11px] text-[#667085]">
                        Catatan: Rekap per sumber dana hanya memuat arus masuk dan keluar periode berjalan (tanpa saldo berjalan terpisah).
                    </p>
                </section>

                <!-- Daftar Nomor Bukti & Lampiran (FR-RPT-06) -->
                <section v-if="report.config.show_attachment_list" class="space-y-2 break-inside-avoid">
                    <h3 class="text-[13.5px] font-bold border-b border-[#e4e7ec] pb-1">Daftar Nomor Bukti &amp; Lampiran</h3>
                    <div class="overflow-visible">
                        <table class="w-full table-fixed border-collapse text-[11.5px]">
                            <thead>
                                <tr class="bg-[#f4f5f7]">
                                    <th class="border border-[#d0d5dd] px-2 py-1.5 text-left w-[15%]">No. Bukti</th>
                                    <th class="border border-[#d0d5dd] px-2 py-1.5 text-left w-[13%]">Tanggal</th>
                                    <th class="border border-[#d0d5dd] px-2 py-1.5 text-left w-[28%]">Uraian</th>
                                    <th class="border border-[#d0d5dd] px-2 py-1.5 text-right w-[16%]">Nominal</th>
                                    <th class="border border-[#d0d5dd] px-2 py-1.5 text-left w-[28%]">Berkas Lampiran</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="report.attachment_list.length === 0">
                                    <td colspan="5" class="border border-[#e4e7ec] px-2 py-3 text-center text-[#667085]">Belum ada nomor bukti atau lampiran.</td>
                                </tr>
                                <tr v-for="item in report.attachment_list" :key="item.transaction_id">
                                    <td class="border border-[#e4e7ec] px-2 py-1.5 font-sans tabular-nums text-[11px]">{{ item.reference_no }}</td>
                                    <td class="border border-[#e4e7ec] px-2 py-1.5 font-sans tabular-nums whitespace-nowrap">{{ formatDateId(item.trx_date) }}</td>
                                    <td class="border border-[#e4e7ec] px-2 py-1.5">{{ item.description }}</td>
                                    <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums whitespace-nowrap">{{ formatRupiah(item.amount) }}</td>
                                    <td class="border border-[#e4e7ec] px-2 py-1.5 text-[11px]">
                                        <template v-if="item.files.length > 0">
                                            {{ item.files.map((f) => f.original_name).join(', ') }}
                                        </template>
                                        <span v-else class="text-[#667085]">Tanpa berkas</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Blok Tanda Tangan (FR-RPT-03) -->
                <div class="grid grid-cols-2 gap-6 pt-6 text-center text-[12.5px] break-inside-avoid">
                    <div>
                        <p class="whitespace-pre-line">{{ report.signers.left_label }}</p>
                        <div class="h-16"></div>
                        <p class="font-bold underline">{{ report.signers.left_name || '______________________' }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] text-[#667085] mb-0.5">Dicetak pada {{ report.generated_at }}</p>
                        <p class="whitespace-pre-line">{{ report.signers.right_label }}</p>
                        <div class="h-12"></div>
                        <p class="font-bold underline">{{ report.signers.right_name || '______________________' }}</p>
                    </div>
                </div>

                <footer v-if="report.config.footer_note" class="pt-4 border-t border-dashed border-[#d0d5dd] text-[11px] text-[#667085]">
                    {{ report.config.footer_note }}
                </footer>
            </article>
        </div>
    </AppLayout>
</template>
