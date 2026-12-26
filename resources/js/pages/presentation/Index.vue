<script setup lang="ts">
import { DonutChart, GroupedBarChart, UiProgress } from '@/components/ui/kit';
import type { BudgetSummary } from '@/types';
import { formatRupiah, formatRupiahCompact } from '@/utils/format';
import { Head, Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    ArrowLeftRight,
    ArrowRight,
    Calculator,
    Camera,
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
    Sparkles,
    Sun,
    Users,
    Wallet,
    X,
    XCircle,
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
    { id: 'problem-solution', title: 'Masalah & Solusi' },
    { id: 'workflow', title: 'Alur Kerja' },
    { id: 'ocr', title: 'Pindai Kuitansi OCR' },
    { id: 'financials', title: 'Kondisi Kas Live' },
    { id: 'budget', title: 'Kendali Anggaran' },
    { id: 'evidence-reports', title: 'Bukti & Laporan' },
    { id: 'governance', title: 'Tata Kelola & Audit' },
    { id: 'closing', title: 'Penutup' },
] as const;

const currentSlide = ref(0);
const direction = ref<'next' | 'prev'>('next');
const deckTheme = ref<'dark' | 'light'>('dark');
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

const monthlyCategories = computed(() =>
    props.financial.monthly_cashflow.map((m) => m.label),
);
const monthlySeries = computed(() => [
    { name: 'Kas Masuk', data: props.financial.monthly_cashflow.map((m) => m.total_in), color: '#10b981' },
    { name: 'Kas Keluar', data: props.financial.monthly_cashflow.map((m) => m.total_out), color: '#f43f5e' },
]);
const expenseDonutItems = computed(() =>
    (props.financial.top_expense_categories ?? []).map((cat) => ({
        label: cat.category_name,
        value: cat.total,
        sublabel: `${cat.count} transaksi`,
    })),
);

const netSurplus = computed(() => props.financial.total_in - props.financial.total_out);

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
        class="presentation-root h-screen w-screen overflow-hidden flex flex-col relative select-none print:h-auto print:w-auto print:overflow-visible"
        :class="isDark ? 'dark deck-dark bg-[#090d16] text-[#eff1f4]' : 'deck-light bg-[#f8fafc] text-[#1b1d21]'"
        @touchstart.passive="onTouchStart"
        @touchend.passive="onTouchEnd"
    >
        <Head :title="`Presentasi · ${school.name}`" />

        <!-- Ambient Background Glow & Grid -->
        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 overflow-hidden no-print"
        >
            <div
                class="absolute -top-32 -left-32 w-[520px] h-[520px] rounded-full blur-[120px]"
                :class="isDark ? 'bg-blue-600/20' : 'bg-blue-500/12'"
            />
            <div
                class="absolute -bottom-40 -right-24 w-[520px] h-[520px] rounded-full blur-[130px]"
                :class="isDark ? 'bg-emerald-500/15' : 'bg-emerald-500/10'"
            />
            <div
                class="absolute inset-0 opacity-[0.04]"
                style="background-image: linear-gradient(currentColor 1px, transparent 1px), linear-gradient(90deg, currentColor 1px, transparent 1px); background-size: 48px 48px;"
            />
        </div>

        <!-- Floating Top Bar -->
        <header
            class="relative z-20 h-14 shrink-0 px-4 md:px-6 flex items-center justify-between gap-3 border-b backdrop-blur-md no-print"
            :class="isDark ? 'border-white/10 bg-[#090d16]/75' : 'border-slate-200 bg-white/80'"
        >
            <div class="flex items-center gap-3 min-w-0">
                <Link
                    href="/dashboard"
                    class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-[12.5px] font-medium border transition shrink-0"
                    :class="isDark
                        ? 'border-white/15 bg-white/5 text-slate-200 hover:bg-white/10'
                        : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
                >
                    <ArrowLeft class="w-3.5 h-3.5" aria-hidden="true" />
                    <span class="hidden sm:inline">Kembali</span>
                </Link>

                <div class="flex items-center gap-2 min-w-0">
                    <img
                        v-if="school.logo_url"
                        :src="school.logo_url"
                        alt="Logo"
                        class="w-6 h-6 rounded object-contain bg-white shrink-0"
                    />
                    <span class="truncate text-[13px] font-semibold">{{ school.name }}</span>
                </div>

                <span
                    class="hidden md:inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-medium border shrink-0"
                    :class="isDark ? 'border-blue-400/30 bg-blue-500/15 text-blue-200' : 'border-blue-200 bg-blue-50 text-blue-700'"
                >
                    {{ activeSlideMeta.title }}
                </span>
            </div>

            <div class="flex items-center gap-1.5 shrink-0">
                <span
                    class="px-2.5 py-1 rounded-md text-[12px] font-semibold font-sans tabular-nums"
                    :class="isDark ? 'bg-white/10 text-slate-100' : 'bg-slate-100 text-slate-700'"
                >
                    {{ slideNumberText }}
                </span>

                <button
                    type="button"
                    aria-label="Ganti tema presentasi"
                    title="Ganti tema gelap/terang"
                    class="h-8 w-8 rounded-lg grid place-items-center border transition"
                    :class="isDark ? 'border-white/15 hover:bg-white/10' : 'border-slate-200 hover:bg-slate-100'"
                    @click="deckTheme = isDark ? 'light' : 'dark'"
                >
                    <Sun v-if="isDark" class="w-4 h-4" aria-hidden="true" />
                    <Moon v-else class="w-4 h-4" aria-hidden="true" />
                </button>

                <button
                    type="button"
                    aria-label="Lihat semua slide"
                    title="Daftar semua slide (G)"
                    class="h-8 w-8 rounded-lg grid place-items-center border transition"
                    :class="isDark ? 'border-white/15 hover:bg-white/10' : 'border-slate-200 hover:bg-slate-100'"
                    @click="overviewOpen = true"
                >
                    <Grid2X2 class="w-4 h-4" aria-hidden="true" />
                </button>

                <button
                    type="button"
                    aria-label="Cetak presentasi"
                    title="Cetak / Simpan PDF"
                    class="h-8 w-8 rounded-lg grid place-items-center border transition"
                    :class="isDark ? 'border-white/15 hover:bg-white/10' : 'border-slate-200 hover:bg-slate-100'"
                    @click="printDeck"
                >
                    <Printer class="w-4 h-4" aria-hidden="true" />
                </button>

                <button
                    type="button"
                    aria-label="Layar penuh"
                    title="Layar penuh (F)"
                    class="h-8 w-8 rounded-lg grid place-items-center border transition"
                    :class="isDark ? 'border-white/15 hover:bg-white/10' : 'border-slate-200 hover:bg-slate-100'"
                    @click="toggleFullscreen"
                >
                    <Minimize2 v-if="isFullscreen" class="w-4 h-4" aria-hidden="true" />
                    <Maximize2 v-else class="w-4 h-4" aria-hidden="true" />
                </button>
            </div>
        </header>

        <!-- Stage Utama Slide -->
        <main class="relative z-10 flex-1 min-h-0 flex items-center justify-center p-4 md:p-8 lg:p-10 overflow-y-auto print:block print:p-0 print:overflow-visible">
            <Transition
                :name="direction === 'next' ? 'slide-next' : 'slide-prev'"
                mode="out-in"
            >
                <div :key="currentSlide" class="w-full max-w-[1160px] mx-auto no-print">
                    <!-- SLIDE 1: COVER HERO -->
                    <section v-if="currentSlide === 0" class="flex flex-col items-center text-center gap-6 py-4 md:py-8">
                        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-[12px] font-semibold border border-blue-500/30 bg-blue-500/10 text-blue-400">
                            <Sparkles class="w-3.5 h-3.5" aria-hidden="true" />
                            <span>Paparan Sistem &amp; Kondisi Kas · {{ period_label }}</span>
                        </div>

                        <div v-if="school.logo_url" class="w-20 h-20 rounded-2xl bg-white p-2 shadow-xl flex items-center justify-center">
                            <img :src="school.logo_url" alt="Logo sekolah" class="max-w-full max-h-full object-contain" />
                        </div>

                        <div class="space-y-3 max-w-3xl">
                            <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight leading-[1.08]">
                                Buku Kas Sekolah
                            </h1>
                            <p class="text-lg sm:text-xl font-medium" :class="isDark ? 'text-slate-300' : 'text-slate-600'">
                                {{ school.name }}
                            </p>
                            <p class="text-[14.5px] sm:text-[16px] leading-relaxed max-w-2xl mx-auto" :class="isDark ? 'text-slate-400' : 'text-slate-500'">
                                Pembukuan kas satu pintu yang rapi, transparan, dilengkapi pindai kuitansi otomatis dan laporan siap cetak untuk Kepala Sekolah maupun Komite.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 w-full max-w-2xl pt-2">
                            <div class="rounded-2xl border p-4 backdrop-blur-sm" :class="isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white shadow-sm'">
                                <div class="text-2xl sm:text-3xl font-bold font-sans tabular-nums text-blue-400">{{ metrics.total_transactions }}</div>
                                <div class="text-[12px] mt-1" :class="isDark ? 'text-slate-400' : 'text-slate-500'">Transaksi Aktif Tercatat</div>
                            </div>
                            <div class="rounded-2xl border p-4 backdrop-blur-sm" :class="isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white shadow-sm'">
                                <div class="text-2xl sm:text-3xl font-bold font-sans tabular-nums text-emerald-400">{{ metrics.total_attachments }}</div>
                                <div class="text-[12px] mt-1" :class="isDark ? 'text-slate-400' : 'text-slate-500'">Berkas Bukti Digital</div>
                            </div>
                            <div class="rounded-2xl border p-4 backdrop-blur-sm" :class="isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white shadow-sm'">
                                <div class="text-2xl sm:text-3xl font-bold font-sans tabular-nums text-amber-400">{{ metrics.active_accounts_count }}</div>
                                <div class="text-[12px] mt-1" :class="isDark ? 'text-slate-400' : 'text-slate-500'">Akun Kas &amp; Rekening Aktif</div>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 2: MASALAH VS SOLUSI -->
                    <section v-else-if="currentSlide === 1" class="space-y-6">
                        <div class="text-center space-y-2 max-w-2xl mx-auto">
                            <span class="text-[12px] font-semibold uppercase tracking-widest text-blue-400">Mengapa Beralih?</span>
                            <h2 class="text-3xl sm:text-4xl font-bold tracking-tight">Dari Catatan Tercecer ke Satu Buku Terpadu</h2>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div class="rounded-2xl border border-rose-500/30 p-6 space-y-4" :class="isDark ? 'bg-rose-950/20' : 'bg-rose-50/70'">
                                <div class="inline-flex items-center gap-2 text-rose-400 font-semibold text-[14px]">
                                    <XCircle class="w-5 h-5" aria-hidden="true" />
                                    <span>Cara Lama (Manual / Spreadsheet Terpisah)</span>
                                </div>
                                <ul class="space-y-3 text-[14px]" :class="isDark ? 'text-slate-300' : 'text-slate-700'">
                                    <li class="flex items-start gap-2.5"><span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-rose-400 shrink-0" />Rawan salah rumus atau selisih hitung saat tutup bulan.</li>
                                    <li class="flex items-start gap-2.5"><span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-rose-400 shrink-0" />Kuitansi fisik mudah pudar, terselip, atau sulit dicari lagi.</li>
                                    <li class="flex items-start gap-2.5"><span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-rose-400 shrink-0" />Rekap laporan bulanan memakan waktu berjam-jam untuk disusun ulang.</li>
                                    <li class="flex items-start gap-2.5"><span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-rose-400 shrink-0" />Sulit melacak siapa yang mengubah angka ketika terjadi kekeliruan.</li>
                                </ul>
                            </div>

                            <div class="rounded-2xl border border-emerald-500/35 p-6 space-y-4" :class="isDark ? 'bg-emerald-950/20' : 'bg-emerald-50/70'">
                                <div class="inline-flex items-center gap-2 text-emerald-400 font-semibold text-[14px]">
                                    <CheckCircle2 class="w-5 h-5" aria-hidden="true" />
                                    <span>Dengan Buku Kas Sekolah</span>
                                </div>
                                <ul class="space-y-3 text-[14px]" :class="isDark ? 'text-slate-200' : 'text-slate-800'">
                                    <li class="flex items-start gap-2.5"><span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-emerald-400 shrink-0" />Saldo berjalan dihitung otomatis dari satu sumber kebenaran.</li>
                                    <li class="flex items-start gap-2.5"><span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-emerald-400 shrink-0" />Foto kuitansi tersimpan rapi di Galeri Bukti dan terhubung langsung ke transaksi.</li>
                                    <li class="flex items-start gap-2.5"><span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-emerald-400 shrink-0" />Laporan bulanan PDF &amp; Excel terbit sekali klik lengkap dengan kop dan tanda tangan.</li>
                                    <li class="flex items-start gap-2.5"><span class="mt-1.5 w-1.5 h-1.5 rounded-full bg-emerald-400 shrink-0" />Riwayat aktivitas mencatat setiap perubahan sebelum dan sesudah secara transparan.</li>
                                </ul>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 3: ALUR KERJA 3 LANGKAH -->
                    <section v-else-if="currentSlide === 2" class="space-y-8">
                        <div class="text-center space-y-2 max-w-2xl mx-auto">
                            <span class="text-[12px] font-semibold uppercase tracking-widest text-blue-400">Sederhana &amp; Terstruktur</span>
                            <h2 class="text-3xl sm:text-4xl font-bold tracking-tight">Alur Kerja 3 Langkah Setiap Bulan</h2>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 relative">
                            <div
                                v-for="(step, idx) in [
                                    { num: '01', icon: Camera, color: 'text-blue-400 bg-blue-500/15 border-blue-500/30', title: 'Catat atau Pindai', desc: 'Input transaksi manual, transfer antar akun, atau foto kuitansi langsung dari kamera hingga 5 lembar.' },
                                    { num: '02', icon: Calculator, color: 'text-emerald-400 bg-emerald-500/15 border-emerald-500/30', title: 'Saldo & Anggaran Otomatis', desc: 'Buku Kas, grafik arus kas, dan serapan pagu anggaran langsung terbarui begitu transaksi tersimpan.' },
                                    { num: '03', icon: Printer, color: 'text-amber-400 bg-amber-500/15 border-amber-500/30', title: 'Tutup & Laporkan', desc: 'Kunci periode bulanan, lalu unduh laporan PDF (beserta lampiran foto) atau Excel untuk arsip resmi.' },
                                ]"
                                :key="step.num"
                                class="rounded-2xl border p-6 space-y-4 relative"
                                :class="isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white shadow-sm'"
                            >
                                <div class="flex items-center justify-between">
                                    <div class="w-12 h-12 rounded-xl border grid place-items-center" :class="step.color">
                                        <component :is="step.icon" class="w-6 h-6" aria-hidden="true" />
                                    </div>
                                    <span class="text-3xl font-extrabold font-sans tabular-nums opacity-20">{{ step.num }}</span>
                                </div>
                                <h3 class="text-lg font-bold">{{ step.title }}</h3>
                                <p class="text-[13.5px] leading-relaxed" :class="isDark ? 'text-slate-300' : 'text-slate-600'">
                                    {{ step.desc }}
                                </p>
                                <ArrowRight
                                    v-if="idx < 2"
                                    class="hidden md:block absolute -right-4 top-1/2 -translate-y-1/2 w-5 h-5 text-blue-400/70 z-10"
                                    aria-hidden="true"
                                />
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 4: PINDAI KUITANSI CERDAS (OCR) -->
                    <section v-else-if="currentSlide === 3" class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-center">
                        <div class="space-y-4">
                            <span class="inline-flex items-center gap-1.5 text-[12px] font-semibold uppercase tracking-widest text-blue-400">
                                <ScanLine class="w-4 h-4" aria-hidden="true" />
                                Pindai Kuitansi Cerdas
                            </span>
                            <h2 class="text-3xl sm:text-4xl font-bold tracking-tight">Foto Kuitansi, Periksa, Simpan</h2>
                            <p class="text-[14.5px] leading-relaxed" :class="isDark ? 'text-slate-300' : 'text-slate-600'">
                                Menghemat waktu ketik manual tanpa mengorbankan ketelitian. Sistem membaca rincian struk, tetapi keputusan akhir tetap wajib diverifikasi oleh bendahara.
                            </p>
                            <div class="space-y-2.5 pt-2 text-[13.5px]">
                                <div class="flex items-center gap-2.5">
                                    <CheckCircle2 class="w-4 h-4 text-emerald-400 shrink-0" aria-hidden="true" />
                                    <span>Mendukung 1 hingga 5 foto nota per transaksi sekaligus.</span>
                                </div>
                                <div class="flex items-center gap-2.5">
                                    <CheckCircle2 class="w-4 h-4 text-emerald-400 shrink-0" aria-hidden="true" />
                                    <span>Mendeteksi nama toko, tanggal, nominal, serta saran kategori.</span>
                                </div>
                                <div class="flex items-center gap-2.5">
                                    <CheckCircle2 class="w-4 h-4 text-emerald-400 shrink-0" aria-hidden="true" />
                                    <span>Tetap aman digunakan secara manual bila layanan OCR dinonaktifkan.</span>
                                </div>
                            </div>
                            <div class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2 text-[12.5px] font-medium" :class="isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white'">
                                <span class="w-2 h-2 rounded-full" :class="metrics.ocr_enabled ? 'bg-emerald-400' : 'bg-amber-400'" />
                                <span>Status saat ini: <strong>{{ metrics.ocr_enabled ? 'OCR Aktif' : 'Mode Input Manual' }}</strong> · {{ metrics.confirmed_ocr_scans }} hasil pindai dikonfirmasi</span>
                            </div>
                        </div>

                        <!-- Mockup Visual Alur OCR -->
                        <div class="rounded-2xl border p-5 space-y-4 shadow-2xl" :class="isDark ? 'border-white/15 bg-[#0f172a]' : 'border-slate-200 bg-white'">
                            <div class="flex items-center justify-between text-[12px] font-semibold pb-2 border-b" :class="isDark ? 'border-white/10 text-slate-300' : 'border-slate-200 text-slate-600'">
                                <span>Ilustrasi Pembacaan Nota</span>
                                <span class="text-emerald-400">Wajib Verifikasi</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div class="rounded-xl border border-dashed p-4 flex flex-col justify-between gap-3" :class="isDark ? 'border-blue-400/40 bg-blue-500/5' : 'border-blue-300 bg-blue-50/50'">
                                    <div class="space-y-1.5 font-sans tabular-nums text-[11.5px]" :class="isDark ? 'text-slate-300' : 'text-slate-600'">
                                        <div class="font-bold text-[12.5px]" :class="isDark ? 'text-white' : 'text-slate-900'">TOKO ATK HARAPAN</div>
                                        <div class="flex justify-between"><span>Kertas HVS A4 (3 rim)</span><span>Rp165.000</span></div>
                                        <div class="flex justify-between"><span>Spidol Papan (1 lusin)</span><span>Rp85.000</span></div>
                                        <div class="border-t pt-1.5 flex justify-between font-bold" :class="isDark ? 'border-white/15 text-white' : 'border-slate-300 text-slate-900'">
                                            <span>TOTAL</span><span>Rp250.000</span>
                                        </div>
                                    </div>
                                    <div class="h-1 w-full rounded-full bg-blue-500/30 overflow-hidden">
                                        <div class="h-full w-3/4 bg-blue-400 rounded-full" />
                                    </div>
                                </div>

                                <div class="space-y-2 text-[12px]">
                                    <div class="rounded-lg border px-3 py-2" :class="isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-slate-50'">
                                        <div class="text-[10px] opacity-60">Toko / Penjual</div>
                                        <div class="font-semibold">Toko ATK Harapan</div>
                                    </div>
                                    <div class="rounded-lg border px-3 py-2" :class="isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-slate-50'">
                                        <div class="text-[10px] opacity-60">Nominal Total</div>
                                        <div class="font-semibold font-sans tabular-nums text-emerald-400">Rp250.000</div>
                                    </div>
                                    <div class="rounded-lg border px-3 py-2" :class="isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-slate-50'">
                                        <div class="text-[10px] opacity-60">Saran Kategori</div>
                                        <div class="font-semibold">ATK &amp; Operasional</div>
                                    </div>
                                    <div class="flex items-center gap-1.5 text-[11px] font-medium text-emerald-400 pt-1">
                                        <CheckCircle2 class="w-3.5 h-3.5" aria-hidden="true" />
                                        <span>Dicek &amp; disetujui bendahara</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 5: KONDISI KAS LIVE -->
                    <section v-else-if="currentSlide === 4" class="space-y-5">
                        <div class="flex flex-wrap items-end justify-between gap-2">
                            <div>
                                <span class="text-[12px] font-semibold uppercase tracking-widest text-emerald-400">Data Nyata Sekolah</span>
                                <h2 class="text-2xl sm:text-3xl font-bold tracking-tight">Kondisi Kas · {{ period_label }}</h2>
                            </div>
                            <span class="text-[12px]" :class="isDark ? 'text-slate-400' : 'text-slate-500'">
                                Dihitung langsung dari {{ financial.posted_count }} transaksi aktif periode ini
                            </span>
                        </div>

                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                            <div class="rounded-xl border p-3.5" :class="isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white shadow-sm'">
                                <div class="text-[11px]" :class="isDark ? 'text-slate-400' : 'text-slate-500'">Saldo Akhir</div>
                                <div class="text-xl font-bold font-sans tabular-nums mt-0.5 text-blue-400">{{ formatRupiah(financial.closing_balance) }}</div>
                            </div>
                            <div class="rounded-xl border p-3.5" :class="isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white shadow-sm'">
                                <div class="text-[11px]" :class="isDark ? 'text-slate-400' : 'text-slate-500'">Kas Masuk</div>
                                <div class="text-xl font-bold font-sans tabular-nums mt-0.5 text-emerald-400">{{ formatRupiah(financial.total_in) }}</div>
                            </div>
                            <div class="rounded-xl border p-3.5" :class="isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white shadow-sm'">
                                <div class="text-[11px]" :class="isDark ? 'text-slate-400' : 'text-slate-500'">Kas Keluar</div>
                                <div class="text-xl font-bold font-sans tabular-nums mt-0.5 text-rose-400">{{ formatRupiah(financial.total_out) }}</div>
                            </div>
                            <div class="rounded-xl border p-3.5" :class="isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white shadow-sm'">
                                <div class="text-[11px]" :class="isDark ? 'text-slate-400' : 'text-slate-500'">Surplus / Defisit</div>
                                <div
                                    class="text-xl font-bold font-sans tabular-nums mt-0.5"
                                    :class="netSurplus >= 0 ? 'text-emerald-400' : 'text-rose-400'"
                                >
                                    {{ netSurplus >= 0 ? '+' : '-' }}{{ formatRupiah(Math.abs(netSurplus)) }}
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-5 gap-4">
                            <div class="lg:col-span-3 rounded-2xl border p-4 space-y-2" :class="isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white shadow-sm'">
                                <div class="text-[13px] font-semibold">Tren Arus Kas 6 Bulan Terakhir</div>
                                <GroupedBarChart
                                    :categories="monthlyCategories"
                                    :series="monthlySeries"
                                    :height="190"
                                    :format-value="formatRupiah"
                                    :format-axis="formatRupiahCompact"
                                    show-net-diff
                                />
                            </div>
                            <div class="lg:col-span-2 rounded-2xl border p-4 space-y-2" :class="isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white shadow-sm'">
                                <div class="text-[13px] font-semibold">Komposisi Pengeluaran</div>
                                <DonutChart
                                    :items="expenseDonutItems"
                                    center-label="Keluar"
                                    :format-value="formatRupiah"
                                    :size="140"
                                    :thickness="20"
                                    empty-text="Belum ada pengeluaran bulan ini."
                                />
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 6: KENDALI ANGGARAN -->
                    <section v-else-if="currentSlide === 5" class="space-y-6">
                        <div class="text-center space-y-2 max-w-2xl mx-auto">
                            <span class="text-[12px] font-semibold uppercase tracking-widest text-amber-400">Kendali Belanja</span>
                            <h2 class="text-3xl sm:text-4xl font-bold tracking-tight">Pemantauan Anggaran &amp; Peringatan Dini</h2>
                            <p class="text-[14px]" :class="isDark ? 'text-slate-400' : 'text-slate-600'">
                                Setiap kategori pengeluaran dibandingkan langsung terhadap pagu {{ budget.period_label }}.
                            </p>
                        </div>

                        <div class="rounded-2xl border p-6 space-y-4 max-w-3xl mx-auto" :class="isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white shadow-sm'">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-[14px] font-sans tabular-nums">
                                <span>Realisasi <strong>{{ formatRupiah(budget.total_realized) }}</strong></span>
                                <span :class="isDark ? 'text-slate-400' : 'text-slate-500'">dari pagu <strong>{{ formatRupiah(budget.total_budget) }}</strong></span>
                            </div>
                            <UiProgress
                                :value="budget.overall_pct"
                                label="Serapan Total Anggaran"
                                show-actual-value
                                :max-decimals="1"
                                :variant="budget.overall_pct >= 100 ? 'danger' : budget.overall_pct >= 80 ? 'warning' : 'success'"
                            />
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 max-w-4xl mx-auto">
                            <div class="rounded-2xl border border-emerald-500/35 p-5 space-y-2" :class="isDark ? 'bg-emerald-950/20' : 'bg-emerald-50/70'">
                                <CheckCircle2 class="w-6 h-6 text-emerald-400" aria-hidden="true" />
                                <div class="text-3xl font-extrabold font-sans tabular-nums text-emerald-400">{{ okBudgetCount }}</div>
                                <div class="text-[13.5px] font-semibold">Kategori Aman (&lt;80%)</div>
                                <p class="text-[12px]" :class="isDark ? 'text-slate-400' : 'text-slate-600'">Pengeluaran masih jauh di bawah batas pagu.</p>
                            </div>
                            <div class="rounded-2xl border border-amber-500/35 p-5 space-y-2" :class="isDark ? 'bg-amber-950/20' : 'bg-amber-50/70'">
                                <Clock3 class="w-6 h-6 text-amber-400" aria-hidden="true" />
                                <div class="text-3xl font-extrabold font-sans tabular-nums text-amber-400">{{ budget.warning_count }}</div>
                                <div class="text-[13.5px] font-semibold">Mendekati Batas (80–99%)</div>
                                <p class="text-[12px]" :class="isDark ? 'text-slate-400' : 'text-slate-600'">Notifikasi otomatis muncul sebagai pengingat.</p>
                            </div>
                            <div class="rounded-2xl border border-rose-500/35 p-5 space-y-2" :class="isDark ? 'bg-rose-950/20' : 'bg-rose-50/70'">
                                <AlertTriangle class="w-6 h-6 text-rose-400" aria-hidden="true" />
                                <div class="text-3xl font-extrabold font-sans tabular-nums text-rose-400">{{ budget.exceeded_count }}</div>
                                <div class="text-[13.5px] font-semibold">Melebihi Pagu (≥100%)</div>
                                <p class="text-[12px]" :class="isDark ? 'text-slate-400' : 'text-slate-600'">Perlu evaluasi dan penyesuaian realokasi belanja.</p>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 7: GALERI BUKTI & LAPORAN -->
                    <section v-else-if="currentSlide === 6" class="space-y-6">
                        <div class="text-center space-y-2 max-w-2xl mx-auto">
                            <span class="text-[12px] font-semibold uppercase tracking-widest text-blue-400">Arsip &amp; Pelaporan</span>
                            <h2 class="text-3xl sm:text-4xl font-bold tracking-tight">Galeri Bukti &amp; Laporan Siap Cetak</h2>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
                            <!-- Ilustrasi Stack Kartu Bukti -->
                            <div class="rounded-2xl border p-6 space-y-4" :class="isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white shadow-sm'">
                                <div class="flex items-center gap-2 text-[14px] font-semibold">
                                    <Layers class="w-5 h-5 text-blue-400" aria-hidden="true" />
                                    <span>Galeri Bukti Transaksi</span>
                                </div>
                                <div class="relative h-44 flex items-center justify-center">
                                    <div class="w-56 h-32 rounded-xl border absolute -rotate-6 -translate-x-3" :class="isDark ? 'border-white/10 bg-slate-800' : 'border-slate-200 bg-slate-100'" />
                                    <div class="w-56 h-32 rounded-xl border absolute rotate-3 translate-x-2" :class="isDark ? 'border-white/15 bg-slate-700' : 'border-slate-200 bg-slate-50'" />
                                    <div class="relative w-56 h-32 rounded-xl border border-blue-500/40 p-4 flex flex-col justify-between shadow-xl" :class="isDark ? 'bg-[#0f172a]' : 'bg-white'">
                                        <div class="flex items-center justify-between text-[11px]">
                                            <span class="font-semibold text-blue-400 font-sans tabular-nums">BKK-2612-001</span>
                                            <span class="px-2 py-0.5 rounded-full bg-blue-500/15 text-blue-400 font-semibold">3 berkas</span>
                                        </div>
                                        <div class="text-[12.5px] font-semibold">Tumpukan Multi-Foto Kuitansi</div>
                                        <div class="text-[11px]" :class="isDark ? 'text-slate-400' : 'text-slate-500'">Klik sekali untuk perbesar &amp; periksa detail</div>
                                    </div>
                                </div>
                                <p class="text-[12.5px] text-center" :class="isDark ? 'text-slate-400' : 'text-slate-600'">
                                    Total <strong>{{ metrics.total_attachments }}</strong> berkas tersimpan aman dan terlindungi hak akses login.
                                </p>
                            </div>

                            <!-- 3 Format Keluaran Laporan -->
                            <div class="space-y-3.5">
                                <div
                                    v-for="fmt in [
                                        { icon: Printer, title: 'PDF Siap Cetak (Tegak & Mendatar)', desc: 'Lengkap dengan kop sekolah, watermark opsional, nomor halaman otomatis, blok tanda tangan, dan halaman lampiran foto bukti.' },
                                        { icon: FileSpreadsheet, title: 'Excel (.xlsx)', desc: 'Struktur tabel rapi per transaksi, kategori, akun, dan sumber dana untuk kebutuhan olah data lanjutan.' },
                                        { icon: Wallet, title: 'Template Fleksibel', desc: 'Atur tampilan header, footer, logo, dan bagian rekap yang ingin ditampilkan ala Google Docs.' },
                                    ]"
                                    :key="fmt.title"
                                    class="rounded-2xl border p-4 flex items-start gap-3.5"
                                    :class="isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white shadow-sm'"
                                >
                                    <div class="w-10 h-10 rounded-xl bg-blue-500/15 text-blue-400 grid place-items-center shrink-0">
                                        <component :is="fmt.icon" class="w-5 h-5" aria-hidden="true" />
                                    </div>
                                    <div>
                                        <h3 class="text-[14px] font-bold">{{ fmt.title }}</h3>
                                        <p class="text-[12.5px] mt-0.5 leading-relaxed" :class="isDark ? 'text-slate-400' : 'text-slate-600'">{{ fmt.desc }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 8: TATA KELOLA & AUDIT -->
                    <section v-else-if="currentSlide === 7" class="space-y-6">
                        <div class="text-center space-y-2 max-w-2xl mx-auto">
                            <span class="text-[12px] font-semibold uppercase tracking-widest text-blue-400">Transparansi &amp; Keamanan</span>
                            <h2 class="text-3xl sm:text-4xl font-bold tracking-tight">Peran Jelas, Periode Terkunci, Jejak Audit Utuh</h2>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="rounded-2xl border p-5 space-y-2.5" :class="isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white shadow-sm'">
                                <Users class="w-6 h-6 text-blue-400" aria-hidden="true" />
                                <h3 class="text-[15px] font-bold">Admin Sistem</h3>
                                <div class="text-[12px] text-blue-400 font-semibold font-sans tabular-nums">{{ metrics.roles.admin }} akun aktif</div>
                                <p class="text-[12.5px]" :class="isDark ? 'text-slate-400' : 'text-slate-600'">Mengelola konfigurasi teknis, kunci layanan OCR, tema bawaan, serta akses pengguna.</p>
                            </div>
                            <div class="rounded-2xl border p-5 space-y-2.5" :class="isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white shadow-sm'">
                                <ArrowLeftRight class="w-6 h-6 text-emerald-400" aria-hidden="true" />
                                <h3 class="text-[15px] font-bold">Bendahara</h3>
                                <div class="text-[12px] text-emerald-400 font-semibold font-sans tabular-nums">{{ metrics.roles.bendahara }} akun aktif</div>
                                <p class="text-[12.5px]" :class="isDark ? 'text-slate-400' : 'text-slate-600'">Mencatat arus kas, memindai kuitansi, mengatur anggaran, dan menutup periode bulanan.</p>
                            </div>
                            <div class="rounded-2xl border p-5 space-y-2.5" :class="isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white shadow-sm'">
                                <ShieldCheck class="w-6 h-6 text-amber-400" aria-hidden="true" />
                                <h3 class="text-[15px] font-bold">Pembaca (Hanya Lihat)</h3>
                                <div class="text-[12px] text-amber-400 font-semibold font-sans tabular-nums">{{ metrics.roles.pembaca }} akun aktif</div>
                                <p class="text-[12.5px]" :class="isDark ? 'text-slate-400' : 'text-slate-600'">Ideal untuk Kepala Sekolah atau Komite memantau dashboard, laporan, dan audit tanpa risiko salah ubah.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="rounded-2xl border p-4 flex items-start gap-3" :class="isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white shadow-sm'">
                                <Lock class="w-5 h-5 text-amber-400 shrink-0 mt-0.5" aria-hidden="true" />
                                <div>
                                    <div class="text-[13.5px] font-bold">Tutup Periode Bulanan</div>
                                    <p class="text-[12.5px]" :class="isDark ? 'text-slate-400' : 'text-slate-600'">Bulan yang sudah ditutup dikunci otomatis agar laporan yang sudah ditandatangani tidak berubah tanpa sengaja.</p>
                                </div>
                            </div>
                            <div class="rounded-2xl border p-4 flex items-start gap-3" :class="isDark ? 'border-white/10 bg-white/5' : 'border-slate-200 bg-white shadow-sm'">
                                <ShieldCheck class="w-5 h-5 text-emerald-400 shrink-0 mt-0.5" aria-hidden="true" />
                                <div>
                                    <div class="text-[13.5px] font-bold">Riwayat Perubahan Sebelum vs Sesudah</div>
                                    <p class="text-[12.5px]" :class="isDark ? 'text-slate-400' : 'text-slate-600'">Setiap koreksi dan pembatalan transaksi tercatat lengkap dengan nama pelaku, waktu WIB, dan alasan.</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- SLIDE 9: PENUTUP & CTA -->
                    <section v-else class="flex flex-col items-center text-center gap-6 py-6">
                        <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-blue-500 to-emerald-500 grid place-items-center text-white shadow-xl">
                            <CheckCircle2 class="w-8 h-8" aria-hidden="true" />
                        </div>

                        <div class="space-y-2.5 max-w-2xl">
                            <h2 class="text-3xl sm:text-5xl font-extrabold tracking-tight">Siap Digunakan untuk Tata Kelola Lebih Baik</h2>
                            <p class="text-[15px]" :class="isDark ? 'text-slate-400' : 'text-slate-600'">
                                Semua angka terpusat, bukti digital terawat, dan laporan siap dipertanggungjawabkan kapan saja.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                            <Link
                                href="/dashboard"
                                class="inline-flex items-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white px-5 py-3 text-[14px] font-semibold shadow-lg transition"
                            >
                                <span>Buka Dashboard</span>
                                <ArrowRight class="w-4 h-4" aria-hidden="true" />
                            </Link>
                            <Link
                                href="/laporan/bulanan"
                                class="inline-flex items-center gap-2 rounded-xl border px-5 py-3 text-[14px] font-semibold transition"
                                :class="isDark ? 'border-white/15 bg-white/5 hover:bg-white/10 text-white' : 'border-slate-300 bg-white hover:bg-slate-50 text-slate-800'"
                            >
                                <FileSpreadsheet class="w-4 h-4" aria-hidden="true" />
                                <span>Lihat Laporan Bulanan</span>
                            </Link>
                            <Link
                                href="/scans/create"
                                class="inline-flex items-center gap-2 rounded-xl border px-5 py-3 text-[14px] font-semibold transition"
                                :class="isDark ? 'border-white/15 bg-white/5 hover:bg-white/10 text-white' : 'border-slate-300 bg-white hover:bg-slate-50 text-slate-800'"
                            >
                                <ScanLine class="w-4 h-4" aria-hidden="true" />
                                <span>Pindai Kuitansi</span>
                            </Link>
                        </div>

                        <div v-if="school.principal_name || school.treasurer_name" class="pt-4 text-[12.5px] flex flex-wrap items-center justify-center gap-4" :class="isDark ? 'text-slate-400' : 'text-slate-500'">
                            <span v-if="school.principal_name">Kepala Sekolah: <strong :class="isDark ? 'text-slate-200' : 'text-slate-800'">{{ school.principal_name }}</strong></span>
                            <span v-if="school.treasurer_name">Bendahara: <strong :class="isDark ? 'text-slate-200' : 'text-slate-800'">{{ school.treasurer_name }}</strong></span>
                        </div>
                    </section>
                </div>
            </Transition>

            <!-- Print-Only: Tampilkan seluruh 9 slide berurutan (1 halaman landscape per slide) -->
            <div class="hidden print:block w-full">
                <section class="print-slide">
                    <h1 class="text-4xl font-bold">Buku Kas Sekolah</h1>
                    <p class="text-xl mt-2">{{ school.name }} · {{ period_label }}</p>
                    <p class="mt-4">{{ metrics.total_transactions }} transaksi aktif · {{ metrics.total_attachments }} berkas bukti · {{ metrics.active_accounts_count }} akun aktif</p>
                </section>
                <section class="print-slide">
                    <h2 class="text-2xl font-bold mb-3">Masalah vs Solusi</h2>
                    <p>Dari pencatatan manual yang rawan selisih menuju pembukuan terpadu dengan saldo otomatis, arsip digital, laporan sekali klik, dan riwayat audit lengkap.</p>
                </section>
                <section class="print-slide">
                    <h2 class="text-2xl font-bold mb-3">Alur Kerja 3 Langkah</h2>
                    <p>1. Catat atau Pindai Kuitansi · 2. Saldo &amp; Anggaran Terbarui Otomatis · 3. Tutup Periode &amp; Unduh Laporan PDF/Excel.</p>
                </section>
                <section class="print-slide">
                    <h2 class="text-2xl font-bold mb-3">Pindai Kuitansi Cerdas (OCR)</h2>
                    <p>Mendukung 1–5 foto nota per transaksi dengan verifikasi wajib bendahara. Status OCR: {{ metrics.ocr_enabled ? 'Aktif' : 'Mode Manual' }}.</p>
                </section>
                <section class="print-slide">
                    <h2 class="text-2xl font-bold mb-3">Kondisi Kas · {{ period_label }}</h2>
                    <p>Saldo Akhir: {{ formatRupiah(financial.closing_balance) }} | Kas Masuk: {{ formatRupiah(financial.total_in) }} | Kas Keluar: {{ formatRupiah(financial.total_out) }}</p>
                </section>
                <section class="print-slide">
                    <h2 class="text-2xl font-bold mb-3">Kendali Anggaran · {{ budget.period_label }}</h2>
                    <p>Realisasi {{ formatRupiah(budget.total_realized) }} dari pagu {{ formatRupiah(budget.total_budget) }} ({{ budget.overall_pct }}%). Aman: {{ okBudgetCount }}, Mendekati: {{ budget.warning_count }}, Melebihi: {{ budget.exceeded_count }}.</p>
                </section>
                <section class="print-slide">
                    <h2 class="text-2xl font-bold mb-3">Galeri Bukti &amp; Laporan</h2>
                    <p>{{ metrics.total_attachments }} berkas bukti digital tersimpan aman. Ekspor PDF (Tegak/Mendatar + Lampiran Foto), Excel (.xlsx), dan Cetak Langsung.</p>
                </section>
                <section class="print-slide">
                    <h2 class="text-2xl font-bold mb-3">Tata Kelola, Peran &amp; Audit</h2>
                    <p>Admin Sistem ({{ metrics.roles.admin }}), Bendahara ({{ metrics.roles.bendahara }}), Pembaca ({{ metrics.roles.pembaca }}). Periode terkunci &amp; jejak audit sebelum-sesudah.</p>
                </section>
                <section class="print-slide">
                    <h2 class="text-2xl font-bold mb-3">Terima Kasih</h2>
                    <p>{{ school.name }} · {{ school.address }}</p>
                </section>
            </div>
        </main>

        <!-- Bottom Navigation Bar -->
        <footer
            class="relative z-20 h-14 shrink-0 px-4 md:px-6 flex items-center justify-between gap-3 border-t backdrop-blur-md no-print"
            :class="isDark ? 'border-white/10 bg-[#090d16]/75' : 'border-slate-200 bg-white/80'"
        >
            <button
                type="button"
                :disabled="currentSlide === 0"
                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-[12.5px] font-medium border transition disabled:opacity-35 disabled:cursor-not-allowed"
                :class="isDark ? 'border-white/15 hover:bg-white/10' : 'border-slate-200 hover:bg-slate-100'"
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
                        ? 'w-7 bg-blue-500'
                        : isDark ? 'w-2 bg-white/25 hover:bg-white/50' : 'w-2 bg-slate-300 hover:bg-slate-400'"
                    @click="goToSlide(idx)"
                />
            </div>

            <button
                type="button"
                :disabled="currentSlide === totalSlides - 1"
                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-[12.5px] font-medium transition disabled:opacity-35 disabled:cursor-not-allowed bg-blue-600 hover:bg-blue-500 text-white"
                @click="nextSlide"
            >
                <span class="hidden sm:inline">Berikutnya</span>
                <ChevronRight class="w-4 h-4" aria-hidden="true" />
            </button>
        </footer>

        <!-- Overview Grid Modal (Tekan G) -->
        <div
            v-if="overviewOpen"
            class="fixed inset-0 z-50 bg-black/70 backdrop-blur-md flex items-center justify-center p-4 no-print"
            @click.self="overviewOpen = false"
        >
            <div
                class="w-full max-w-4xl rounded-2xl border p-5 space-y-4 shadow-2xl"
                :class="isDark ? 'border-white/15 bg-[#0f172a] text-white' : 'border-slate-200 bg-white text-slate-900'"
            >
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold">Daftar Slide Presentasi</h3>
                    <button
                        type="button"
                        aria-label="Tutup daftar slide"
                        class="h-8 w-8 rounded-lg grid place-items-center border"
                        :class="isDark ? 'border-white/15 hover:bg-white/10' : 'border-slate-200 hover:bg-slate-100'"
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
                        class="rounded-xl border p-4 text-left transition space-y-1.5"
                        :class="currentSlide === idx
                            ? 'border-blue-500 bg-blue-500/15 ring-2 ring-blue-500/30'
                            : isDark ? 'border-white/10 bg-white/5 hover:bg-white/10' : 'border-slate-200 bg-slate-50 hover:bg-slate-100'"
                        @click="goToSlide(idx)"
                    >
                        <div class="text-[11px] font-bold font-sans tabular-nums text-blue-400">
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
    transition: opacity 0.24s ease, transform 0.24s ease;
}

.slide-next-enter-from {
    opacity: 0;
    transform: translateX(28px);
}
.slide-next-leave-to {
    opacity: 0;
    transform: translateX(-28px);
}

.slide-prev-enter-from {
    opacity: 0;
    transform: translateX(-28px);
}
.slide-prev-leave-to {
    opacity: 0;
    transform: translateX(28px);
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
