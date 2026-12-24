<script setup lang="ts">
import OcrVerificationForm from '@/components/scans/OcrVerificationForm.vue';
import ReceiptPhotoViewer from '@/components/scans/ReceiptPhotoViewer.vue';
import {
    AlertDialog,
    Badge,
    Button,
    Card,
    ResizableSplitPane,
    Stepper,
    UiAlert,
    UiEmptyState,
    UiProgress,
    UiSkeleton,
    type StepItem,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type {
    AccountOption,
    CategoryOption,
    CategorySuggestion,
    DuplicateWarning,
    FundSourceOption,
    OcrScanPayload,
    ReceiptTypeOption,
} from '@/types';
import { Head, Link, router, usePoll } from '@inertiajs/vue3';
import { ArrowLeft, ExternalLink, Trash2 } from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        scan: OcrScanPayload;
        accounts: AccountOption[];
        categories: CategoryOption[];
        fundSources: FundSourceOption[];
        receiptTypes: ReceiptTypeOption[];
        confidenceThreshold: number;
        initialHashDuplicates: DuplicateWarning[];
        categorySuggestions?: CategorySuggestion[];
        defaultDate: string;
    }>(),
    {
        categorySuggestions: () => [],
    },
);

const isPending = computed(() =>
    props.scan.status === 'uploaded'
    || props.scan.status === 'queued'
    || props.scan.status === 'processing',
);
const isReviewable = computed(() =>
    props.scan.status === 'needs_review' || props.scan.status === 'failed',
);
const isConfirmed = computed(() => props.scan.status === 'confirmed');
const isDiscarded = computed(() => props.scan.status === 'discarded');

const discardDialogOpen = ref(false);

const scanSteps: StepItem[] = [
    { key: 'upload', title: 'Ambil / Unggah Foto', description: 'Foto kuitansi tersimpan' },
    { key: 'process', title: 'Proses OCR', description: 'Pembacaan otomatis / manual' },
    { key: 'verify', title: 'Verifikasi & Simpan', description: 'Cocokkan dan konfirmasi' },
];

const currentStepIndex = computed(() => {
    if (isPending.value) return 1;
    if (isReviewable.value || isConfirmed.value) return 2;
    return 0;
});

// FR-OCR-03: Polling status otomatis sampai selesai diproses.
const { start, stop } = usePoll(
    2500,
    { only: ['scan', 'initialHashDuplicates', 'categorySuggestions'] },
    { autoStart: false },
);

onMounted(() => {
    if (isPending.value) {
        start();
    }
});

watch(isPending, (pending) => {
    if (!pending) {
        stop();
    } else {
        start();
    }
});

function discardScan() {
    router.delete(`/scans/${props.scan.id}`);
}

function handleDiscardConfirmed() {
    discardDialogOpen.value = false;
    discardScan();
}
</script>

<template>
    <Head :title="`Verifikasi Pindai #${scan.id} · Buku Kas Sekolah`" />

    <AppLayout
        :title="`Pindai Kuitansi #${scan.id}`"
        icon="scan"
        :breadcrumbs="[
            { label: 'Pindai Kuitansi', href: '/scans/create' },
            { label: `Verifikasi #${scan.id}` },
        ]"
    >
        <div class="p-4 md:p-5 space-y-4">
            <!-- Page Header & Action Bar -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-base font-semibold text-[var(--text-primary)]">
                        Pindai Kuitansi #{{ scan.id }}
                    </h1>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">
                        Bandingkan foto bukti asli dengan hasil pembacaan sebelum menyimpan ke Buku Kas.
                    </p>
                </div>
                <Link href="/scans/create">
                    <Button variant="secondary" size="sm">
                        <template #icon-left>
                            <ArrowLeft class="w-3.5 h-3.5" aria-hidden="true" />
                        </template>
                        Scan Baru
                    </Button>
                </Link>
            </div>

            <!-- Stepper Alur Scan -->
            <Card v-if="!isDiscarded" variant="bordered" padding="md">
                <Stepper :steps="scanSteps" :current-step="currentStepIndex" />
            </Card>
            <!-- Status Pending (Queued / Processing) -->
            <div v-if="isPending" class="max-w-2xl mx-auto space-y-4">
                <Card variant="bordered" padding="lg">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h2 class="text-[15px] font-semibold text-[var(--text-primary)]">
                                    Memproses Kuitansi…
                                </h2>
                                <p class="text-[12.5px] text-[var(--text-secondary)]">
                                    Halaman ini memperbarui status secara otomatis. Mohon tunggu sebentar.
                                </p>
                            </div>
                            <Badge variant="info" size="sm">{{ scan.status_label }}</Badge>
                        </div>

                        <UiProgress indeterminate label="Menjalankan ekstraksi OCR pada foto kuitansi" />

                        <div class="space-y-2 pt-2">
                            <UiSkeleton variant="title" />
                            <UiSkeleton variant="text" :lines="3" />
                        </div>

                        <div v-if="scan.attachments.length > 0" class="flex gap-2 overflow-x-auto pt-2 border-t border-[var(--border-subtle)]">
                            <img
                                v-for="att in scan.attachments"
                                :key="att.id"
                                :src="att.url"
                                :alt="att.original_name"
                                class="w-20 h-20 object-cover rounded-[var(--radius-sm)] border border-[var(--border-default)] shrink-0"
                            />
                        </div>

                        <div class="flex justify-end pt-2 border-t border-[var(--border-subtle)]">
                            <Button
                                variant="ghost"
                                size="sm"
                                class="text-[var(--danger-fg)]"
                                @click="discardDialogOpen = true"
                            >
                                <template #icon-left>
                                    <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
                                </template>
                                Batalkan &amp; Buang Draf
                            </Button>
                        </div>
                    </div>
                </Card>

                <AlertDialog
                    :open="discardDialogOpen"
                    title="Buang Draf Scan OCR?"
                    description="Draf pemindaian ini beserta seluruh foto terlampir akan dihapus permanen."
                    confirm-label="Ya, Buang Draf"
                    @cancel="discardDialogOpen = false"
                    @confirm="handleDiscardConfirmed"
                />
            </div>

            <!-- Status Reviewable (Needs Review / Failed — FR-OCR-07 Side-by-side desktop, stacked mobile) -->
            <template v-else-if="isReviewable">
                <!-- Desktop: Split Pane berdampingan -->
                <div class="hidden lg:block">
                    <ResizableSplitPane
                        :model-value="46"
                        :min-first="30"
                        :max-first="65"
                        storage-key="kas_ocr_split_ratio"
                    >
                        <template #first>
                            <div class="pr-3 h-full">
                                <ReceiptPhotoViewer :attachments="scan.attachments" />
                            </div>
                        </template>
                        <template #second>
                            <div class="pl-3">
                                <OcrVerificationForm
                                    :scan="scan"
                                    :accounts="accounts"
                                    :categories="categories"
                                    :fund-sources="fundSources"
                                    :receipt-types="receiptTypes"
                                    :confidence-threshold="confidenceThreshold"
                                    :initial-hash-duplicates="initialHashDuplicates"
                                    :category-suggestions="categorySuggestions"
                                    :default-date="defaultDate"
                                    @discard="discardScan"
                                />
                            </div>
                        </template>
                    </ResizableSplitPane>
                </div>

                <!-- Mobile / Tablet: Bertumpuk -->
                <div class="lg:hidden space-y-4">
                    <ReceiptPhotoViewer :attachments="scan.attachments" />
                    <OcrVerificationForm
                        :scan="scan"
                        :accounts="accounts"
                        :categories="categories"
                        :fund-sources="fundSources"
                        :receipt-types="receiptTypes"
                        :confidence-threshold="confidenceThreshold"
                        :initial-hash-duplicates="initialHashDuplicates"
                        :category-suggestions="categorySuggestions"
                        :default-date="defaultDate"
                        @discard="discardScan"
                    />
                </div>
            </template>

            <!-- Status Confirmed -->
            <div v-else-if="isConfirmed" class="max-w-xl mx-auto">
                <Card variant="bordered" padding="lg">
                    <div class="space-y-4">
                        <UiAlert variant="success" title="Draf sudah dikonfirmasi">
                            Scan #{{ scan.id }} telah dicatat sebagai transaksi aktif di Buku Kas.
                        </UiAlert>
                        <div class="flex flex-wrap gap-2">
                            <Link v-if="scan.confirmed_transaction_id" :href="`/transactions/${scan.confirmed_transaction_id}`">
                                <Button variant="primary">
                                    Lihat Transaksi #{{ scan.confirmed_transaction_id }}
                                    <template #icon-right>
                                        <ExternalLink class="w-4 h-4" aria-hidden="true" />
                                    </template>
                                </Button>
                            </Link>
                            <Link href="/scans/create">
                                <Button variant="secondary">Pindai Kuitansi Lain</Button>
                            </Link>
                        </div>
                    </div>
                </Card>
            </div>

            <!-- Status Discarded -->
            <div v-else-if="isDiscarded" class="max-w-xl mx-auto py-8">
                <UiEmptyState
                    sticker="empty-folder"
                    title="Draf Scan Sudah Dibuang"
                    description="Draf ini beserta foto sementara sudah dihapus dan tidak memengaruhi saldo Buku Kas."
                >
                    <template #action>
                        <Link href="/scans/create">
                            <Button variant="primary">Pindai Kuitansi Baru</Button>
                        </Link>
                    </template>
                </UiEmptyState>
            </div>
        </div>
    </AppLayout>
</template>
