<script setup lang="ts">
import { DonutChart, GroupedBarChart, UiProgress } from '@/components/ui/kit';
import type { BudgetSummary } from '@/types';
import { formatRupiah, formatRupiahCompact } from '@/utils/format';
import { Head, Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    ArrowRight,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Clock3,
    FileSpreadsheet,
    Grid2X2,
    Layers,
    Lock,
    Maximize2,
    Minimize2,
    Moon,
    Printer,
    ScanLine,
    ShieldCheck,
    Sun,
    X,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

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

interface AccountBalanceRow {
    id: number;
    name: string;
    type: 'bank' | 'cash';
    closing_balance: number;
}

const props = defineProps<{
    school: {
        name: string;
        address: string;
        logo_url: string | null;
        treasurer_name: string;
        principal_name: string;
    };
    period: string;
    period_label: string;
    financial: {
        opening_balance: number;
        total_in: number;
        total_out: number;
        closing_balance: number;
        posted_count: number;
        monthly_cashflow: CashflowBucket[];
        top_expense_categories?: TopExpenseCategory[];
        account_balances: AccountBalanceRow[];
    };
    budget: BudgetSummary;
    metrics: {
        total_transactions: number;
        total_attachments: number;
        confirmed_ocr_scans: number;
        active_accounts_count: number;
        active_fund_sources_count: number;
        roles: {
            admin: number;
            bendahara: number;
            pembaca: number;
        };
        ocr_enabled: boolean;
        receipt_required_threshold: number;
    };
}>();

const slides = [
    { id: 'cover', title: 'Sampul' },
    { id: 'comparison', title: 'Perbandingan' },
    { id: 'workflow', title: 'Alur Bulanan' },
    { id: 'ocr', title: 'Pindai Kuitansi' },
    { id: 'cashflow', title: 'Kondisi Kas' },
    { id: 'budget', title: 'Kendali Anggaran' },
    { id: 'archive', title: 'Arsip & Laporan' },
    { id: 'governance', title: 'Tata Kelola' },
    { id: 'closing', title: 'Penutup' },
] as const;

const currentSlide = ref(0);
const direction = ref<'next' | 'prev'>('next');
const deckTheme = ref<'light' | 'dark'>('light');
const overviewOpen = ref(false);
const isFullscreen = ref(false);
const touchStartX = ref<number | null>(null);

const totalSlides = slides.length;
const activeSlideMeta = computed(() => slides[currentSlide.value]);
const isDark = computed(() => deckTheme.value === 'dark');

const slideNumberText = computed(
    () => `${String(currentSlide.value + 1).padStart(2, '0')} / ${String(totalSlides).padStart(2, '0')}`,
);

const okBudgetCount = computed(() =>
    props.budget.rows.filter((row) => row.status === 'ok').length,
);

const topBudgetRows = computed(() =>
    [...props.budget.rows]
        .sort((a, b) => b.usage_pct - a.usage_pct)
        .slice(0, 5),
);

const monthlyCategories = computed(() =>
    props.financial.monthly_cashflow.map((m) => m.label),
);
const monthlySeries = computed(() => [
    { name: 'Kas Masuk', data: props.financial.monthly_cashflow.map((m) => m.total_in), color: '#047857' },
    { name: 'Kas Keluar', data: props.financial.monthly_cashflow.map((m) => m.total_out), color: '#be123c' },
]);
const expenseDonutItems = computed(() =>
    (props.financial.top_expense_categories ?? []).map((cat) => ({
        label: cat.category_name,
        value: cat.total,
        sublabel: `${cat.count} transaksi`,
    })),
);

const netSurplus = computed(() => props.financial.total_in - props.financial.total_out);
const schoolInitials = computed(() => {
    const words = props.school.name.trim().split(/\s+/).filter(Boolean);
    return words.slice(0, 2).map((w) => w[0]?.toUpperCase() ?? '').join('') || 'KS';
});

const comparisonRows = [
    {
        topic: 'Perhitungan saldo',
        before: 'Rumus manual di lembar terpisah, rawan selisih saat disalin antar bulan.',
        after: 'Saldo berjalan dihitung otomatis dari satu Buku Kas utama.',
    },
    {
        topic: 'Penyimpanan nota',
        before: 'Kertas struk mudah pudar, terselip, atau lama dicari ketika diperiksa.',
        after: 'Foto nota dan PDF tersambung langsung ke baris transaksi di Galeri Bukti.',
    },
    {
        topic: 'Laporan bulanan',
        before: 'Rekap kategori dan tanda tangan harus disusun ulang setiap akhir bulan.',
        after: 'Unduh PDF (tegak atau mendatar) dan Excel kapan saja dari data berjalan.',
    },
    {
        topic: 'Jejak perubahan',
        before: 'Sulit mengetahui siapa yang mengoreksi angka atau membatalkan catatan.',
        after: 'Riwayat aktivitas menyimpan nilai sebelum dan sesudah lengkap dengan waktu WIB.',
    },
];

const workflowRows = [
    {
        step: 'Langkah 1',
        title: 'Catat transaksi harian atau foto kuitansi',
        detail: 'Input kas masuk, kas keluar, transfer antar akun, atau unggah 1 sampai 5 foto nota. Nomor bukti dibuat otomatis bila dikosongkan.',
    },
    {
        step: 'Langkah 2',
        title: 'Pantau saldo berjalan dan serapan anggaran',
        detail: 'Setiap transaksi aktif langsung memperbarui Dashboard, indikator Kesehatan Kas, serta peringatan pagu di halaman Anggaran.',
    },
    {
        step: 'Langkah 3',
        title: 'Tutup periode lalu terbitkan laporan resmi',
        detail: 'Kunci bulan yang sudah selesai agar angka aman dari perubahan tak sengaja, kemudian cetak laporan PDF atau simpan Excel.',
    },
];

const outputFormats = [
    {
        num: '01',
        title: 'PDF siap cetak (tegak dan mendatar)',
        desc: 'Memuat kop sekolah, nomor halaman otomatis, watermark opsional, blok tanda tangan, serta lampiran foto bukti.',
    },
    {
        num: '02',
        title: 'Excel (.xlsx) untuk olah data',
        desc: 'Berisi rincian transaksi, rekap kategori, rekap akun, dan arus sumber dana dalam struktur kolom rapi.',
    },
    {
        num: '03',
        title: 'Template laporan fleksibel',
        desc: 'Atur tampilan header, footer, logo, dan bagian rekap sesuai kebutuhan sekolah atau komite.',
    },
];

function goToSlide(index: number) {
    const clamped = Math.max(0, Math.min(totalSlides - 1, index));
    if (clamped === currentSlide.value) {
        overviewOpen.value = false;
        return;
    }
    direction.value = clamped > currentSlide.value ? 'next' : 'prev';
    currentSlide.value = clamped;
    overviewOpen.value = false;
}

function nextSlide() {
    if (currentSlide.value < totalSlides - 1) goToSlide(currentSlide.value + 1);
}

function prevSlide() {
    if (currentSlide.value > 0) goToSlide(currentSlide.value - 1);
}

async function toggleFullscreen() {
    try {
        if (!document.fullscreenElement) {
            await document.documentElement.requestFullscreen();
        } else {
            await document.exitFullscreen();
        }
    } catch {
        // Abaikan jika browser membatasi mode layar penuh.
    }
}

function onFullscreenChange() {
    isFullscreen.value = Boolean(document.fullscreenElement);
}

function printDeck() {
    window.print();
}

function onTouchStart(event: TouchEvent) {
    touchStartX.value = event.changedTouches[0]?.clientX ?? null;
}

function onTouchEnd(event: TouchEvent) {
    if (touchStartX.value === null) return;
    const endX = event.changedTouches[0]?.clientX ?? touchStartX.value;
    const delta = endX - touchStartX.value;
    touchStartX.value = null;
    if (Math.abs(delta) < 55) return;
    if (delta < 0) nextSlide();
    else prevSlide();
}

function onKeydown(event: KeyboardEvent) {
    const tag = document.activeElement?.tagName;
    if (tag === 'INPUT' || tag === 'TEXTAREA') return;

    if (event.key === 'Escape') {
        if (overviewOpen.value) overviewOpen.value = false;
        return;
    }

    if (overviewOpen.value) return;

    if (event.key === 'ArrowRight' || event.key === 'PageDown' || event.key === ' ') {
        event.preventDefault();
        nextSlide();
    } else if (event.key === 'ArrowLeft' || event.key === 'PageUp') {
        event.preventDefault();
        prevSlide();
    } else if (event.key === 'Home') {
        event.preventDefault();
        goToSlide(0);
    } else if (event.key === 'End') {
        event.preventDefault();
        goToSlide(totalSlides - 1);
    } else if (event.key.toLowerCase() === 'f') {
        event.preventDefault();
        toggleFullscreen();
    } else if (event.key.toLowerCase() === 'g') {
        event.preventDefault();
        overviewOpen.value = !overviewOpen.value;
    }
}

onMounted(() => {
    window.addEventListener('keydown', onKeydown);
    document.addEventListener('fullscreenchange', onFullscreenChange);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    document.removeEventListener('fullscreenchange', onFullscreenChange);
});
</script>

<template>
    <div
        class="presentation-root h-screen w-screen overflow-hidden flex flex-col print:h-auto print:w-auto print:overflow-visible"
        :class="isDark ? 'dark bg-[#0f1115] text-[#eff1f4]' : 'bg-[#fafaf9] text-[#1b1d21]'"
        @touchstart.passive="onTouchStart"
        @touchend.passive="onTouchEnd"
    >
        <Head :title="`Presentasi · ${school.name}`" />

        <!-- Top Chrome Solid (tanpa blur berlebih) -->
        <header
            class="h-14 shrink-0 px-4 md:px-8 flex items-center justify-between gap-3 border-b no-print"
            :class="isDark ? 'border-[#23272e] bg-[#0f1115]' : 'border-[#e5e7eb] bg-[#fafaf9]'"
        >
            <div class="flex items-center gap-3 min-w-0">
                <Link
                    href="/dashboard"
                    class="inline-flex items-center gap-1.5 rounded-[var(--radius-sm)] px-2.5 py-1.5 text-[12.5px] font-medium border transition shrink-0"
                    :class="isDark
                        ? 'border-[#2c313a] bg-[#161920] text-[#d0d5dd] hover:bg-[#1f232b]'
                        : 'border-[#d4d4d8] bg-white text-[#27272a] hover:bg-[#f4f4f5]'"
                >
                    <ArrowLeft class="w-3.5 h-3.5" aria-hidden="true" />
                    <span class="hidden sm:inline">Kembali ke Dashboard</span>
                </Link>

                <span class="h-4 w-px shrink-0" :class="isDark ? 'bg-[#2c313a]' : 'bg-[#d4d4d8]'" aria-hidden="true" />

                <div class="flex items-center gap-2 min-w-0">
                    <img
                        v-if="school.logo_url"
                        :src="school.logo_url"
                        :alt="`Logo ${school.name}`"
                        width="24"
                        height="24"
                        class="w-6 h-6 rounded object-contain bg-white shrink-0"
                    />
                    <span
                        v-else
                        class="w-6 h-6 rounded-[var(--radius-xs)] bg-[#266df0] text-white grid place-items-center text-[10px] font-bold shrink-0"
                        aria-hidden="true"
                    >
                        {{ schoolInitials }}
                    </span>
                    <span class="truncate text-[13px] font-semibold">{{ school.name }}</span>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <span class="hidden md:inline text-[12px]" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">
                    {{ activeSlideMeta.title }}
                </span>

                <span
                    class="px-2.5 py-1 rounded-[var(--radius-xs)] text-[12px] font-semibold font-sans tabular-nums border"
                    :class="isDark
                        ? 'border-[#2c313a] bg-[#161920] text-[#eff1f4]'
                        : 'border-[#e4e4e7] bg-white text-[#1b1d21]'"
                >
                    {{ slideNumberText }}
                </span>

                <button
                    type="button"
                    :aria-label="isDark ? 'Ganti ke tema terang' : 'Ganti ke tema gelap'"
                    :title="isDark ? 'Tema terang' : 'Tema gelap'"
                    class="h-8 w-8 rounded-[var(--radius-sm)] grid place-items-center border transition"
                    :class="isDark ? 'border-[#2c313a] bg-[#161920] hover:bg-[#1f232b]' : 'border-[#d4d4d8] bg-white hover:bg-[#f4f4f5]'"
                    @click="deckTheme = isDark ? 'light' : 'dark'"
                >
                    <Sun v-if="isDark" class="w-4 h-4" aria-hidden="true" />
                    <Moon v-else class="w-4 h-4" aria-hidden="true" />
                </button>

                <button
                    type="button"
                    aria-label="Lihat semua slide"
                    title="Daftar slide (G)"
                    class="h-8 w-8 rounded-[var(--radius-sm)] grid place-items-center border transition"
                    :class="isDark ? 'border-[#2c313a] bg-[#161920] hover:bg-[#1f232b]' : 'border-[#d4d4d8] bg-white hover:bg-[#f4f4f5]'"
                    @click="overviewOpen = true"
                >
                    <Grid2X2 class="w-4 h-4" aria-hidden="true" />
                </button>

                <button
                    type="button"
                    aria-label="Cetak presentasi"
                    title="Cetak atau simpan PDF"
                    class="h-8 w-8 rounded-[var(--radius-sm)] grid place-items-center border transition"
                    :class="isDark ? 'border-[#2c313a] bg-[#161920] hover:bg-[#1f232b]' : 'border-[#d4d4d8] bg-white hover:bg-[#f4f4f5]'"
                    @click="printDeck"
                >
                    <Printer class="w-4 h-4" aria-hidden="true" />
                </button>

                <button
                    type="button"
                    :aria-label="isFullscreen ? 'Keluar layar penuh' : 'Layar penuh'"
                    title="Layar penuh (F)"
                    class="h-8 w-8 rounded-[var(--radius-sm)] grid place-items-center border transition"
                    :class="isDark ? 'border-[#2c313a] bg-[#161920] hover:bg-[#1f232b]' : 'border-[#d4d4d8] bg-white hover:bg-[#f4f4f5]'"
                    @click="toggleFullscreen"
                >
                    <Minimize2 v-if="isFullscreen" class="w-4 h-4" aria-hidden="true" />
                    <Maximize2 v-else class="w-4 h-4" aria-hidden="true" />
                </button>
            </div>
        </header>

        <!-- Stage Utama -->
        <main class="flex-1 min-h-0 flex items-center justify-center px-5 py-6 md:px-10 md:py-10 overflow-y-auto print:block print:p-0 print:overflow-visible">
            <Transition
                :name="direction === 'next' ? 'slide-next' : 'slide-prev'"
                mode="out-in"
            >
                <div :key="currentSlide" class="w-full max-w-[1120px] mx-auto no-print">
                    <!-- SLIDE 1: ASYMMETRIC EDITORIAL COVER -->
                    <section v-if="currentSlide === 0" class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                        <div class="lg:col-span-7 space-y-5">
                            <p class="text-[13px] font-semibold tracking-wide text-[#266df0]">
                                Laporan Sistem dan Kondisi Kas: {{ period_label }}
                            </p>
                            <h1 class="text-4xl sm:text-5xl lg:text-[54px] font-bold tracking-tight leading-[1.08]">
                                Buku Kas Sekolah
                            </h1>
                            <p class="text-xl font-medium" :class="isDark ? 'text-[#d0d5dd]' : 'text-[#3f3f46]'">
                                {{ school.name }}
                            </p>
                            <p class="text-[15px] leading-relaxed max-w-xl" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">
                                Ringkasan tata kelola keuangan satu pintu untuk Kepala Sekolah, dewan guru, dan komite. Seluruh angka di deck ini diambil langsung dari buku kas aktif.
                            </p>
                            <div class="pt-3 flex flex-wrap items-center gap-6 border-t" :class="isDark ? 'border-[#23272e]' : 'border-[#e4e4e7]'">
                                <div>
                                    <div class="text-2xl font-bold font-sans tabular-nums">{{ metrics.total_transactions }}</div>
                                    <div class="text-[12px]" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">Transaksi aktif</div>
                                </div>
                                <div class="h-8 w-px" :class="isDark ? 'bg-[#23272e]' : 'bg-[#e4e4e7]'" aria-hidden="true" />
                                <div>
                                    <div class="text-2xl font-bold font-sans tabular-nums">{{ metrics.total_attachments }}</div>
                                    <div class="text-[12px]" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">Berkas bukti digital</div>
                                </div>
                                <div class="h-8 w-px" :class="isDark ? 'bg-[#23272e]' : 'bg-[#e4e4e7]'" aria-hidden="true" />
                                <div>
                                    <div class="text-2xl font-bold font-sans tabular-nums">{{ metrics.active_accounts_count }}</div>
                                    <div class="text-[12px]" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">Akun kas aktif</div>
                                </div>
                            </div>
                        </div>

                        <!-- Live Financial Snapshot Sheet -->
                        <div
                            class="lg:col-span-5 rounded-[var(--radius-lg)] border p-6 space-y-5 shadow-attio-sm"
                            :class="isDark ? 'border-[#2c313a] bg-[#161920]' : 'border-[#e4e4e7] bg-white'"
                        >
                            <div class="flex items-start justify-between gap-3 pb-4 border-b" :class="isDark ? 'border-[#23272e]' : 'border-[#eceef2]'">
                                <div>
                                    <div class="text-[11.5px] font-medium" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">Ringkasan Periode</div>
                                    <div class="text-[16px] font-semibold mt-0.5">{{ period_label }}</div>
                                </div>
                                <img
                                    v-if="school.logo_url"
                                    :src="school.logo_url"
                                    :alt="`Logo ${school.name}`"
                                    width="40"
                                    height="40"
                                    class="w-10 h-10 rounded-[var(--radius-sm)] object-contain bg-white p-1 border border-[#e4e4e7] shrink-0"
                                />
                            </div>

                            <div>
                                <div class="text-[12px]" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">Saldo Akhir Gabungan</div>
                                <div class="text-3xl font-bold font-sans tabular-nums tracking-tight mt-1 text-[#266df0]">
                                    {{ formatRupiah(financial.closing_balance) }}
                                </div>
                            </div>

                            <div class="space-y-2.5 text-[13px] pt-2 border-t font-sans tabular-nums" :class="isDark ? 'border-[#23272e]' : 'border-[#eceef2]'">
                                <div class="flex items-center justify-between gap-2">
                                    <span :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">Saldo awal</span>
                                    <span class="font-medium">{{ formatRupiah(financial.opening_balance) }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">Kas masuk</span>
                                    <span class="font-semibold text-[var(--in-fg)]">+{{ formatRupiah(financial.total_in) }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">Kas keluar</span>
                                    <span class="font-semibold text-[var(--out-fg)]">-{{ formatRupiah(financial.total_out) }}</span>
                                </div>
                            </div>

                            <div v-if="school.address" class="pt-3 border-t text-[11.5px]" :class="isDark ? 'border-[#23272e] text-[#828b99]' : 'border-[#eceef2] text-[#71717a]'">
                                {{ school.address }}
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 2: HAIRLINE LEDGER COMPARISON TABLE -->
                    <section v-else-if="currentSlide === 1" class="space-y-7">
                        <div class="max-w-2xl space-y-2">
                            <h2 class="text-3xl sm:text-4xl font-bold tracking-tight">Mengapa beralih ke pembukuan terpadu</h2>
                            <p class="text-[14.5px]" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">
                                Perbandingan singkat pekerjaan bendahara sebelum dan sesudah menggunakan Buku Kas Sekolah.
                            </p>
                        </div>

                        <div
                            class="rounded-[var(--radius-lg)] border overflow-hidden"
                            :class="isDark ? 'border-[#2c313a] bg-[#161920]' : 'border-[#e4e4e7] bg-white'"
                        >
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse text-[14px]">
                                    <thead>
                                        <tr class="border-b" :class="isDark ? 'border-[#2c313a] bg-[#1b1f27]' : 'border-[#e4e4e7] bg-[#f4f4f5]'">
                                            <th class="py-3.5 px-5 font-semibold w-[22%]">Aspek</th>
                                            <th class="py-3.5 px-5 font-semibold w-[39%] text-[var(--out-fg)]">Pencatatan manual</th>
                                            <th class="py-3.5 px-5 font-semibold w-[39%] text-[var(--in-fg)]">Buku Kas Sekolah</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y" :class="isDark ? 'divide-[#23272e]' : 'divide-[#eceef2]'">
                                        <tr v-for="row in comparisonRows" :key="row.topic">
                                            <td class="py-4 px-5 font-semibold align-top">{{ row.topic }}</td>
                                            <td class="py-4 px-5 align-top leading-relaxed" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">{{ row.before }}</td>
                                            <td class="py-4 px-5 align-top leading-relaxed font-medium">{{ row.after }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 3: ASYMMETRIC HORIZONTAL WORKFLOW LIST -->
                    <section v-else-if="currentSlide === 2" class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                        <div class="lg:col-span-4 space-y-3">
                            <h2 class="text-3xl sm:text-4xl font-bold tracking-tight leading-tight">Ritme kerja bulanan yang sederhana</h2>
                            <p class="text-[14.5px] leading-relaxed" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">
                                Tidak perlu menguasai akuntansi ganda. Cukup catat arus kas harian, periksa bukti, lalu tutup buku setiap akhir bulan.
                            </p>
                        </div>

                        <div class="lg:col-span-8 divide-y border-t border-b" :class="isDark ? 'divide-[#23272e] border-[#23272e]' : 'divide-[#e4e4e7] border-[#e4e4e7]'">
                            <div
                                v-for="item in workflowRows"
                                :key="item.step"
                                class="py-6 grid grid-cols-1 sm:grid-cols-12 gap-2 sm:gap-5 items-baseline"
                            >
                                <div class="sm:col-span-3 text-[12.5px] font-semibold text-[#266df0] font-sans tabular-nums">
                                    {{ item.step }}
                                </div>
                                <div class="sm:col-span-9 space-y-1.5">
                                    <h3 class="text-[18px] font-semibold">{{ item.title }}</h3>
                                    <p class="text-[14px] leading-relaxed" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">
                                        {{ item.detail }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 4: RECEIPT TO VERIFIED RECORD -->
                    <section v-else-if="currentSlide === 3" class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                        <div class="lg:col-span-5 space-y-4">
                            <h2 class="text-3xl sm:text-4xl font-bold tracking-tight leading-tight">Foto kuitansi, periksa, lalu simpan</h2>
                            <p class="text-[14.5px] leading-relaxed" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">
                                Fitur pindai membantu menyalin nama toko, tanggal, dan nominal dari nota. Bendahara tetap wajib mencentang verifikasi sebelum masuk ke Buku Kas.
                            </p>
                            <div class="space-y-2.5 pt-2 text-[13.5px]">
                                <div class="flex items-start gap-2.5">
                                    <ScanLine class="w-4 h-4 text-[#266df0] shrink-0 mt-0.5" aria-hidden="true" />
                                    <span>Unggah hingga 5 lembar foto per transaksi langsung dari kamera.</span>
                                </div>
                                <div class="flex items-start gap-2.5">
                                    <CheckCircle2 class="w-4 h-4 text-[var(--in-fg)] shrink-0 mt-0.5" aria-hidden="true" />
                                    <span>Mengubah angka otomatis membatalkan centang konfirmasi agar tidak terlewat.</span>
                                </div>
                                <div class="flex items-start gap-2.5">
                                    <Lock class="w-4 h-4 text-[var(--warn-fg)] shrink-0 mt-0.5" aria-hidden="true" />
                                    <span>Status saat ini: <strong>{{ metrics.ocr_enabled ? 'OCR aktif' : 'Mode input manual' }}</strong> ({{ metrics.confirmed_ocr_scans }} hasil pindai selesai).</span>
                                </div>
                            </div>
                        </div>

                        <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-4 items-stretch">
                            <!-- Contoh Nota Kertas -->
                            <div
                                class="rounded-[var(--radius-md)] border border-dashed p-5 flex flex-col justify-between gap-4 font-sans tabular-nums"
                                :class="isDark ? 'border-[#3a414e] bg-[#161920]' : 'border-[#cbd5e1] bg-white'"
                            >
                                <div class="space-y-3">
                                    <div class="pb-2 border-b text-[11px] font-semibold" :class="isDark ? 'border-[#2c313a] text-[#9aa2ae]' : 'border-[#e4e4e7] text-[#52525b]'">
                                        Contoh ilustrasi struk
                                    </div>
                                    <div class="text-[14px] font-bold">Toko ATK Harapan</div>
                                    <div class="space-y-1.5 text-[12.5px]" :class="isDark ? 'text-[#d0d5dd]' : 'text-[#3f3f46]'">
                                        <div class="flex justify-between gap-2"><span>Kertas HVS A4 (3 rim)</span><span>Rp165.000</span></div>
                                        <div class="flex justify-between gap-2"><span>Spidol papan (1 lusin)</span><span>Rp85.000</span></div>
                                    </div>
                                </div>
                                <div class="pt-3 border-t flex justify-between text-[13.5px] font-bold" :class="isDark ? 'border-[#2c313a]' : 'border-[#e4e4e7]'">
                                    <span>Total</span>
                                    <span>Rp250.000</span>
                                </div>
                            </div>

                            <!-- Hasil Draf Terverifikasi -->
                            <div
                                class="rounded-[var(--radius-md)] border p-5 space-y-3"
                                :class="isDark ? 'border-[#2c313a] bg-[#161920]' : 'border-[#e4e4e7] bg-white'"
                            >
                                <div class="pb-2 border-b flex items-center justify-between text-[11.5px] font-semibold" :class="isDark ? 'border-[#2c313a]' : 'border-[#e4e4e7]'">
                                    <span>Draf siap periksa</span>
                                    <span class="text-[var(--in-fg)]">Perlu konfirmasi</span>
                                </div>
                                <dl class="space-y-2.5 text-[13px]">
                                    <div>
                                        <dt class="text-[11px]" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">Pihak terkait</dt>
                                        <dd class="font-semibold">Toko ATK Harapan</dd>
                                    </div>
                                    <div>
                                        <dt class="text-[11px]" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">Nominal</dt>
                                        <dd class="font-semibold font-sans tabular-nums">Rp250.000</dd>
                                    </div>
                                    <div>
                                        <dt class="text-[11px]" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">Saran kategori</dt>
                                        <dd class="font-semibold">ATK &amp; Perlengkapan</dd>
                                    </div>
                                    <div class="pt-2 border-t text-[11.5px]" :class="isDark ? 'border-[#23272e] text-[#9aa2ae]' : 'border-[#eceef2] text-[#52525b]'">
                                        Batas wajib bukti saat ini: <strong class="font-sans tabular-nums">{{ formatRupiah(metrics.receipt_required_threshold) }}</strong>
                                    </div>
                                </dl>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 5: LIVE FINANCIALS (FOCAL BALANCE + CHARTS) -->
                    <section v-else-if="currentSlide === 4" class="space-y-5">
                        <div class="flex flex-wrap items-end justify-between gap-4 pb-4 border-b" :class="isDark ? 'border-[#23272e]' : 'border-[#e4e4e7]'">
                            <div>
                                <div class="text-[12.5px] font-medium" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">
                                    Saldo akhir gabungan: {{ period_label }}
                                </div>
                                <h2 class="text-3xl sm:text-4xl font-bold font-sans tabular-nums tracking-tight mt-0.5 text-[#266df0]">
                                    {{ formatRupiah(financial.closing_balance) }}
                                </h2>
                            </div>
                            <div class="flex flex-wrap items-center gap-5 text-[13px] font-sans tabular-nums">
                                <div>
                                    <div class="text-[11px]" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">Kas masuk</div>
                                    <div class="font-semibold text-[var(--in-fg)]">+{{ formatRupiah(financial.total_in) }}</div>
                                </div>
                                <div>
                                    <div class="text-[11px]" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">Kas keluar</div>
                                    <div class="font-semibold text-[var(--out-fg)]">-{{ formatRupiah(financial.total_out) }}</div>
                                </div>
                                <div>
                                    <div class="text-[11px]" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">Selisih periode</div>
                                    <div class="font-semibold" :class="netSurplus >= 0 ? 'text-[var(--in-fg)]' : 'text-[var(--out-fg)]'">
                                        {{ netSurplus >= 0 ? '+' : '-' }}{{ formatRupiah(Math.abs(netSurplus)) }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-5 gap-5">
                            <div
                                class="lg:col-span-3 rounded-[var(--radius-lg)] border p-5 space-y-2"
                                :class="isDark ? 'border-[#2c313a] bg-[#161920]' : 'border-[#e4e4e7] bg-white'"
                            >
                                <div class="text-[13.5px] font-semibold">Arus kas masuk dan keluar, 6 bulan terakhir</div>
                                <GroupedBarChart
                                    :categories="monthlyCategories"
                                    :series="monthlySeries"
                                    :height="200"
                                    :format-value="formatRupiah"
                                    :format-axis="formatRupiahCompact"
                                    show-net-diff
                                />
                            </div>
                            <div
                                class="lg:col-span-2 rounded-[var(--radius-lg)] border p-5 space-y-2"
                                :class="isDark ? 'border-[#2c313a] bg-[#161920]' : 'border-[#e4e4e7] bg-white'"
                            >
                                <div class="text-[13.5px] font-semibold">Porsi pengeluaran terbesar {{ period_label }}</div>
                                <DonutChart
                                    :items="expenseDonutItems"
                                    center-label="Total keluar"
                                    :format-value="formatRupiah"
                                    :size="140"
                                    :thickness="20"
                                    empty-text="Belum ada pengeluaran bulan ini."
                                />
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 6: LIVE BUDGET & TOP CATEGORIES -->
                    <section v-else-if="currentSlide === 5" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                        <div class="lg:col-span-5 space-y-5">
                            <div class="space-y-1.5">
                                <h2 class="text-3xl sm:text-4xl font-bold tracking-tight leading-tight">Kendali anggaran {{ budget.period_label }}</h2>
                                <p class="text-[14px]" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">
                                    Realisasi dihitung dari pengeluaran aktif non-transfer dibandingkan pagu yang ditetapkan.
                                </p>
                            </div>

                            <div
                                class="rounded-[var(--radius-lg)] border p-5 space-y-3"
                                :class="isDark ? 'border-[#2c313a] bg-[#161920]' : 'border-[#e4e4e7] bg-white'"
                            >
                                <div class="flex flex-wrap justify-between gap-2 text-[13px] font-sans tabular-nums">
                                    <span>Terpakai <strong>{{ formatRupiah(budget.total_realized) }}</strong></span>
                                    <span :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">Pagu <strong>{{ formatRupiah(budget.total_budget) }}</strong></span>
                                </div>
                                <UiProgress
                                    :value="budget.overall_pct"
                                    label="Serapan total"
                                    show-actual-value
                                    :max-decimals="1"
                                    :variant="budget.overall_pct >= 100 ? 'danger' : budget.overall_pct >= 80 ? 'warning' : 'success'"
                                />
                            </div>

                            <ul class="divide-y text-[13.5px] font-sans tabular-nums" :class="isDark ? 'divide-[#23272e]' : 'divide-[#e4e4e7]'">
                                <li class="py-2.5 flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-2">
                                        <CheckCircle2 class="w-4 h-4 text-[var(--in-fg)]" aria-hidden="true" />
                                        Aman (di bawah 80%)
                                    </span>
                                    <strong>{{ okBudgetCount }} kategori</strong>
                                </li>
                                <li class="py-2.5 flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-2">
                                        <Clock3 class="w-4 h-4 text-[var(--warn-fg)]" aria-hidden="true" />
                                        Mendekati batas (80 sampai 99%)
                                    </span>
                                    <strong>{{ budget.warning_count }} kategori</strong>
                                </li>
                                <li class="py-2.5 flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-2">
                                        <AlertTriangle class="w-4 h-4 text-[var(--danger-fg)]" aria-hidden="true" />
                                        Melebihi pagu (100% ke atas)
                                    </span>
                                    <strong>{{ budget.exceeded_count }} kategori</strong>
                                </li>
                            </ul>
                        </div>

                        <div
                            class="lg:col-span-7 rounded-[var(--radius-lg)] border p-6 space-y-4"
                            :class="isDark ? 'border-[#2c313a] bg-[#161920]' : 'border-[#e4e4e7] bg-white'"
                        >
                            <h3 class="text-[14.5px] font-semibold">Kategori dengan serapan tertinggi</h3>
                            <div v-if="topBudgetRows.length === 0" class="py-10 text-center text-[13.5px]" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">
                                Belum ada pagu anggaran pada periode {{ budget.period_label }}.
                            </div>
                            <div v-else class="space-y-4">
                                <div v-for="item in topBudgetRows" :key="item.id" class="space-y-1.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-[13px] font-sans tabular-nums">
                                        <span class="font-medium">{{ item.category_name }}</span>
                                        <span :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">
                                            {{ formatRupiah(item.realized_amount) }} / {{ formatRupiah(item.budget_amount) }}
                                        </span>
                                    </div>
                                    <UiProgress
                                        :value="item.usage_pct"
                                        :label="item.status === 'exceeded' ? 'Melebihi pagu' : item.status === 'warning' ? 'Mendekati batas' : 'Aman'"
                                        show-actual-value
                                        :max-decimals="1"
                                        :variant="item.status === 'exceeded' ? 'danger' : item.status === 'warning' ? 'warning' : 'success'"
                                    />
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 7: ARCHIVE & REPORT OUTPUTS -->
                    <section v-else-if="currentSlide === 6" class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                        <div class="lg:col-span-5 space-y-5">
                            <div class="relative h-48 flex items-center justify-center">
                                <div
                                    class="w-60 h-36 rounded-[var(--radius-md)] border absolute -rotate-3 -translate-x-3"
                                    :class="isDark ? 'border-[#2c313a] bg-[#161920]' : 'border-[#d4d4d8] bg-[#f4f4f5]'"
                                    aria-hidden="true"
                                />
                                <div
                                    class="relative w-60 h-36 rounded-[var(--radius-md)] border p-4 flex flex-col justify-between shadow-attio-sm"
                                    :class="isDark ? 'border-[#2c313a] bg-[#1c2029]' : 'border-[#d4d4d8] bg-white'"
                                >
                                    <div class="flex items-center justify-between text-[11.5px]">
                                        <span class="inline-flex items-center gap-1.5 font-semibold text-[#266df0]">
                                            <Layers class="w-3.5 h-3.5" aria-hidden="true" />
                                            Galeri Bukti
                                        </span>
                                        <span class="font-sans tabular-nums" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">{{ metrics.total_attachments }} berkas</span>
                                    </div>
                                    <div class="text-[13.5px] font-semibold">Transaksi multi-foto tampil bertumpuk</div>
                                    <div class="text-[11.5px]" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">Terlindungi hak akses login sekolah</div>
                                </div>
                            </div>
                            <p class="text-[13px] text-center" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">
                                Setiap berkas kuitansi tetap tersimpan privat dan siap dilampirkan pada laporan bulanan.
                            </p>
                        </div>

                        <div class="lg:col-span-7 space-y-5">
                            <h2 class="text-3xl sm:text-4xl font-bold tracking-tight">Arsip bukti dan format laporan resmi</h2>
                            <div class="divide-y border-t border-b" :class="isDark ? 'divide-[#23272e] border-[#23272e]' : 'divide-[#e4e4e7] border-[#e4e4e7]'">
                                <div v-for="fmt in outputFormats" :key="fmt.num" class="py-4 flex items-start gap-4">
                                    <span class="text-[12.5px] font-semibold font-sans tabular-nums text-[#266df0] pt-0.5 shrink-0">{{ fmt.num }}</span>
                                    <div class="space-y-1">
                                        <h3 class="text-[16px] font-semibold">{{ fmt.title }}</h3>
                                        <p class="text-[13.5px] leading-relaxed" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">{{ fmt.desc }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 8: GOVERNANCE, ROLES & AUDIT -->
                    <section v-else-if="currentSlide === 7" class="space-y-6">
                        <div class="max-w-2xl space-y-2">
                            <h2 class="text-3xl sm:text-4xl font-bold tracking-tight">Pembagian peran dan jejak audit</h2>
                            <p class="text-[14.5px]" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">
                                Hak akses dibuat sederhana menjadi tiga peran, dilengkapi label jabatan agar struktur sekolah tetap jelas.
                            </p>
                        </div>

                        <div
                            class="rounded-[var(--radius-lg)] border overflow-hidden"
                            :class="isDark ? 'border-[#2c313a] bg-[#161920]' : 'border-[#e4e4e7] bg-white'"
                        >
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse text-[13.5px]">
                                    <thead>
                                        <tr class="border-b" :class="isDark ? 'border-[#2c313a] bg-[#1b1f27]' : 'border-[#e4e4e7] bg-[#f4f4f5]'">
                                            <th class="py-3 px-5 font-semibold">Peran</th>
                                            <th class="py-3 px-5 font-semibold text-right">Akun aktif</th>
                                            <th class="py-3 px-5 font-semibold">Tanggung jawab utama</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y" :class="isDark ? 'divide-[#23272e]' : 'divide-[#eceef2]'">
                                        <tr>
                                            <td class="py-3.5 px-5 font-semibold">Admin Sistem</td>
                                            <td class="py-3.5 px-5 text-right font-sans tabular-nums font-semibold">{{ metrics.roles.admin }}</td>
                                            <td class="py-3.5 px-5" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">Pengaturan teknis, kunci layanan OCR, tema bawaan, dan manajemen akun.</td>
                                        </tr>
                                        <tr>
                                            <td class="py-3.5 px-5 font-semibold">Bendahara</td>
                                            <td class="py-3.5 px-5 text-right font-sans tabular-nums font-semibold">{{ metrics.roles.bendahara }}</td>
                                            <td class="py-3.5 px-5" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">Pencatatan kas, verifikasi pindai kuitansi, anggaran, dan tutup periode bulanan.</td>
                                        </tr>
                                        <tr>
                                            <td class="py-3.5 px-5 font-semibold">Pembaca (hanya lihat)</td>
                                            <td class="py-3.5 px-5 text-right font-sans tabular-nums font-semibold">{{ metrics.roles.pembaca }}</td>
                                            <td class="py-3.5 px-5" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">Pemantauan langsung oleh Kepala Sekolah atau Komite tanpa risiko mengubah catatan.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="rounded-[var(--radius-md)] border p-4 flex items-start gap-3" :class="isDark ? 'border-[#2c313a] bg-[#161920]' : 'border-[#e4e4e7] bg-white'">
                                <Lock class="w-4 h-4 text-[var(--warn-fg)] shrink-0 mt-0.5" aria-hidden="true" />
                                <div class="text-[13px]">
                                    <div class="font-semibold">Tutup periode bulanan</div>
                                    <p class="mt-0.5" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">Bulan tertutup menolak edit dan pembatalan agar laporan resmi tetap akurat.</p>
                                </div>
                            </div>
                            <div class="rounded-[var(--radius-md)] border p-4 flex items-start gap-3" :class="isDark ? 'border-[#2c313a] bg-[#161920]' : 'border-[#e4e4e7] bg-white'">
                                <ShieldCheck class="w-4 h-4 text-[var(--in-fg)] shrink-0 mt-0.5" aria-hidden="true" />
                                <div class="text-[13px]">
                                    <div class="font-semibold">Log perubahan sebelum dan sesudah</div>
                                    <p class="mt-0.5" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">Setiap koreksi dan pembatalan tercatat lengkap dengan pelaku, alasan, dan waktu WIB.</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 9: RESTRAINED CLOSING SHEET -->
                    <section v-else class="max-w-2xl mx-auto text-center space-y-6 py-4">
                        <div class="w-12 h-12 rounded-[var(--radius-md)] bg-[#266df0] text-white grid place-items-center mx-auto">
                            <CheckCircle2 class="w-6 h-6" aria-hidden="true" />
                        </div>
                        <h2 class="text-3xl sm:text-4xl font-bold tracking-tight">Siap digunakan untuk laporan {{ school.name }}</h2>
                        <p class="text-[15px] leading-relaxed" :class="isDark ? 'text-[#9aa2ae]' : 'text-[#52525b]'">
                            Pilih langkah berikutnya untuk mulai memeriksa buku kas, mencetak laporan bulanan, atau mencatat transaksi baru.
                        </p>

                        <div class="flex flex-wrap items-center justify-center gap-3 pt-1">
                            <Link
                                href="/dashboard"
                                class="inline-flex items-center gap-2 rounded-[var(--radius-sm)] bg-[#266df0] hover:bg-[#1d5cd6] text-white px-5 py-2.5 text-[14px] font-semibold transition"
                            >
                                <span>Buka Dashboard</span>
                                <ArrowRight class="w-4 h-4" aria-hidden="true" />
                            </Link>
                            <Link
                                href="/laporan/bulanan"
                                class="inline-flex items-center gap-2 rounded-[var(--radius-sm)] border px-5 py-2.5 text-[14px] font-semibold transition"
                                :class="isDark
                                    ? 'border-[#2c313a] bg-[#161920] hover:bg-[#1f232b] text-[#eff1f4]'
                                    : 'border-[#d4d4d8] bg-white hover:bg-[#f4f4f5] text-[#1b1d21]'"
                            >
                                <FileSpreadsheet class="w-4 h-4" aria-hidden="true" />
                                <span>Buka Laporan Bulanan</span>
                            </Link>
                            <Link
                                href="/scans/create"
                                class="inline-flex items-center gap-2 rounded-[var(--radius-sm)] border px-5 py-2.5 text-[14px] font-semibold transition"
                                :class="isDark
                                    ? 'border-[#2c313a] bg-[#161920] hover:bg-[#1f232b] text-[#eff1f4]'
                                    : 'border-[#d4d4d8] bg-white hover:bg-[#f4f4f5] text-[#1b1d21]'"
                            >
                                <ScanLine class="w-4 h-4" aria-hidden="true" />
                                <span>Pindai Kuitansi</span>
                            </Link>
                        </div>

                        <div
                            v-if="school.principal_name || school.treasurer_name"
                            class="pt-6 border-t text-[13px] flex flex-wrap items-center justify-center gap-6"
                            :class="isDark ? 'border-[#23272e] text-[#9aa2ae]' : 'border-[#e4e4e7] text-[#52525b]'"
                        >
                            <span v-if="school.principal_name">Kepala Sekolah: <strong :class="isDark ? 'text-[#eff1f4]' : 'text-[#1b1d21]'">{{ school.principal_name }}</strong></span>
                            <span v-if="school.treasurer_name">Bendahara: <strong :class="isDark ? 'text-[#eff1f4]' : 'text-[#1b1d21]'">{{ school.treasurer_name }}</strong></span>
                        </div>
                    </section>
                </div>
            </Transition>

            <!-- Versi Cetak: Seluruh 9 Slide (1 Halaman Mendatar per Slide) -->
            <div class="hidden print:block w-full">
                <section class="print-slide">
                    <h1 class="text-4xl font-bold">Buku Kas Sekolah</h1>
                    <p class="text-xl mt-2">{{ school.name }} · {{ period_label }}</p>
                    <p class="mt-4">{{ metrics.total_transactions }} transaksi aktif · {{ metrics.total_attachments }} berkas bukti · {{ metrics.active_accounts_count }} akun aktif</p>
                </section>
                <section class="print-slide">
                    <h2 class="text-2xl font-bold mb-3">Perbandingan Manual vs Buku Kas Sekolah</h2>
                    <p>Saldo berjalan otomatis, bukti digital tersambung ke transaksi, laporan PDF/Excel sekali klik, dan riwayat aktivitas lengkap.</p>
                </section>
                <section class="print-slide">
                    <h2 class="text-2xl font-bold mb-3">Alur Kerja Bulanan</h2>
                    <p>Langkah 1: Catat transaksi atau foto kuitansi. Langkah 2: Pantau saldo dan serapan anggaran. Langkah 3: Tutup periode dan cetak laporan.</p>
                </section>
                <section class="print-slide">
                    <h2 class="text-2xl font-bold mb-3">Pindai Kuitansi (OCR)</h2>
                    <p>Hingga 5 foto nota per transaksi dengan verifikasi wajib bendahara. Status saat ini: {{ metrics.ocr_enabled ? 'OCR aktif' : 'Mode input manual' }}.</p>
                </section>
                <section class="print-slide">
                    <h2 class="text-2xl font-bold mb-3">Kondisi Kas: {{ period_label }}</h2>
                    <p>Saldo akhir: {{ formatRupiah(financial.closing_balance) }} | Kas masuk: {{ formatRupiah(financial.total_in) }} | Kas keluar: {{ formatRupiah(financial.total_out) }}</p>
                </section>
                <section class="print-slide">
                    <h2 class="text-2xl font-bold mb-3">Kendali Anggaran: {{ budget.period_label }}</h2>
                    <p>Realisasi {{ formatRupiah(budget.total_realized) }} dari pagu {{ formatRupiah(budget.total_budget) }} ({{ budget.overall_pct }}%). Aman: {{ okBudgetCount }}, Mendekati: {{ budget.warning_count }}, Melebihi: {{ budget.exceeded_count }}.</p>
                </section>
                <section class="print-slide">
                    <h2 class="text-2xl font-bold mb-3">Arsip Bukti &amp; Format Laporan</h2>
                    <p>{{ metrics.total_attachments }} berkas bukti digital. PDF siap cetak (tegak/mendatar + lampiran foto), Excel (.xlsx), dan template fleksibel.</p>
                </section>
                <section class="print-slide">
                    <h2 class="text-2xl font-bold mb-3">Tata Kelola, Peran &amp; Audit</h2>
                    <p>Admin Sistem ({{ metrics.roles.admin }}), Bendahara ({{ metrics.roles.bendahara }}), Pembaca ({{ metrics.roles.pembaca }}). Periode tertutup menolak perubahan dan seluruh koreksi tercatat.</p>
                </section>
                <section class="print-slide">
                    <h2 class="text-2xl font-bold mb-3">Terima Kasih</h2>
                    <p>{{ school.name }} · {{ school.address }}</p>
                </section>
            </div>
        </main>

        <!-- Bottom Navigation Solid -->
        <footer
            class="h-14 shrink-0 px-4 md:px-8 flex items-center justify-between gap-3 border-t no-print"
            :class="isDark ? 'border-[#23272e] bg-[#0f1115]' : 'border-[#e5e7eb] bg-[#fafaf9]'"
        >
            <button
                type="button"
                :disabled="currentSlide === 0"
                class="inline-flex items-center gap-1.5 rounded-[var(--radius-sm)] px-3 py-1.5 text-[12.5px] font-medium border transition disabled:opacity-40"
                :class="isDark ? 'border-[#2c313a] bg-[#161920] hover:bg-[#1f232b]' : 'border-[#d4d4d8] bg-white hover:bg-[#f4f4f5]'"
                @click="prevSlide"
            >
                <ChevronLeft class="w-4 h-4" aria-hidden="true" />
                <span class="hidden sm:inline">Sebelumnya</span>
            </button>

            <div class="flex items-center gap-1.5" role="tablist" aria-label="Pilih slide">
                <button
                    v-for="(slide, idx) in slides"
                    :key="slide.id"
                    type="button"
                    role="tab"
                    :aria-selected="currentSlide === idx"
                    :aria-label="`Slide ${idx + 1}: ${slide.title}`"
                    :title="`${idx + 1}. ${slide.title}`"
                    class="h-2 rounded-full transition-all duration-200"
                    :class="currentSlide === idx
                        ? 'w-7 bg-[#266df0]'
                        : isDark ? 'w-2 bg-[#323741] hover:bg-[#525965]' : 'w-2 bg-[#d4d4d8] hover:bg-[#a1a1aa]'"
                    @click="goToSlide(idx)"
                />
            </div>

            <button
                type="button"
                :disabled="currentSlide === totalSlides - 1"
                class="inline-flex items-center gap-1.5 rounded-[var(--radius-sm)] px-3 py-1.5 text-[12.5px] font-medium transition disabled:opacity-40 bg-[#266df0] hover:bg-[#1d5cd6] text-white"
                @click="nextSlide"
            >
                <span class="hidden sm:inline">Berikutnya</span>
                <ChevronRight class="w-4 h-4" aria-hidden="true" />
            </button>
        </footer>

        <!-- Modal Daftar Slide (G) -->
        <div
            v-if="overviewOpen"
            role="dialog"
            aria-modal="true"
            aria-label="Daftar slide presentasi"
            class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4 no-print"
            @click.self="overviewOpen = false"
        >
            <div
                class="w-full max-w-3xl rounded-[var(--radius-lg)] border p-5 space-y-4 shadow-attio-modal"
                :class="isDark ? 'border-[#2c313a] bg-[#161920] text-[#eff1f4]' : 'border-[#e4e4e7] bg-white text-[#1b1d21]'"
            >
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-semibold">Daftar Slide Presentasi</h3>
                    <button
                        type="button"
                        aria-label="Tutup daftar slide"
                        class="h-8 w-8 rounded-[var(--radius-sm)] grid place-items-center border"
                        :class="isDark ? 'border-[#2c313a] hover:bg-[#1f232b]' : 'border-[#d4d4d8] hover:bg-[#f4f4f5]'"
                        @click="overviewOpen = false"
                    >
                        <X class="w-4 h-4" aria-hidden="true" />
                    </button>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    <button
                        v-for="(slide, idx) in slides"
                        :key="`ov-${slide.id}`"
                        type="button"
                        class="rounded-[var(--radius-md)] border p-4 text-left transition space-y-1"
                        :class="currentSlide === idx
                            ? 'border-[#266df0] bg-[var(--brand-accent-soft)]'
                            : isDark ? 'border-[#23272e] bg-[#0f1115] hover:border-[#3a414e]' : 'border-[#e4e4e7] bg-[#fafaf9] hover:border-[#a1a1aa]'"
                        @click="goToSlide(idx)"
                    >
                        <div class="text-[11px] font-semibold font-sans tabular-nums text-[#266df0]">
                            {{ String(idx + 1).padStart(2, '0') }}
                        </div>
                        <div class="text-[13.5px] font-semibold">{{ slide.title }}</div>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.slide-next-enter-active,
.slide-next-leave-active,
.slide-prev-enter-active,
.slide-prev-leave-active {
    transition: opacity 0.2s ease, transform 0.2s ease;
}

.slide-next-enter-from {
    opacity: 0;
    transform: translateX(20px);
}
.slide-next-leave-to {
    opacity: 0;
    transform: translateX(-20px);
}

.slide-prev-enter-from {
    opacity: 0;
    transform: translateX(-20px);
}
.slide-prev-leave-to {
    opacity: 0;
    transform: translateX(20px);
}

@media (prefers-reduced-motion: reduce) {
    .slide-next-enter-active,
    .slide-next-leave-active,
    .slide-prev-enter-active,
    .slide-prev-leave-active {
        transition-duration: 0.01ms !important;
    }
}

@media print {
    @page {
        size: A4 landscape;
        margin: 14mm;
    }
    .print-slide {
        page-break-after: always;
        min-height: 165mm;
        display: flex;
        flex-direction: column;
        justify-content: center;
        color: #1b1d21;
    }
    .print-slide:last-child {
        page-break-after: auto;
    }
}
</style>
