<script setup lang="ts">
import CameraCaptureModal from '@/components/scans/CameraCaptureModal.vue';
import {
    AlertDialog,
    Badge,
    Button,
    Card,
    DataTable,
    Stepper,
    StickerIcon,
    Tooltip,
    UiAlert,
    type DataTableColumn,
    type StepItem,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { OcrDraftSummary, SharedData } from '@/types';
import { formatDateId, formatRupiah } from '@/utils/format';
import { compressScanImage } from '@/utils/imageCompressor';
import { formatFileSize } from '@/utils/transactionRules';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    Camera,
    ImagePlus,
    ScanLine,
    Trash2,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';

const props = defineProps<{
    recentDrafts: OcrDraftSummary[];
    executionMode: string;
    driver: string;
}>();

const draftColumns: DataTableColumn[] = [
    { key: 'id', label: 'ID', width: '72px' },
    { key: 'status', label: 'Status' },
    { key: 'vendor', label: 'Toko / Nominal' },
    { key: 'attachments_count', label: 'Foto', width: '90px' },
    { key: 'created_at', label: 'Tanggal Unggah', width: '140px' },
    { key: 'actions', label: 'Aksi', width: '190px', align: 'right' },
];

const draftRows = computed(() => props.recentDrafts as unknown as Record<string, unknown>[]);
const asDraft = (row: Record<string, unknown>) => row as unknown as OcrDraftSummary;

interface StagedPhoto {
    id: string;
    file: File;
    previewUrl: string;
    originalSize: number;
    compressedSize: number;
    compressed: boolean;
}

const page = usePage<SharedData>();
const ocrEnabled = computed(() => Boolean(page.props.appSettings?.ocr_enabled));
const maxPhotos = computed(() => Math.max(1, page.props.appSettings?.max_scan_photos ?? 5));
const maxUploadMb = computed(() => Math.max(1, page.props.appSettings?.max_upload_size_mb ?? 10));

const cameraInputRef = ref<HTMLInputElement | null>(null);
const galleryInputRef = ref<HTMLInputElement | null>(null);
const cameraModalOpen = ref(false);
const stagedPhotos = ref<StagedPhoto[]>([]);
const compressing = ref(false);
const localErrors = ref<string[]>([]);
const discardingDraft = ref<OcrDraftSummary | null>(null);

const scanSteps: StepItem[] = [
    { key: 'upload', title: 'Ambil / Unggah Foto', description: '1 sampai 5 foto berurutan' },
    { key: 'process', title: 'Proses OCR', description: 'Pembacaan otomatis / manual' },
    { key: 'verify', title: 'Verifikasi & Simpan', description: 'Cocokkan dan konfirmasi' },
];

const form = useForm({
    photos: [] as File[],
});

const remainingSlots = computed(() => Math.max(0, maxPhotos.value - stagedPhotos.value.length));
const canAddMore = computed(() => remainingSlots.value > 0 && !compressing.value);

const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

function triggerCamera() {
    if (typeof navigator !== 'undefined' && navigator.mediaDevices && typeof navigator.mediaDevices.getUserMedia === 'function') {
        cameraModalOpen.value = true;
        return;
    }
    cameraInputRef.value?.click();
}

function triggerFallbackCameraInput() {
    cameraInputRef.value?.click();
}

function triggerGallery() {
    galleryInputRef.value?.click();
}

async function processCandidateFiles(files: File[]) {
    if (files.length === 0) return;

    localErrors.value = [];
    const errors: string[] = [];

    if (files.length > remainingSlots.value) {
        errors.push(`Maksimal ${maxPhotos.value} foto per pindai. Hanya ${remainingSlots.value} foto pertama yang ditambahkan.`);
    }

    const candidates = files.slice(0, remainingSlots.value);
    const maxBytes = maxUploadMb.value * 1024 * 1024;

    compressing.value = true;
    try {
        for (const rawFile of candidates) {
            if (!ALLOWED_TYPES.includes(rawFile.type)) {
                errors.push(`"${rawFile.name}" bukan gambar JPG, PNG, atau WebP.`);
                continue;
            }
            if (rawFile.size > maxBytes) {
                errors.push(`"${rawFile.name}" melebihi batas ukuran ${maxUploadMb.value} MB.`);
                continue;
            }

            const result = await compressScanImage(rawFile, { maxDimension: 1600, quality: 0.82 });
            const previewUrl = URL.createObjectURL(result.file);

            stagedPhotos.value.push({
                id: `${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
                file: result.file,
                previewUrl,
                originalSize: result.originalSize,
                compressedSize: result.compressedSize,
                compressed: result.compressed,
            });
        }
    } finally {
        compressing.value = false;
    }

    if (errors.length > 0) {
        localErrors.value = errors;
    }
}

async function handleSelectedFiles(event: Event) {
    const input = event.target as HTMLInputElement;
    const files = input.files ? Array.from(input.files) : [];
    input.value = '';
    await processCandidateFiles(files);
}

async function handleCameraCaptured(file: File) {
    await processCandidateFiles([file]);
}

function movePhoto(index: number, delta: number) {
    const target = index + delta;
    if (target < 0 || target >= stagedPhotos.value.length) return;
    const items = [...stagedPhotos.value];
    const [moved] = items.splice(index, 1);
    items.splice(target, 0, moved);
    stagedPhotos.value = items;
}

function removePhoto(index: number) {
    const removed = stagedPhotos.value[index];
    if (removed) {
        URL.revokeObjectURL(removed.previewUrl);
    }
    stagedPhotos.value.splice(index, 1);
}

function submitScan() {
    if (stagedPhotos.value.length === 0 || compressing.value) return;
    form.photos = stagedPhotos.value.map((p) => p.file);
    form.post('/scans', {
        forceFormData: true,
    });
}

function draftBadgeVariant(status: OcrDraftSummary['status']): 'info' | 'warning' | 'danger' | 'neutral' {
    if (status === 'needs_review') return 'warning';
    if (status === 'failed') return 'danger';
    if (status === 'uploaded' || status === 'queued' || status === 'processing') return 'info';
    return 'neutral';
}

function confirmDiscardDraft() {
    if (!discardingDraft.value) return;
    const id = discardingDraft.value.id;
    discardingDraft.value = null;
    router.delete(`/scans/${id}`, { preserveScroll: true });
}

onBeforeUnmount(() => {
    for (const photo of stagedPhotos.value) {
        URL.revokeObjectURL(photo.previewUrl);
    }
});
</script>

<template>
    <Head title="Pindai Kuitansi · Buku Kas Sekolah" />

    <AppLayout
        title="Pindai Kuitansi"
        icon="scan"
        :breadcrumbs="[{ label: 'Pindai Kuitansi' }]"
    >
        <div class="p-4 md:p-5 max-w-4xl mx-auto w-full space-y-5">
            <!-- Page Header & Action Bar -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-base font-semibold text-[var(--text-primary)]">Pindai Kuitansi (OCR)</h1>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">
                        Foto atau unggah bukti kuitansi pengeluaran, lalu verifikasi sebelum masuk ke Buku Kas.
                    </p>
                </div>
                <Link href="/transactions/create?type=out">
                    <Button variant="secondary" size="sm">Input Manual Biasa</Button>
                </Link>
            </div>

            <!-- Stepper Alur Scan -->
            <Card variant="bordered" padding="md">
                <Stepper :steps="scanSteps" :current-step="0" />
            </Card>
            <!-- Status OCR -->
            <UiAlert v-if="!ocrEnabled" variant="info" title="Pembacaan Otomatis Sedang Nonaktif">
                Anda tetap dapat mengambil atau mengunggah 1 sampai {{ maxPhotos }} foto kuitansi sebagai bukti transaksi, lalu mengisi rincian secara manual pada layar berikutnya.
            </UiAlert>
            <UiAlert v-else variant="warning" title="Wajib Diperiksa Sebelum Disimpan">
                Hasil pembacaan selalu disimpan sebagai draf sementara dan belum mengubah saldo Buku Kas sampai Anda memeriksa serta mencentang konfirmasi.
            </UiAlert>

            <!-- Area Unggah Multi-Foto -->
            <Card variant="bordered" padding="lg">
                <div class="space-y-5">
                    <div class="flex flex-col items-center text-center py-6 px-4 rounded-[var(--radius-lg)] border-2 border-dashed border-[var(--border-strong)] bg-[var(--bg-subtle)]">
                        <StickerIcon name="scan" size="lg" class="mb-3" />
                        <h2 class="text-[15px] font-semibold text-[var(--text-primary)]">
                            Ambil atau Unggah Foto Kuitansi
                        </h2>
                        <p class="mt-1 text-[12.5px] text-[var(--text-secondary)] max-w-md">
                            Mendukung 1 sampai {{ maxPhotos }} foto berurutan untuk kuitansi panjang (JPG, PNG, WebP, maks. {{ maxUploadMb }} MB per foto). Ukuran foto otomatis diperkecil di perangkat agar hemat kuota.
                        </p>

                        <!-- Input File Tersembunyi (Kamera & Galeri) -->
                        <input
                            ref="cameraInputRef"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            capture="environment"
                            class="hidden"
                            @change="handleSelectedFiles"
                        />
                        <input
                            ref="galleryInputRef"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            multiple
                            class="hidden"
                            @change="handleSelectedFiles"
                        />

                        <div class="mt-5 flex flex-wrap items-center justify-center gap-2.5 w-full sm:w-auto">
                            <Button
                                type="button"
                                variant="primary"
                                class="min-h-[44px] w-full sm:w-auto px-5"
                                :disabled="!canAddMore"
                                :loading="compressing"
                                @click="triggerCamera"
                            >
                                <template #icon-left>
                                    <Camera class="w-4 h-4" aria-hidden="true" />
                                </template>
                                Ambil Foto (Kamera)
                            </Button>

                            <Button
                                type="button"
                                variant="secondary"
                                class="min-h-[44px] w-full sm:w-auto px-5"
                                :disabled="!canAddMore"
                                @click="triggerGallery"
                            >
                                <template #icon-left>
                                    <ImagePlus class="w-4 h-4" aria-hidden="true" />
                                </template>
                                Pilih dari Galeri
                            </Button>
                        </div>

                        <p class="mt-2.5 text-[11.5px] text-[var(--text-muted)] font-sans tabular-nums">
                            Terpilih: {{ stagedPhotos.length }} / {{ maxPhotos }} foto
                        </p>
                    </div>

                    <!-- Pesan Validasi -->
                    <UiAlert v-if="localErrors.length > 0" variant="danger">
                        <ul class="list-disc pl-4 space-y-0.5 text-[12.5px]">
                            <li v-for="(err, i) in localErrors" :key="i">{{ err }}</li>
                        </ul>
                    </UiAlert>
                    <UiAlert v-if="form.errors.photos" variant="danger">
                        {{ form.errors.photos }}
                    </UiAlert>

                    <!-- Daftar Pratinjau Foto Bertahap -->
                    <div v-if="stagedPhotos.length > 0" class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-[13px] font-semibold text-[var(--text-primary)]">
                                Urutan Foto Kuitansi (Atur urutan bila sambungan)
                            </h3>
                            <span class="text-[11.5px] text-[var(--text-muted)]">
                                Mode: {{ ocrEnabled ? `${driver} (${executionMode})` : 'manual' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            <div
                                v-for="(photo, index) in stagedPhotos"
                                :key="photo.id"
                                class="rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden flex flex-col"
                            >
                                <div class="relative aspect-[4/3] bg-[var(--bg-subtle)] overflow-hidden">
                                    <img
                                        :src="photo.previewUrl"
                                        :alt="`Foto ${index + 1}`"
                                        class="w-full h-full object-cover"
                                    />
                                    <Badge variant="brand" size="sm" class="!absolute top-2 left-2">
                                        Foto {{ index + 1 }}
                                    </Badge>
                                </div>

                                <div class="p-2.5 space-y-2 mt-auto">
                                    <div class="text-[11.5px] text-[var(--text-secondary)] font-sans tabular-nums">
                                        <span v-if="photo.compressed">
                                            {{ formatFileSize(photo.originalSize) }} menjadi <strong>{{ formatFileSize(photo.compressedSize) }}</strong>
                                        </span>
                                        <span v-else>
                                            {{ formatFileSize(photo.originalSize) }}
                                        </span>
                                    </div>

                                    <div class="flex items-center justify-between gap-1">
                                        <div class="flex items-center gap-1">
                                            <Button
                                                size="xs"
                                                variant="secondary"
                                                :disabled="index === 0"
                                                aria-label="Geser foto ke kiri"
                                                @click="movePhoto(index, -1)"
                                            >
                                                <ArrowLeft class="w-3.5 h-3.5" aria-hidden="true" />
                                            </Button>
                                            <Button
                                                size="xs"
                                                variant="secondary"
                                                :disabled="index >= stagedPhotos.length - 1"
                                                aria-label="Geser foto ke kanan"
                                                @click="movePhoto(index, 1)"
                                            >
                                                <ArrowRight class="w-3.5 h-3.5" aria-hidden="true" />
                                            </Button>
                                        </div>

                                        <Button
                                            size="xs"
                                            variant="ghost"
                                            class="text-[var(--danger-fg)]"
                                            aria-label="Hapus foto ini"
                                            @click="removePhoto(index)"
                                        >
                                            <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
                                        </Button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end pt-3 border-t border-[var(--border-subtle)]">
                            <Button
                                type="button"
                                variant="primary"
                                class="min-h-[44px] w-full sm:w-auto px-6"
                                :loading="form.processing"
                                :disabled="compressing"
                                @click="submitScan"
                            >
                                <template #icon-left>
                                    <ScanLine class="w-4 h-4" aria-hidden="true" />
                                </template>
                                {{ ocrEnabled ? 'Unggah & Pindai Kuitansi' : 'Unggah & Isi Manual' }}
                            </Button>
                        </div>
                    </div>
                </div>
            </Card>

            <!-- Daftar Draf Scan yang Belum Dikonfirmasi -->
            <Card v-if="recentDrafts.length > 0" variant="bordered" padding="none">
                <template #header>
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-[13.5px] font-semibold text-[var(--text-primary)]">
                            Draf Scan Belum Dikonfirmasi
                        </h3>
                        <Badge variant="neutral" size="sm">{{ recentDrafts.length }} draf</Badge>
                    </div>
                </template>

                <DataTable
                    :columns="draftColumns"
                    :rows="draftRows"
                    row-key="id"
                    :searchable="false"
                    class="!border-0 !rounded-none"
                >
                    <template #cell-id="{ row }">
                        <span class="font-sans tabular-nums text-[var(--text-muted)]">#{{ asDraft(row).id }}</span>
                    </template>

                    <template #cell-status="{ row }">
                        <Badge :variant="draftBadgeVariant(asDraft(row).status)" size="sm">
                            {{ asDraft(row).status_label }}
                        </Badge>
                    </template>

                    <template #cell-vendor="{ row }">
                        <div class="text-[12.5px]">
                            <span class="font-medium text-[var(--text-primary)]">{{ asDraft(row).vendor || 'Belum terbaca' }}</span>
                            <span v-if="asDraft(row).total" class="block font-sans tabular-nums text-[var(--text-secondary)]">
                                {{ formatRupiah(asDraft(row).total!) }}
                            </span>
                        </div>
                    </template>

                    <template #cell-attachments_count="{ row }">
                        <span class="font-sans tabular-nums text-[12.5px]">{{ asDraft(row).attachments_count }} foto</span>
                    </template>

                    <template #cell-created_at="{ row }">
                        <span class="font-sans tabular-nums text-[12px] text-[var(--text-secondary)]">
                            {{ asDraft(row).created_at ? formatDateId(asDraft(row).created_at!.slice(0, 10)) : '—' }}
                        </span>
                    </template>

                    <template #cell-actions="{ row }">
                        <div class="inline-flex items-center justify-end gap-1 whitespace-nowrap">
                            <Tooltip text="Lanjutkan pemeriksaan draf">
                                <Link :href="`/scans/${asDraft(row).id}`">
                                    <Button size="icon" variant="ghost" class="!h-7 !w-7" aria-label="Lanjutkan pemeriksaan draf">
                                        <ArrowRight class="w-3.5 h-3.5" aria-hidden="true" />
                                    </Button>
                                </Link>
                            </Tooltip>
                            <Tooltip text="Buang draf">
                                <Button
                                    size="icon"
                                    variant="ghost"
                                    class="!h-7 !w-7 text-[var(--danger-fg)] hover:bg-[var(--danger-bg)]"
                                    aria-label="Buang draf"
                                    @click="discardingDraft = asDraft(row)"
                                >
                                    <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
                                </Button>
                            </Tooltip>
                        </div>
                    </template>
                </DataTable>
            </Card>

            <CameraCaptureModal
                :open="cameraModalOpen"
                :captured-count="stagedPhotos.length"
                :max-photos="maxPhotos"
                @close="cameraModalOpen = false"
                @captured="handleCameraCaptured"
                @fallback="triggerFallbackCameraInput"
            />

            <AlertDialog
                :open="discardingDraft !== null"
                title="Buang Draf Scan OCR?"
                :description="discardingDraft ? `Draf scan #${discardingDraft.id} beserta seluruh foto terlampir akan dihapus permanen.` : ''"
                confirm-label="Ya, Buang Draf"
                @cancel="discardingDraft = null"
                @confirm="confirmDiscardDraft"
            />
        </div>
    </AppLayout>
</template>
