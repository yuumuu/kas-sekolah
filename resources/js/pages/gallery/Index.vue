<script setup lang="ts">
import ReceiptPhotoViewer from '@/components/scans/ReceiptPhotoViewer.vue';
import {
    AccountingNumber,
    Badge,
    Button,
    DonutChart,
    FiscalPeriodSelector,
    Input,
    Modal,
    Tooltip,
    UiEmptyState,
    UiPagination,
    UiProgress,
    UiSelect,
    type FiscalPeriodValue,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AccountOption, AttachmentItem } from '@/types';
import { formatDateId, formatRupiah } from '@/utils/format';
import { Head, Link, router } from '@inertiajs/vue3';
import { ExternalLink, FileText, Layers, RotateCcw, Search } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface GalleryItem {
    id: number;
    reference_no: string;
    trx_date: string;
    type: 'in' | 'out';
    amount: number;
    description: string;
    counterparty: string | null;
    account_name: string | null;
    category_name: string | null;
    fund_source_name: string | null;
    attachments_count: number;
    attachments: AttachmentItem[];
}

const props = defineProps<{
    items: {
        data: GalleryItem[];
        current_page: number;
        last_page: number;
        total: number;
    };
    accounts: AccountOption[];
    stats: {
        transactions_count: number;
        files_count: number;
        image_files_count?: number;
        pdf_files_count?: number;
        in_transactions_count?: number;
        out_transactions_count?: number;
        total_posted_transactions?: number;
        coverage_pct?: number;
        receipt_required_threshold?: number;
        above_threshold_total?: number;
        above_threshold_covered?: number;
    };
    filters: {
        period: string;
        default_period: string;
        account_id: number | null;
        type: string;
        q: string;
    };
}>();

const search = ref(props.filters.q);
const accountId = ref(props.filters.account_id ? String(props.filters.account_id) : '');
const typeFilter = ref(props.filters.type);
const showAllPeriods = ref(props.filters.period === 'all');
const activePeriod = ref(props.filters.period === 'all' ? props.filters.default_period : props.filters.period);

const previewItem = ref<GalleryItem | null>(null);

const accountOptions = computed(() => [
    { value: '', label: 'Semua Akun' },
    ...props.accounts.map((acc) => ({
        value: String(acc.id),
        label: acc.name,
    })),
]);

const typeOptions = [
    { value: '', label: 'Semua Jenis' },
    { value: 'out', label: 'Kas Keluar' },
    { value: 'in', label: 'Kas Masuk' },
];

const fiscalValue = computed<FiscalPeriodValue>(() => {
    const match = /^(\d{4})-(\d{2})$/.exec(activePeriod.value);
    if (match) {
        return { year: Number(match[1]), month: Number(match[2]) };
    }
    const now = new Date();
    return { year: now.getFullYear(), month: now.getMonth() + 1 };
});

function buildQuery(page = 1): Record<string, string | number> {
    const query: Record<string, string | number> = {
        period: showAllPeriods.value ? 'all' : activePeriod.value,
    };
    if (accountId.value) query.account_id = accountId.value;
    if (typeFilter.value) query.type = typeFilter.value;
    if (search.value.trim()) query.q = search.value.trim();
    if (page > 1) query.page = page;
    return query;
}

function applyFilter(page = 1) {
    router.get('/galeri-bukti', buildQuery(page), { preserveState: true, preserveScroll: true });
}

function onPeriodChange(val: FiscalPeriodValue) {
    activePeriod.value = `${val.year}-${String(val.month ?? 1).padStart(2, '0')}`;
    showAllPeriods.value = false;
    applyFilter(1);
}

function toggleAllPeriods() {
    showAllPeriods.value = !showAllPeriods.value;
    applyFilter(1);
}

function resetFilters() {
    search.value = '';
    accountId.value = '';
    typeFilter.value = '';
    showAllPeriods.value = false;
    activePeriod.value = props.filters.default_period;
    router.get('/galeri-bukti');
}

function coverAttachment(item: GalleryItem): AttachmentItem | null {
    return item.attachments.find((a) => a.mime.startsWith('image/')) ?? item.attachments[0] ?? null;
}

const fileTypeDonutItems = computed(() => [
    { label: 'Foto Kuitansi', value: props.stats.image_files_count ?? 0, color: '#266df0' },
    { label: 'Dokumen PDF', value: props.stats.pdf_files_count ?? 0, color: '#f59e0b' },
]);

const thresholdCompliancePct = computed(() => {
    const total = props.stats.above_threshold_total ?? 0;
    const covered = props.stats.above_threshold_covered ?? 0;
    if (total <= 0) return 100;
    return Math.round((covered / total) * 1000) / 10;
});

const previewImageAttachments = computed(() =>
    previewItem.value ? previewItem.value.attachments.filter((a) => a.mime.startsWith('image/')) : [],
);

const previewPdfAttachments = computed(() =>
    previewItem.value ? previewItem.value.attachments.filter((a) => !a.mime.startsWith('image/')) : [],
);
</script>

<template>
    <Head title="Galeri Bukti · Buku Kas Sekolah" />

    <AppLayout
        title="Galeri Bukti"
        icon="scan"
        :breadcrumbs="[{ label: 'Galeri Bukti' }]"
    >
        <!-- Filter Strip -->
        <form
            class="flex flex-wrap items-center justify-between gap-2.5 px-4 py-2.5 border-b border-[var(--border-default)] bg-[var(--bg-canvas)] text-[12px]"
            @submit.prevent="applyFilter(1)"
        >
            <div class="flex flex-wrap items-center gap-2">
                <FiscalPeriodSelector
                    :model-value="fiscalValue"
                    mode="month"
                    hide-open-status
                    :disabled="showAllPeriods"
                    @update:model-value="onPeriodChange"
                />

                <Button
                    type="button"
                    size="sm"
                    :variant="showAllPeriods ? 'primary' : 'secondary'"
                    @click="toggleAllPeriods"
                >
                    Semua Bulan
                </Button>

                <div class="min-w-[145px]">
                    <UiSelect
                        v-model="accountId"
                        :options="accountOptions"
                        aria-label="Filter akun kas"
                        @update:model-value="() => applyFilter(1)"
                    />
                </div>

                <div class="min-w-[130px]">
                    <UiSelect
                        v-model="typeFilter"
                        :options="typeOptions"
                        aria-label="Filter jenis transaksi"
                        @update:model-value="() => applyFilter(1)"
                    />
                </div>

                <div class="w-48 sm:w-56">
                    <Input
                        id="gallery-search"
                        v-model="search"
                        placeholder="Cari uraian, toko, no. bukti..."
                        clearable
                    />
                </div>

                <Tooltip text="Cari bukti">
                    <Button type="submit" variant="primary" size="icon" class="!h-9 !w-9" aria-label="Cari bukti">
                        <Search class="w-4 h-4" aria-hidden="true" />
                    </Button>
                </Tooltip>
                <Tooltip text="Reset filter">
                    <Button type="button" variant="secondary" size="icon" class="!h-9 !w-9" aria-label="Reset filter" @click="resetFilters">
                        <RotateCcw class="w-4 h-4" aria-hidden="true" />
                    </Button>
                </Tooltip>
            </div>

            <div class="text-[12px] text-[var(--text-secondary)] font-sans tabular-nums">
                <strong class="text-[var(--text-primary)]">{{ stats.transactions_count }}</strong> transaksi ·
                <strong class="text-[var(--text-primary)]">{{ stats.files_count }}</strong> berkas bukti
            </div>
        </form>

        <!-- Ringkasan Visual Kelengkapan Bukti -->
        <section
            v-if="(stats.total_posted_transactions ?? 0) > 0 || stats.files_count > 0"
            class="px-4 md:px-5 pt-4 bg-[var(--bg-canvas)]"
        >
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-3.5">
                <div class="lg:col-span-2 rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-4 flex flex-col justify-center gap-3.5">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[12.5px]">
                            <span class="font-semibold text-[var(--text-primary)]">Kelengkapan Bukti Transaksi</span>
                            <span class="font-sans tabular-nums text-[var(--text-secondary)]">
                                {{ stats.transactions_count }} dari {{ stats.total_posted_transactions ?? stats.transactions_count }} transaksi berlampiran
                            </span>
                        </div>
                        <UiProgress
                            :value="stats.coverage_pct ?? 0"
                            label="Persentase berlampiran"
                            show-actual-value
                            :max-decimals="1"
                            :variant="(stats.coverage_pct ?? 0) >= 80 ? 'success' : (stats.coverage_pct ?? 0) >= 50 ? 'warning' : 'danger'"
                        />
                    </div>

                    <div
                        v-if="(stats.receipt_required_threshold ?? 0) > 0"
                        class="pt-3 border-t border-[var(--border-subtle)] space-y-1.5"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[12px]">
                            <span class="font-medium text-[var(--text-secondary)]">
                                Kepatuhan Bukti Wajib (≥ {{ formatRupiah(stats.receipt_required_threshold ?? 0) }})
                            </span>
                            <span class="font-sans tabular-nums text-[var(--text-secondary)]">
                                {{ stats.above_threshold_covered ?? 0 }} / {{ stats.above_threshold_total ?? 0 }} transaksi lengkap
                            </span>
                        </div>
                        <UiProgress
                            :value="thresholdCompliancePct"
                            label="Kepatuhan ambang wajib"
                            show-actual-value
                            :max-decimals="1"
                            :variant="thresholdCompliancePct >= 90 ? 'success' : thresholdCompliancePct >= 70 ? 'warning' : 'danger'"
                        />
                    </div>
                </div>

                <div class="rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-4 space-y-2">
                    <div class="text-[12.5px] font-semibold text-[var(--text-primary)]">Komposisi Berkas Bukti</div>
                    <DonutChart
                        :items="fileTypeDonutItems"
                        center-label="Total Berkas"
                        :size="120"
                        :thickness="18"
                        empty-text="Belum ada berkas bukti."
                    />
                </div>
            </div>
        </section>

        <!-- Grid Galeri Bukti dengan Efek Stack -->
        <div class="flex-1 p-4 md:p-5 bg-[var(--bg-canvas)]">
            <UiEmptyState
                v-if="items.data.length === 0"
                sticker="empty-folder"
                title="Belum ada foto atau dokumen bukti"
                description="Transaksi yang memiliki lampiran kuitansi atau PDF akan muncul rapi di galeri ini."
            />

            <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                <button
                    v-for="item in items.data"
                    :key="item.id"
                    type="button"
                    class="group text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)] rounded-[var(--radius-lg)]"
                    @click="previewItem = item"
                >
                    <div class="relative pt-1.5">
                        <!-- Lapisan Stack Belakang (hanya untuk transaksi dengan lebih dari 1 berkas) -->
                        <div
                            v-if="item.attachments_count > 2"
                            aria-hidden="true"
                            class="absolute inset-x-3 top-0 bottom-3 rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-subtle)] -rotate-3 transition-transform duration-200 group-hover:-rotate-6"
                        />
                        <div
                            v-if="item.attachments_count > 1"
                            aria-hidden="true"
                            class="absolute inset-x-1.5 top-0.5 bottom-1.5 rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] rotate-2 transition-transform duration-200 group-hover:rotate-3 shadow-attio-xs"
                        />

                        <!-- Kartu Utama -->
                        <article class="relative rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden transition group-hover:border-[var(--brand-accent)] group-hover:shadow-attio-sm">
                            <!-- Pratinjau Gambar / PDF -->
                            <div class="relative h-44 bg-[var(--bg-subtle)] flex items-center justify-center overflow-hidden border-b border-[var(--border-subtle)]">
                                <img
                                    v-if="coverAttachment(item)?.mime.startsWith('image/')"
                                    :src="coverAttachment(item)!.url"
                                    :alt="item.description"
                                    class="w-full h-full object-cover transition-transform duration-200 group-hover:scale-[1.03]"
                                    loading="lazy"
                                />
                                <div v-else class="flex flex-col items-center gap-1.5 text-[var(--text-secondary)]">
                                    <FileText class="w-10 h-10 opacity-70" aria-hidden="true" />
                                    <span class="text-[11.5px] font-medium">Dokumen PDF</span>
                                </div>

                                <!-- Lencana Jumlah Tumpukan -->
                                <Badge
                                    v-if="item.attachments_count > 1"
                                    variant="brand"
                                    size="sm"
                                    class="!absolute top-2 right-2 shadow-attio-xs tabular-nums"
                                >
                                    <Layers class="w-3 h-3 shrink-0" aria-hidden="true" />
                                    <span>{{ item.attachments_count }} berkas</span>
                                </Badge>
                            </div>

                            <!-- Info Ringkas -->
                            <div class="p-3 space-y-1.5">
                                <div class="flex items-center justify-between gap-2 text-[11px] text-[var(--text-muted)] font-sans tabular-nums">
                                    <span class="font-medium text-[var(--text-secondary)] truncate">{{ item.reference_no }}</span>
                                    <span class="shrink-0">{{ formatDateId(item.trx_date) }}</span>
                                </div>

                                <div class="text-[13px] font-medium text-[var(--text-primary)] line-clamp-2 min-h-[2.4em]">
                                    {{ item.description }}
                                </div>

                                <div class="flex items-center justify-between gap-2 pt-1.5 border-t border-[var(--border-subtle)]">
                                    <span class="text-[11.5px] text-[var(--text-muted)] truncate">
                                        {{ item.counterparty || item.category_name || '-' }}
                                    </span>
                                    <AccountingNumber
                                        :value="item.type === 'in' ? item.amount : -item.amount"
                                        show-sign
                                        negative-format="minus"
                                        bold
                                        :color-mode="item.type === 'in' ? 'income' : 'expense'"
                                        class="text-[12.5px] shrink-0"
                                    />
                                </div>
                            </div>
                        </article>
                    </div>
                </button>
            </div>
        </div>

        <!-- Paginasi -->
        <footer
            v-if="items.last_page > 1"
            class="sticky bottom-0 z-10 min-h-[44px] px-4 py-2 border-t border-[var(--border-strong)] bg-[var(--bg-sidebar)]"
        >
            <UiPagination
                :current-page="items.current_page"
                :total-pages="items.last_page"
                :total-items="items.total"
                @update:current-page="(p) => applyFilter(p)"
            />
        </footer>

        <!-- Modal Lightbox Galeri -->
        <Modal
            :open="previewItem !== null"
            :title="previewItem ? `Bukti ${previewItem.reference_no} · ${previewItem.description}` : 'Pratinjau Bukti'"
            size="xl"
            @close="previewItem = null"
        >
            <div v-if="previewItem" class="space-y-4">
                <ReceiptPhotoViewer
                    v-if="previewImageAttachments.length > 0"
                    :attachments="previewImageAttachments"
                />

                <div v-if="previewPdfAttachments.length > 0" class="space-y-2">
                    <div class="text-[12px] font-semibold text-[var(--text-primary)]">Dokumen PDF Terlampir</div>
                    <div
                        v-for="pdf in previewPdfAttachments"
                        :key="pdf.id"
                        class="flex items-center justify-between gap-2 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-subtle)] px-3 py-2 text-[12.5px]"
                    >
                        <span class="inline-flex items-center gap-2 min-w-0">
                            <FileText class="w-4 h-4 text-[var(--text-secondary)] shrink-0" aria-hidden="true" />
                            <span class="truncate">{{ pdf.original_name }}</span>
                        </span>
                        <a :href="pdf.url" target="_blank" rel="noopener">
                            <Button size="xs" variant="secondary">
                                <template #icon-left>
                                    <ExternalLink class="w-3.5 h-3.5" aria-hidden="true" />
                                </template>
                                Buka PDF
                            </Button>
                        </a>
                    </div>
                </div>
            </div>

            <template #footer>
                <Button variant="secondary" @click="previewItem = null">Tutup</Button>
                <Link v-if="previewItem" :href="`/transactions/${previewItem.id}`">
                    <Button variant="primary">
                        Lihat Detail Transaksi
                        <template #icon-right>
                            <ExternalLink class="w-3.5 h-3.5" aria-hidden="true" />
                        </template>
                    </Button>
                </Link>
            </template>
        </Modal>
    </AppLayout>
</template>
