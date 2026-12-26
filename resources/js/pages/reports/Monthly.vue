<script setup lang="ts">
import PeriodAccountFilterBar from '@/components/ledger/PeriodAccountFilterBar.vue';
import { Button, DocumentStamp, DonutChart, GroupedBarChart, Tooltip, UiSelect } from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AccountOption, LedgerRow, SharedData } from '@/types';
import { formatDateId, formatRupiah, formatRupiahCompact } from '@/utils/format';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    BarChart3,
    CalendarCheck2,
    Download,
    FileSpreadsheet,
    Lock,
    Printer,
    RectangleHorizontal,
    RectangleVertical,
    SlidersHorizontal,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface TemplateOption {
    id: number;
    name: string;
    is_default: boolean;
}

interface ReportConfig {
    title: string;
    subtitle: string;
    show_header?: boolean;
    header_align?: 'left' | 'center';
    header_text?: string;
    show_logo: boolean;
    show_opening_balance: boolean;
    show_transactions: boolean;
    show_void_transactions: boolean;
    show_category_recap: boolean;
    show_account_recap: boolean;
    show_fund_source_recap: boolean;
    show_attachment_list: boolean;
    show_attachment_images?: boolean;
    show_footer?: boolean;
    show_page_numbers?: boolean;
    page_number_position?: 'left' | 'center' | 'right';
    show_print_timestamp?: boolean;
    watermark_enabled?: boolean;
    watermark_text?: string;
    watermark_opacity?: number;
    left_signer_label: string;
    left_signer_name: string;
    right_signer_label: string;
    right_signer_name: string;
    footer_note: string;
}

interface AttachmentImageItem {
    id: number;
    transaction_id: number;
    reference_no: string;
    trx_date: string;
    description: string;
    amount: number;
    original_name: string;
    url: string;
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
        attachment_images?: AttachmentImageItem[];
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
const showCharts = ref(true);

const expenseDonutItems = computed(() =>
    props.report.category_recap
        .filter((item) => item.type === 'out' && item.total > 0)
        .sort((a, b) => b.total - a.total)
        .slice(0, 6)
        .map((item) => ({
            label: item.category_name,
            value: item.total,
            sublabel: `${item.count} transaksi`,
        })),
);

const accountDonutItems = computed(() =>
    props.report.account_recap
        .filter((acc) => acc.closing_balance > 0)
        .map((acc) => ({
            label: acc.name,
            value: acc.closing_balance,
            color: acc.type === 'bank' ? '#266df0' : '#10b981',
        })),
);

const fundSourceCategories = computed(() =>
    props.report.fund_source_recap.map((src) => src.fund_source_name),
);
const fundSourceSeries = computed(() => [
    { name: 'Arus Masuk', data: props.report.fund_source_recap.map((src) => src.total_in), color: '#10b981' },
    { name: 'Arus Keluar', data: props.report.fund_source_recap.map((src) => src.total_out), color: '#f43f5e' },
]);

const showHeader = computed(() => props.report.config.show_header !== false);
const headerAlign = computed(() => props.report.config.header_align ?? 'left');
const showFooter = computed(() => props.report.config.show_footer !== false);
const showTimestamp = computed(() => props.report.config.show_print_timestamp !== false);
const showPageNumbers = computed(() => props.report.config.show_page_numbers !== false);
const watermarkActive = computed(
    () => Boolean(props.report.config.watermark_enabled && (props.report.config.watermark_text ?? '').trim() !== ''),
);
const watermarkOpacity = computed(() =>
    Math.min(30, Math.max(5, Number(props.report.config.watermark_opacity ?? 10))) / 100,
);
const attachmentImages = computed(() => props.report.attachment_images ?? []);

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
        <!-- Toolbar Aksi Ringkas (Icon + Tooltip) -->
        <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2 border-b border-[var(--border-default)] bg-[var(--bg-canvas)] no-print">
            <div class="flex flex-wrap items-center gap-2">
                <div class="min-w-[210px]">
                    <UiSelect
                        :model-value="filters.template_id === null ? '' : String(filters.template_id)"
                        :options="templateOptions"
                        aria-label="Pilih template laporan"
                        @update:model-value="onTemplateChange"
                    />
                </div>
                <Tooltip v-if="canManage" text="Kelola template laporan (kop, footer, watermark)">
                    <Link href="/pengaturan/template">
                        <Button variant="ghost" size="icon" class="!h-8 !w-8" aria-label="Kelola template laporan">
                            <SlidersHorizontal class="w-4 h-4" aria-hidden="true" />
                        </Button>
                    </Link>
                </Tooltip>
                <Tooltip v-if="canManage" text="Kelola tutup periode">
                    <Link href="/pengaturan/periode">
                        <Button variant="ghost" size="icon" class="!h-8 !w-8" aria-label="Kelola tutup periode">
                            <CalendarCheck2 class="w-4 h-4" aria-hidden="true" />
                        </Button>
                    </Link>
                </Tooltip>
            </div>

            <div class="flex items-center gap-2">
                <!-- Segmented Icon Toggle Orientasi Kertas -->
                <div
                    class="inline-flex items-center rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-subtle)] p-0.5"
                    role="group"
                    aria-label="Orientasi kertas laporan"
                >
                    <Tooltip text="Mendatar (Landscape) — paling lega untuk 9 kolom">
                        <button
                            type="button"
                            aria-label="Orientasi Mendatar (Landscape)"
                            :aria-pressed="orientation === 'landscape'"
                            class="h-7 w-8 rounded-[var(--radius-xs)] grid place-items-center transition"
                            :class="orientation === 'landscape'
                                ? 'bg-[var(--bg-surface)] text-[var(--link-fg)] shadow-attio-xs'
                                : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                            @click="orientation = 'landscape'"
                        >
                            <RectangleHorizontal class="w-4 h-4" aria-hidden="true" />
                        </button>
                    </Tooltip>
                    <Tooltip text="Tegak (Portrait)">
                        <button
                            type="button"
                            aria-label="Orientasi Tegak (Portrait)"
                            :aria-pressed="orientation === 'portrait'"
                            class="h-7 w-8 rounded-[var(--radius-xs)] grid place-items-center transition"
                            :class="orientation === 'portrait'
                                ? 'bg-[var(--bg-surface)] text-[var(--link-fg)] shadow-attio-xs'
                                : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                            @click="orientation = 'portrait'"
                        >
                            <RectangleVertical class="w-4 h-4" aria-hidden="true" />
                        </button>
                    </Tooltip>
                </div>

                <Tooltip :text="showCharts ? 'Sembunyikan grafik layar' : 'Tampilkan grafik layar'">
                    <Button
                        variant="ghost"
                        size="icon"
                        class="!h-8 !w-8"
                        :aria-label="showCharts ? 'Sembunyikan grafik layar' : 'Tampilkan grafik layar'"
                        :aria-pressed="showCharts"
                        @click="showCharts = !showCharts"
                    >
                        <BarChart3 class="w-4 h-4" aria-hidden="true" />
                    </Button>
                </Tooltip>
                <Tooltip text="Cetak laporan">
                    <Button variant="secondary" size="icon" class="!h-8 !w-8" aria-label="Cetak laporan" @click="printReport">
                        <Printer class="w-4 h-4" aria-hidden="true" />
                    </Button>
                </Tooltip>
                <Tooltip text="Unduh Excel (.xlsx)">
                    <a :href="exportUrl('excel')">
                        <Button variant="secondary" size="icon" class="!h-8 !w-8" aria-label="Unduh Excel">
                            <FileSpreadsheet class="w-4 h-4" aria-hidden="true" />
                        </Button>
                    </a>
                </Tooltip>
                <Tooltip :text="`Unduh PDF (${orientation === 'landscape' ? 'Mendatar' : 'Tegak'})`">
                    <a :href="exportUrl('pdf')">
                        <Button variant="primary" size="icon" class="!h-8 !w-8" aria-label="Unduh PDF">
                            <Download class="w-4 h-4" aria-hidden="true" />
                        </Button>
                    </a>
                </Tooltip>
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

        <!-- Ringkasan Visual Khusus Layar (Tidak Ikut Tercetak di PDF) -->
        <section
            v-if="showCharts"
            class="no-print px-4 md:px-6 pt-4 bg-[var(--bg-subtle)]"
        >
            <div class="mx-auto max-w-[1080px] rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">Ringkasan Visual Laporan (Khusus Layar)</h2>
                        <p class="text-[11.5px] text-[var(--text-muted)]">Membantu membaca isi laporan dengan cepat sebelum dicetak atau diunduh ke PDF.</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                    <div class="rounded-[var(--radius-md)] border border-[var(--border-subtle)] bg-[var(--bg-canvas)] p-3 space-y-2">
                        <div class="text-[12px] font-semibold text-[var(--text-primary)]">Komposisi Pengeluaran</div>
                        <DonutChart
                            :items="expenseDonutItems"
                            center-label="Keluar"
                            :format-value="formatRupiah"
                            :size="132"
                            :thickness="18"
                            empty-text="Belum ada pengeluaran."
                        />
                    </div>
                    <div class="rounded-[var(--radius-md)] border border-[var(--border-subtle)] bg-[var(--bg-canvas)] p-3 space-y-2">
                        <div class="text-[12px] font-semibold text-[var(--text-primary)]">Sebaran Saldo Akun</div>
                        <DonutChart
                            :items="accountDonutItems"
                            center-label="Saldo"
                            :format-value="formatRupiah"
                            :size="132"
                            :thickness="18"
                            empty-text="Belum ada saldo positif."
                        />
                    </div>
                    <div class="rounded-[var(--radius-md)] border border-[var(--border-subtle)] bg-[var(--bg-canvas)] p-3 space-y-2">
                        <div class="text-[12px] font-semibold text-[var(--text-primary)]">Arus Dana per Sumber</div>
                        <GroupedBarChart
                            :categories="fundSourceCategories"
                            :series="fundSourceSeries"
                            :height="135"
                            :format-value="formatRupiah"
                            :format-axis="formatRupiahCompact"
                            empty-text="Belum ada pergerakan sumber dana."
                        />
                    </div>
                </div>
            </div>
        </section>

        <!-- Pratinjau Kertas A4 (Otomatis forced-light saat cetak) -->
        <div class="p-4 md:p-6 bg-[var(--bg-subtle)] print:bg-white print:p-0 flex-1">
            <article
                class="printable-sheet relative overflow-hidden mx-auto bg-white text-[#1b1d21] border border-[#d0d5dd] shadow-sm print:border-0 print:shadow-none rounded-lg print:rounded-none p-5 md:p-8 space-y-5 print:max-w-none print:w-full"
                :class="orientation === 'landscape' ? 'max-w-[1080px]' : 'max-w-[820px]'"
            >
                <!-- Watermark Preview -->
                <div
                    v-if="watermarkActive"
                    aria-hidden="true"
                    class="pointer-events-none select-none fixed print:fixed inset-0 hidden print:flex items-center justify-center z-0"
                >
                    <span
                        class="text-6xl font-bold tracking-widest text-[#64748b] -rotate-[30deg] uppercase"
                        :style="{ opacity: watermarkOpacity }"
                    >
                        {{ report.config.watermark_text }}
                    </span>
                </div>
                <div
                    v-if="watermarkActive"
                    aria-hidden="true"
                    class="pointer-events-none select-none absolute inset-0 flex print:hidden items-center justify-center z-0 overflow-hidden"
                >
                    <span
                        class="text-6xl font-bold tracking-widest text-[#64748b] -rotate-[30deg] uppercase whitespace-nowrap"
                        :style="{ opacity: watermarkOpacity }"
                    >
                        {{ report.config.watermark_text }}
                    </span>
                </div>

                <DocumentStamp
                    v-if="report.is_period_closed"
                    status="approved"
                    label="PERIODE TERTUTUP"
                    position="top-right"
                    size="sm"
                    class="opacity-85 z-10"
                />

                <!-- Kop Sekolah -->
                <header
                    v-if="showHeader"
                    class="relative z-10 pb-4 border-b-2 border-[#1b1d21]"
                    :class="headerAlign === 'center' ? 'flex flex-col items-center text-center gap-2' : 'flex items-center gap-4'"
                >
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
                        <div v-if="report.config.header_text" class="text-[11.5px] text-[#667085] mt-0.5">
                            {{ report.config.header_text }}
                        </div>
                    </div>
                </header>

                <!-- Judul & Meta Laporan -->
                <div class="relative z-10 text-center space-y-1">
                    <h2 class="text-base md:text-lg font-bold tracking-wide text-[#1b1d21]">
                        {{ report.config.title }}
                    </h2>
                    <p v-if="report.config.subtitle" class="text-[13px] text-[#555e6d]">
                        {{ report.config.subtitle }}
                    </p>
                </div>

                <dl class="relative z-10 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-1 text-[12.5px] border border-[#e4e7ec] rounded-md p-3 bg-[#fafafa]">
                    <div class="flex gap-2">
                        <dt class="w-28 text-[#667085]">Periode</dt>
                        <dd class="font-semibold font-sans tabular-nums">: {{ report.period_label }} ({{ report.period }})</dd>
                    </div>
                    <div class="flex gap-2">
                        <dt class="w-28 text-[#667085]">Status Periode</dt>
                        <dd class="font-semibold inline-flex items-center gap-1">
                            :
                            <Lock v-if="report.is_period_closed" class="w-3.5 h-3.5 text-amber-700 shrink-0" aria-hidden="true" />
                            {{ report.is_period_closed ? 'Tertutup (Dikunci)' : 'Aktif' }}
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
                <div class="relative z-10 grid grid-cols-2 md:grid-cols-4 border border-[#d0d5dd] rounded-md overflow-hidden bg-[#fafafa]">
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

                <!-- Rincian Transaksi (tanpa break-inside-avoid agar menyambung mulus) -->
                <section v-if="report.config.show_transactions" class="relative z-10 space-y-2">
                    <h3 class="text-[13.5px] font-bold border-b border-[#e4e7ec] pb-1 print:break-after-avoid">
                        Rincian Transaksi ({{ report.summary.posted_count }} aktif<template v-if="report.config.show_void_transactions && report.summary.void_count > 0">, {{ report.summary.void_count }} batal</template>)
                    </h3>
                    <table
                        class="w-full table-fixed border-collapse"
                        :class="orientation === 'portrait' ? 'text-[9.5px]' : 'text-[11px]'"
                    >
                        <thead>
                            <tr class="bg-[#f4f5f7]">
                                <th class="border border-[#d0d5dd] px-1.5 py-1.5 text-left w-[9%]">Tanggal</th>
                                <th class="border border-[#d0d5dd] px-1.5 py-1.5 text-left w-[10%]">No. Bukti</th>
                                <th class="border border-[#d0d5dd] px-1.5 py-1.5 text-left w-[21%]">Uraian</th>
                                <th class="border border-[#d0d5dd] px-1.5 py-1.5 text-left w-[10%]">Kategori</th>
                                <th class="border border-[#d0d5dd] px-1.5 py-1.5 text-left w-[7%]">Sumber</th>
                                <th class="border border-[#d0d5dd] px-1.5 py-1.5 text-left w-[9%]">Akun</th>
                                <th class="border border-[#d0d5dd] px-1.5 py-1.5 text-right w-[11%]">Masuk</th>
                                <th class="border border-[#d0d5dd] px-1.5 py-1.5 text-right w-[11%]">Keluar</th>
                                <th class="border border-[#d0d5dd] px-1.5 py-1.5 text-right w-[12%]">Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="report.config.show_opening_balance" class="bg-[#f9fafb] font-semibold">
                                <td class="border border-[#e4e7ec] px-1.5 py-1.5 font-sans tabular-nums break-words">{{ report.period }}-01</td>
                                <td class="border border-[#e4e7ec] px-1.5 py-1.5 font-sans tabular-nums text-[9.5px] break-words">SALDO AWAL</td>
                                <td colspan="6" class="border border-[#e4e7ec] px-1.5 py-1.5">Saldo awal periode {{ report.period_label }}</td>
                                <td class="border border-[#e4e7ec] px-1.5 py-1.5 text-right font-sans tabular-nums break-words">{{ formatRupiah(report.summary.opening_balance) }}</td>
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
                                <td class="border border-[#e4e7ec] px-1.5 py-1.5 font-sans tabular-nums text-[9.5px] break-words">{{ row.reference_no || `#${row.id}` }}</td>
                                <td class="border border-[#e4e7ec] px-1.5 py-1.5 break-words whitespace-normal">
                                    {{ row.description }}
                                    <span v-if="row.counterparty" class="block text-[9.5px] text-[#667085]">{{ row.counterparty }}</span>
                                    <span v-if="row.status === 'void' && row.void_reason" class="block text-[9.5px]">[BATAL: {{ row.void_reason }}]</span>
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
                            <tr class="bg-[#f4f5f7] font-bold break-inside-avoid">
                                <td colspan="6" class="border border-[#d0d5dd] px-1.5 py-1.5 text-right">Total Periode &amp; Saldo Akhir</td>
                                <td class="border border-[#d0d5dd] px-1.5 py-1.5 text-right font-sans tabular-nums text-[#047857] break-words">{{ formatRupiah(report.summary.total_in) }}</td>
                                <td class="border border-[#d0d5dd] px-1.5 py-1.5 text-right font-sans tabular-nums text-[#be123c] break-words">{{ formatRupiah(report.summary.total_out) }}</td>
                                <td class="border border-[#d0d5dd] px-1.5 py-1.5 text-right font-sans tabular-nums break-words">{{ formatRupiah(report.summary.closing_balance) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <!-- Rekap per Kategori -->
                <section v-if="report.config.show_category_recap" class="relative z-10 space-y-2">
                    <h3 class="text-[13.5px] font-bold border-b border-[#e4e7ec] pb-1 print:break-after-avoid">Rekap per Kategori</h3>
                    <table class="w-full table-fixed border-collapse text-[11.5px]">
                        <thead>
                            <tr class="bg-[#f4f5f7]">
                                <th class="border border-[#d0d5dd] px-2 py-1.5 text-left w-[18%]">Jenis</th>
                                <th class="border border-[#d0d5dd] px-2 py-1.5 text-left w-[48%]">Kategori</th>
                                <th class="border border-[#d0d5dd] px-2 py-1.5 text-right w-[12%]">Transaksi</th>
                                <th class="border border-[#d0d5dd] px-2 py-1.5 text-right w-[22%]">Total Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="report.category_recap.length === 0">
                                <td colspan="4" class="border border-[#e4e7ec] px-2 py-3 text-center text-[#667085]">Belum ada transaksi aktif.</td>
                            </tr>
                            <tr v-for="(item, idx) in report.category_recap" :key="idx" class="break-inside-avoid">
                                <td class="border border-[#e4e7ec] px-2 py-1.5">{{ item.type === 'in' ? 'Kas Masuk' : 'Kas Keluar' }}</td>
                                <td class="border border-[#e4e7ec] px-2 py-1.5 break-words">{{ item.category_name }}</td>
                                <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums">{{ item.count }}</td>
                                <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums font-medium">{{ formatRupiah(item.total) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <!-- Rekap per Akun -->
                <section v-if="report.config.show_account_recap" class="relative z-10 space-y-2">
                    <h3 class="text-[13.5px] font-bold border-b border-[#e4e7ec] pb-1 print:break-after-avoid">Rekap per Akun Kas &amp; Rekening</h3>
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
                            <tr v-for="acc in report.account_recap" :key="acc.id" class="break-inside-avoid">
                                <td class="border border-[#e4e7ec] px-2 py-1.5 font-medium break-words">{{ acc.name }}</td>
                                <td class="border border-[#e4e7ec] px-2 py-1.5">{{ acc.type === 'bank' ? 'Rekening' : 'Kas Tunai' }}</td>
                                <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums break-words">{{ formatRupiah(acc.opening_balance) }}</td>
                                <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums text-[#047857] break-words">{{ formatRupiah(acc.period_in) }}</td>
                                <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums text-[#be123c] break-words">{{ formatRupiah(acc.period_out) }}</td>
                                <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums font-bold break-words">{{ formatRupiah(acc.closing_balance) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <!-- Rekap Arus per Sumber Dana -->
                <section v-if="report.config.show_fund_source_recap" class="relative z-10 space-y-2">
                    <h3 class="text-[13.5px] font-bold border-b border-[#e4e7ec] pb-1 print:break-after-avoid">Rekap Arus per Sumber Dana</h3>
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
                            <tr v-for="(src, idx) in report.fund_source_recap" :key="idx" class="break-inside-avoid">
                                <td class="border border-[#e4e7ec] px-2 py-1.5 font-medium break-words">{{ src.fund_source_name }}</td>
                                <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums">{{ src.count }}</td>
                                <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums text-[#047857] break-words">{{ formatRupiah(src.total_in) }}</td>
                                <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums text-[#be123c] break-words">{{ formatRupiah(src.total_out) }}</td>
                                <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums font-medium break-words">{{ formatRupiah(src.net_flow) }}</td>
                            </tr>
                        </tbody>
                    </table>
                    <p class="text-[11px] text-[#667085]">
                        Catatan: Rekap per sumber dana hanya memuat arus masuk dan keluar periode berjalan (tanpa saldo berjalan terpisah).
                    </p>
                </section>

                <!-- Daftar Nomor Bukti & Lampiran -->
                <section v-if="report.config.show_attachment_list" class="relative z-10 space-y-2">
                    <h3 class="text-[13.5px] font-bold border-b border-[#e4e7ec] pb-1 print:break-after-avoid">Daftar Nomor Bukti &amp; Lampiran</h3>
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
                            <tr v-for="item in report.attachment_list" :key="item.transaction_id" class="break-inside-avoid">
                                <td class="border border-[#e4e7ec] px-2 py-1.5 font-sans tabular-nums text-[10.5px] break-words">{{ item.reference_no }}</td>
                                <td class="border border-[#e4e7ec] px-2 py-1.5 font-sans tabular-nums break-words">{{ formatDateId(item.trx_date) }}</td>
                                <td class="border border-[#e4e7ec] px-2 py-1.5 break-words">{{ item.description }}</td>
                                <td class="border border-[#e4e7ec] px-2 py-1.5 text-right font-sans tabular-nums break-words">{{ formatRupiah(item.amount) }}</td>
                                <td class="border border-[#e4e7ec] px-2 py-1.5 text-[10.5px] break-words">
                                    <template v-if="item.files.length > 0">
                                        {{ item.files.map((f) => f.original_name).join(', ') }}
                                    </template>
                                    <span v-else class="text-[#667085]">Tanpa berkas</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <!-- Blok Tanda Tangan -->
                <div class="relative z-10 grid grid-cols-2 gap-6 pt-6 text-center text-[12.5px] break-inside-avoid">
                    <div>
                        <p class="whitespace-pre-line">{{ report.signers.left_label }}</p>
                        <div class="h-16"></div>
                        <p class="font-bold underline">{{ report.signers.left_name || '______________________' }}</p>
                    </div>
                    <div>
                        <p v-if="showTimestamp" class="text-[11px] text-[#667085] mb-0.5">Dicetak pada {{ report.generated_at }}</p>
                        <p class="whitespace-pre-line">{{ report.signers.right_label }}</p>
                        <div class="h-12"></div>
                        <p class="font-bold underline">{{ report.signers.right_name || '______________________' }}</p>
                    </div>
                </div>

                <!-- Lampiran Foto Bukti Transaksi -->
                <section
                    v-if="report.config.show_attachment_images !== false && attachmentImages.length > 0"
                    class="relative z-10 pt-6 border-t-2 border-[#d0d5dd] print:border-t-0 print:pt-0 print:break-before-page space-y-3"
                >
                    <div class="text-center space-y-0.5 print:break-after-avoid">
                        <h3 class="text-base font-bold tracking-wide text-[#1b1d21]">LAMPIRAN FOTO BUKTI TRANSAKSI</h3>
                        <p class="text-[12px] text-[#555e6d]">{{ report.period_label }} · {{ attachmentImages.length }} foto bukti terlampir</p>
                    </div>

                    <div
                        class="grid gap-3"
                        :class="orientation === 'portrait' ? 'grid-cols-2' : 'grid-cols-2 md:grid-cols-3 print:grid-cols-3'"
                    >
                        <figure
                            v-for="img in attachmentImages"
                            :key="img.id"
                            class="border border-[#d0d5dd] rounded-md p-2 bg-[#fafafa] break-inside-avoid space-y-1.5"
                        >
                            <div class="bg-white border border-[#e4e7ec] rounded p-1 flex items-center justify-center h-44">
                                <img :src="img.url" :alt="img.original_name" class="max-h-full max-w-full object-contain" loading="lazy" />
                            </div>
                            <figcaption class="text-[10.5px] leading-snug text-[#555e6d] space-y-0.5">
                                <div class="font-bold text-[#1b1d21] font-sans tabular-nums">{{ img.reference_no }} · {{ formatDateId(img.trx_date) }}</div>
                                <div class="line-clamp-2">{{ img.description }}</div>
                                <div class="font-sans tabular-nums">
                                    <strong class="text-[#1b1d21]">{{ formatRupiah(img.amount) }}</strong> · {{ img.original_name }}
                                </div>
                            </figcaption>
                        </figure>
                    </div>
                </section>

                <!-- Footer -->
                <footer
                    v-if="showFooter && (report.config.footer_note || showTimestamp || showPageNumbers)"
                    class="relative z-10 pt-4 border-t border-dashed border-[#d0d5dd] flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#667085]"
                >
                    <span>
                        <template v-if="report.config.footer_note">{{ report.config.footer_note }}</template>
                        <template v-if="report.config.footer_note && showTimestamp"> · </template>
                        <template v-if="showTimestamp">Dicetak {{ report.generated_at }}</template>
                    </span>
                    <span v-if="showPageNumbers" class="font-sans tabular-nums text-[10.5px]">
                        Nomor halaman otomatis muncul saat ekspor PDF
                    </span>
                </footer>
            </article>
        </div>
    </AppLayout>
</template>
