<script setup lang="ts">
import {
    AccountingNumber,
    AlertDialog,
    Badge,
    Button,
    Card,
    Checkbox,
    CurrencyInput,
    DatePicker,
    Input,
    Modal,
    UiAlert,
    UiSelect,
} from '@/components/ui/kit';
import type {
    AccountOption,
    CashNegativeWarning,
    CategoryOption,
    CategorySuggestion,
    DuplicateWarning,
    FundSourceOption,
    OcrLineItem,
    OcrScanPayload,
    ReceiptTypeOption,
    ReceiptTypeValue,
} from '@/types';
import { suggestCategoriesFromText } from '@/utils/categorySuggester';
import { formatDateId, formatRupiah } from '@/utils/format';
import { useForm } from '@inertiajs/vue3';
import { AlertTriangle, CheckCircle2, FileWarning, ListChecks, Sparkles, Trash2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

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

const emit = defineEmits<{
    (e: 'discard'): void;
}>();

const result = computed(() => props.scan.result_json);
const confidence = computed(() => props.scan.confidence_json);
const lowConfidenceSet = computed(() => new Set(result.value?.low_confidence_fields ?? []));

const isManualEngine = computed(() => props.scan.engine === 'manual');
const isFailed = computed(() => props.scan.status === 'failed');

const initialVendor = result.value?.vendor ?? '';
const initialDescription = initialVendor ? `Pembelian di ${initialVendor}` : '';
const initialSuggestedCategoryId = props.categorySuggestions[0]?.category_id ?? props.categories[0]?.id ?? '';

const form = useForm({
    verified_checkbox: false as boolean,
    receipt_type: (props.scan.receipt_type ?? result.value?.receipt_type ?? 'struk') as ReceiptTypeValue,
    trx_date: result.value?.date ?? props.defaultDate,
    account_id: (props.accounts[0]?.id ?? '') as number | '',
    category_id: initialSuggestedCategoryId as number | '',
    fund_source_id: (props.fundSources[0]?.id ?? '') as number | '',
    amount: result.value?.total ?? 0,
    description: initialDescription,
    counterparty: initialVendor,
    reference_no: '',
    confirm_negative_cash: false as boolean,
});

// FR-OCR-12: Rincian item, subtotal, diskon, dan pajak hasil OCR.
const ocrItems = computed<OcrLineItem[]>(() =>
    Array.isArray(result.value?.items) ? result.value!.items! : [],
);
const ocrSubtotal = computed<number | null>(() =>
    typeof result.value?.subtotal === 'number' ? result.value.subtotal : null,
);
const ocrDiscount = computed<number | null>(() =>
    typeof result.value?.discount === 'number' ? result.value.discount : null,
);
const ocrTax = computed<number | null>(() =>
    typeof result.value?.tax === 'number' ? result.value.tax : null,
);
const hasBreakdown = computed(
    () =>
        ocrItems.value.length > 0
        || ocrSubtotal.value !== null
        || ocrDiscount.value !== null
        || ocrTax.value !== null,
);
const calculatedTotal = computed<number | null>(() => {
    if (ocrSubtotal.value === null && ocrDiscount.value === null && ocrTax.value === null) {
        return null;
    }
    return (ocrSubtotal.value ?? 0) - (ocrDiscount.value ?? 0) + (ocrTax.value ?? 0);
});
const hasTotalMismatch = computed(
    () => calculatedTotal.value !== null && form.amount > 0 && calculatedTotal.value !== form.amount,
);

function buildDescriptionFromItems(): string {
    const vendor = form.counterparty.trim() || initialVendor;
    const itemSummaries = ocrItems.value.slice(0, 4).map((item) => {
        const qtySuffix = item.qty > 0 ? ` (${item.qty})` : '';
        return `${item.name}${qtySuffix}`;
    });
    const extraCount = Math.max(0, ocrItems.value.length - 4);
    const itemsPart = itemSummaries.join(', ') + (extraCount > 0 ? `, +${extraCount} item` : '');
    const text = vendor ? `Pembelian di ${vendor}: ${itemsPart}` : itemsPart;
    return text.slice(0, 500);
}

function applyDescriptionFromItems() {
    if (ocrItems.value.length === 0) return;
    form.description = buildDescriptionFromItems();
}

// FR-OCR-13: Saran kategori dinamis dari toko, item, uraian, dan teks mentah OCR.
const hasEditedSuggestionInputs = computed(
    () => form.counterparty !== initialVendor || form.description !== initialDescription,
);

const liveSuggestions = computed<CategorySuggestion[]>(() => {
    if (!hasEditedSuggestionInputs.value && props.categorySuggestions.length > 0) {
        return props.categorySuggestions;
    }

    const computedList = suggestCategoriesFromText(props.categories, {
        vendor: form.counterparty,
        items: ocrItems.value,
        rawText: props.scan.raw_text,
        description: form.description,
    });

    if (computedList.length > 0) {
        return computedList;
    }

    return hasEditedSuggestionInputs.value ? [] : props.categorySuggestions;
});

function applySuggestedCategory(categoryId: number) {
    form.category_id = categoryId;
}

const resetNotice = ref(false);
const checkingWarnings = ref(false);
const warningModalOpen = ref(false);
const duplicateWarnings = ref<DuplicateWarning[]>([]);
const cashNegativeWarning = ref<CashNegativeWarning | null>(null);
const warningCheckError = ref<string | null>(null);
const discardDialogOpen = ref(false);

const isHandwrittenSelected = computed(() => form.receipt_type === 'tulis_tangan');

const accountOptions = computed(() =>
    props.accounts.map((acc) => ({
        value: String(acc.id),
        label: `${acc.name} (${acc.type === 'cash' ? 'Kas Tunai' : 'Rekening'})`,
    })),
);

const categoryOptions = computed(() =>
    props.categories.map((cat) => ({
        value: String(cat.id),
        label: cat.name,
    })),
);

const fundSourceOptions = computed(() =>
    props.fundSources.map((src) => ({
        value: String(src.id),
        label: src.name,
    })),
);

const receiptTypeOptions = computed(() =>
    props.receiptTypes.map((opt) => ({
        value: opt.value,
        label: opt.label,
    })),
);

function confidencePercent(field: 'date' | 'total' | 'vendor'): number | null {
    if (isManualEngine.value || isFailed.value || !confidence.value) return null;
    const val = confidence.value[field];
    return typeof val === 'number' ? Math.round(val * 100) : null;
}

function isLowConfidence(field: 'date' | 'total' | 'vendor'): boolean {
    if (isManualEngine.value || isFailed.value) return false;
    return lowConfidenceSet.value.has(field);
}

// FR-OCR-08: Mengubah field apa pun wajib mereset centang konfirmasi.
watch(
    () => [
        form.receipt_type,
        form.trx_date,
        form.account_id,
        form.category_id,
        form.fund_source_id,
        form.amount,
        form.description,
        form.counterparty,
        form.reference_no,
    ],
    () => {
        if (form.verified_checkbox) {
            form.verified_checkbox = false;
            resetNotice.value = true;
        }
    },
);

watch(
    () => form.verified_checkbox,
    (checked) => {
        if (checked) {
            resetNotice.value = false;
        }
    },
);

const canSubmit = computed(() => form.verified_checkbox && !form.processing && !checkingWarnings.value);

function getCsrfToken(): string {
    const meta = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
    return meta?.content ?? '';
}

const serverErrors = computed(() => form.errors as Record<string, string | undefined>);

function executeSubmission() {
    warningModalOpen.value = false;
    form.post(`/scans/${props.scan.id}/confirm`, {
        preserveScroll: true,
    });
}

function proceedWithNegativeCash() {
    form.confirm_negative_cash = true;
    executeSubmission();
}

async function handleSubmit() {
    if (!canSubmit.value) return;

    warningCheckError.value = null;
    form.confirm_negative_cash = false;
    checkingWarnings.value = true;

    try {
        const res = await fetch(`/scans/${props.scan.id}/check-warnings`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({
                trx_date: form.trx_date,
                account_id: form.account_id,
                amount: form.amount,
                counterparty: form.counterparty,
            }),
        });

        if (res.ok) {
            const data = (await res.json()) as {
                duplicates: DuplicateWarning[];
                cash_negative: CashNegativeWarning;
            };
            duplicateWarnings.value = data.duplicates ?? [];
            cashNegativeWarning.value = data.cash_negative?.is_negative ? data.cash_negative : null;

            if (duplicateWarnings.value.length > 0 || cashNegativeWarning.value !== null) {
                warningModalOpen.value = true;
                return;
            }
        }
    } catch {
        warningCheckError.value = 'Pemeriksaan peringatan otomatis gagal sementara; validasi server tetap berjalan.';
    } finally {
        checkingWarnings.value = false;
    }

    executeSubmission();
}

function handleDiscardConfirmed() {
    discardDialogOpen.value = false;
    emit('discard');
}
</script>

<template>
    <div class="space-y-3">
        <!-- Banner Status Kontekstual -->
        <UiAlert v-if="isFailed" variant="danger" title="OCR gagal membaca kuitansi">
            {{ scan.error || 'Terjadi gangguan saat memproses gambar. Silakan isi rincian transaksi secara manual dengan mencocokkan foto terlampir.' }}
        </UiAlert>

        <UiAlert v-else-if="isManualEngine" variant="info" title="Mode manual aktif">
            Fitur pembacaan otomatis sedang dinonaktifkan di pengaturan. Foto tetap tersimpan sebagai bukti, silakan isi rincian transaksi secara manual.
        </UiAlert>

        <UiAlert v-else variant="warning" title="Draf perlu diperiksa bendahara">
            Draf ini belum memengaruhi saldo Buku Kas sampai Anda mencocokkan seluruh angka dengan foto bukti, mencentang konfirmasi, lalu menyimpan.
        </UiAlert>

        <UiAlert v-if="!isManualEngine && !isFailed && (isHandwrittenSelected || result?.suggest_manual)" variant="warning">
            <div class="flex items-start gap-2">
                <FileWarning class="w-4 h-4 shrink-0 mt-0.5" aria-hidden="true" />
                <span>
                    <strong v-if="isHandwrittenSelected">Kuitansi tulis tangan terdeteksi.</strong>
                    <strong v-else>Keyakinan pembacaan terbatas.</strong>
                    Disarankan memeriksa dan mengetik ulang nominal, tanggal, serta nama toko secara langsung dari foto fisik.
                </span>
            </div>
        </UiAlert>

        <UiAlert v-if="!isManualEngine && !isFailed && result?.keyword_warning" variant="warning">
            Dokumen tidak memuat kata kunci kuitansi umum seperti "total", "tunai", atau "jumlah". Pastikan foto yang diunggah benar-benar bukti pembayaran.
        </UiAlert>

        <UiAlert v-if="initialHashDuplicates.length > 0" variant="warning" title="Peringatan kemungkinan duplikat foto">
            <p class="mb-1">Berkas foto ini identik dengan bukti pada transaksi yang sudah tercatat:</p>
            <ul class="list-disc pl-4 space-y-0.5 text-[12px]">
                <li v-for="dup in initialHashDuplicates" :key="dup.transaction_id">
                    #{{ dup.transaction_id }} · {{ formatDateId(dup.trx_date) }} ·
                    <span class="font-sans tabular-nums font-medium">{{ formatRupiah(dup.amount) }}</span>
                    <span v-if="dup.counterparty"> · {{ dup.counterparty }}</span>
                </li>
            </ul>
        </UiAlert>

        <UiAlert v-if="warningCheckError" variant="info">
            {{ warningCheckError }}
        </UiAlert>

        <!-- Form Verifikasi -->
        <Card variant="bordered" padding="md">
            <template #header>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <Sparkles v-if="!isManualEngine && !isFailed" class="w-4 h-4 text-[var(--brand-accent)]" aria-hidden="true" />
                        <h2 class="text-[14px] font-semibold text-[var(--text-primary)]">
                            Verifikasi Draf Pengeluaran
                        </h2>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <Badge v-if="isHandwrittenSelected" variant="warning" size="sm">
                            Tulis Tangan
                        </Badge>
                    </div>
                </div>
            </template>

            <form id="ocr-confirm-form" class="space-y-4" @submit.prevent="handleSubmit">
                <p v-if="result?.notes && !isManualEngine" class="text-[12px] text-[var(--text-secondary)] bg-[var(--bg-subtle)] border border-[var(--border-default)] rounded-[var(--radius-sm)] px-3 py-2">
                    Catatan pembacaan: {{ result.notes }}
                </p>

                <UiAlert v-if="serverErrors.scan" variant="danger">
                    {{ serverErrors.scan }}
                </UiAlert>
                <UiAlert v-if="serverErrors.attachments" variant="danger">
                    {{ serverErrors.attachments }}
                </UiAlert>

                <!-- Jenis Kuitansi -->
                <UiSelect
                    id="ocr-receipt-type"
                    :model-value="form.receipt_type"
                    :options="receiptTypeOptions"
                    label="Jenis Kuitansi"
                    hint="Mengubah jenis ke Tulis Tangan otomatis menyinkronkan penanda kuitansi tulis tangan."
                    :error="form.errors.receipt_type"
                    @update:model-value="(val) => (form.receipt_type = val as ReceiptTypeValue)"
                />

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <!-- Tanggal -->
                    <div
                        class="rounded-[var(--radius-sm)] transition"
                        :class="isLowConfidence('date') ? 'p-2 -m-2 bg-[var(--warn-bg)] border border-[var(--warn-border)]' : ''"
                    >
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label for="ocr-date" class="text-[12px] font-medium text-[var(--text-secondary)]">
                                Tanggal Kuitansi <span class="text-[var(--danger-fg)]">*</span>
                            </label>
                            <Badge
                                v-if="confidencePercent('date') !== null && isLowConfidence('date')"
                                variant="warning"
                                size="sm"
                            >
                                Perlu cek {{ confidencePercent('date') }}%
                            </Badge>
                            <span
                                v-else-if="confidencePercent('date') !== null"
                                class="text-[11px] font-medium font-sans tabular-nums text-[var(--in-fg)]"
                            >
                                Yakin {{ confidencePercent('date') }}%
                            </span>
                        </div>
                        <DatePicker
                            id="ocr-date"
                            :model-value="form.trx_date || null"
                            required
                            :clearable="false"
                            :error="form.errors.trx_date"
                            @update:model-value="(val) => (form.trx_date = val ?? '')"
                        />
                    </div>

                    <!-- Nominal Total -->
                    <div
                        class="rounded-[var(--radius-sm)] transition"
                        :class="isLowConfidence('total') ? 'p-2 -m-2 bg-[var(--warn-bg)] border border-[var(--warn-border)]' : ''"
                    >
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label for="ocr-amount" class="text-[12px] font-medium text-[var(--text-secondary)]">
                                Total Pengeluaran (Rp) <span class="text-[var(--danger-fg)]">*</span>
                            </label>
                            <Badge
                                v-if="confidencePercent('total') !== null && isLowConfidence('total')"
                                variant="warning"
                                size="sm"
                            >
                                Perlu cek {{ confidencePercent('total') }}%
                            </Badge>
                            <span
                                v-else-if="confidencePercent('total') !== null"
                                class="text-[11px] font-medium font-sans tabular-nums text-[var(--in-fg)]"
                            >
                                Yakin {{ confidencePercent('total') }}%
                            </span>
                        </div>
                        <CurrencyInput
                            id="ocr-amount"
                            v-model="form.amount"
                            :show-stepper="false"
                            placeholder="Rp 0"
                            :error="form.errors.amount"
                        />
                    </div>
                </div>

                <!-- Toko / Penerima -->
                <div
                    class="rounded-[var(--radius-sm)] transition"
                    :class="isLowConfidence('vendor') ? 'p-2 -m-2 bg-[var(--warn-bg)] border border-[var(--warn-border)]' : ''"
                >
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <label for="ocr-vendor" class="text-[12px] font-medium text-[var(--text-secondary)]">
                            Toko / Penerima
                        </label>
                        <Badge
                            v-if="confidencePercent('vendor') !== null && isLowConfidence('vendor')"
                            variant="warning"
                            size="sm"
                        >
                            Perlu cek {{ confidencePercent('vendor') }}%
                        </Badge>
                        <span
                            v-else-if="confidencePercent('vendor') !== null"
                            class="text-[11px] font-medium font-sans tabular-nums text-[var(--in-fg)]"
                        >
                            Yakin {{ confidencePercent('vendor') }}%
                        </span>
                    </div>
                    <Input
                        id="ocr-vendor"
                        v-model="form.counterparty"
                        placeholder="Nama toko atau penerima pembayaran"
                        :maxlength="150"
                        :error="form.errors.counterparty"
                    />
                </div>

                <!-- Akun, Kategori, Sumber Dana -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <UiSelect
                        id="ocr-account"
                        :model-value="String(form.account_id)"
                        :options="accountOptions"
                        label="Akun Pembayaran"
                        required
                        :error="form.errors.account_id"
                        @update:model-value="(val) => (form.account_id = val === '' ? '' : Number(val))"
                    />
                    <UiSelect
                        id="ocr-category"
                        :model-value="String(form.category_id)"
                        :options="categoryOptions"
                        label="Kategori Pengeluaran"
                        required
                        :error="form.errors.category_id"
                        @update:model-value="(val) => (form.category_id = val === '' ? '' : Number(val))"
                    />
                    <UiSelect
                        id="ocr-fund"
                        :model-value="String(form.fund_source_id)"
                        :options="fundSourceOptions"
                        label="Sumber Dana"
                        required
                        :error="form.errors.fund_source_id"
                        @update:model-value="(val) => (form.fund_source_id = val === '' ? '' : Number(val))"
                    />
                </div>

                <!-- Saran Kategori Otomatis (FR-OCR-13) -->
                <div
                    v-if="liveSuggestions.length > 0"
                    data-testid="category-suggestions"
                    class="rounded-[var(--radius-sm)] border border-[var(--info-border)] bg-[var(--info-bg)]/50 px-3 py-2.5 space-y-2"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5 text-[12px]">
                            <Sparkles class="w-3.5 h-3.5 text-[var(--brand-accent)] shrink-0" aria-hidden="true" />
                            <span class="font-medium text-[var(--text-primary)]">Saran kategori:</span>
                            <span class="font-semibold text-[var(--text-primary)]">{{ liveSuggestions[0].category_name }}</span>
                            <Badge
                                v-for="kw in liveSuggestions[0].matched_keywords.slice(0, 4)"
                                :key="kw"
                                variant="neutral"
                                size="sm"
                            >
                                {{ kw }}
                            </Badge>
                        </div>

                        <Badge
                            v-if="Number(form.category_id) === liveSuggestions[0].category_id"
                            variant="success"
                            size="sm"
                        >
                            Sudah dipilih
                        </Badge>
                        <Button
                            v-else
                            type="button"
                            size="xs"
                            variant="secondary"
                            @click="applySuggestedCategory(liveSuggestions[0].category_id)"
                        >
                            Pilih
                        </Button>
                    </div>

                    <div v-if="liveSuggestions.length > 1" class="flex flex-wrap items-center gap-1.5 text-[11.5px] text-[var(--text-secondary)]">
                        <span>Alternatif:</span>
                        <Button
                            v-for="alt in liveSuggestions.slice(1)"
                            :key="alt.category_id"
                            type="button"
                            size="xs"
                            :variant="Number(form.category_id) === alt.category_id ? 'primary' : 'outline'"
                            @click="applySuggestedCategory(alt.category_id)"
                        >
                            {{ alt.category_name }}
                        </Button>
                    </div>
                </div>

                <!-- Rincian Item, Diskon & Pajak (FR-OCR-12) -->
                <div
                    v-if="hasBreakdown"
                    data-testid="ocr-breakdown"
                    class="rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-subtle)]/50 overflow-hidden"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 border-b border-[var(--border-subtle)] bg-[var(--bg-sidebar)]">
                        <div class="flex items-center gap-1.5 text-[12px] font-semibold text-[var(--text-primary)]">
                            <ListChecks class="w-3.5 h-3.5 text-[var(--brand-accent)]" aria-hidden="true" />
                            <span>Rincian Item, Diskon &amp; Pajak</span>
                            <Badge v-if="hasTotalMismatch" variant="warning" size="sm">
                                Selisih dengan total form
                            </Badge>
                        </div>
                        <Button
                            v-if="ocrItems.length > 0"
                            type="button"
                            size="xs"
                            variant="secondary"
                            @click="applyDescriptionFromItems"
                        >
                            Isi Keterangan dari Item
                        </Button>
                    </div>

                    <div v-if="ocrItems.length > 0" class="overflow-x-auto">
                        <table class="w-full text-[12px]">
                            <thead class="text-[11px] text-[var(--text-muted)] border-b border-[var(--border-subtle)] bg-[var(--bg-canvas)]/60">
                                <tr>
                                    <th class="text-left font-medium px-3 py-1.5">Nama Item</th>
                                    <th class="text-right font-medium px-2 py-1.5 w-[64px]">Qty</th>
                                    <th class="text-right font-medium px-2 py-1.5 w-[112px]">Harga Satuan</th>
                                    <th class="text-right font-medium px-3 py-1.5 w-[116px]">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--border-subtle)]">
                                <tr v-for="(item, idx) in ocrItems" :key="`${item.name}-${idx}`">
                                    <td class="px-3 py-1.5 text-[var(--text-primary)]">{{ item.name }}</td>
                                    <td class="px-2 py-1.5 text-right font-sans tabular-nums text-[var(--text-secondary)]">{{ item.qty }}</td>
                                    <td class="px-2 py-1.5 text-right whitespace-nowrap">
                                        <AccountingNumber v-if="item.unit_price !== null" :value="item.unit_price" class="w-full" />
                                        <span v-else class="text-[var(--text-muted)]">-</span>
                                    </td>
                                    <td class="px-3 py-1.5 text-right whitespace-nowrap">
                                        <AccountingNumber v-if="item.subtotal !== null" :value="item.subtotal" bold class="w-full" />
                                        <span v-else class="text-[var(--text-muted)]">-</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="px-3 py-2 border-t border-[var(--border-subtle)] bg-[var(--bg-canvas)]/70 space-y-1 text-[12px]">
                        <div v-if="ocrSubtotal !== null" class="flex items-center justify-between gap-2 text-[var(--text-secondary)]">
                            <span>Subtotal</span>
                            <AccountingNumber :value="ocrSubtotal" />
                        </div>
                        <div v-if="ocrDiscount !== null && ocrDiscount > 0" class="flex items-center justify-between gap-2 text-[var(--in-fg)]">
                            <span>Diskon</span>
                            <AccountingNumber :value="-ocrDiscount" negative-format="minus" color-mode="income" />
                        </div>
                        <div v-if="ocrTax !== null && ocrTax > 0" class="flex items-center justify-between gap-2 text-[var(--text-secondary)]">
                            <span>Pajak / PPN</span>
                            <span class="font-sans tabular-nums">+{{ formatRupiah(ocrTax) }}</span>
                        </div>
                        <div
                            v-if="calculatedTotal !== null"
                            class="flex items-center justify-between gap-2 pt-1 border-t border-[var(--border-subtle)] font-semibold text-[var(--text-primary)]"
                        >
                            <span>Total Hitungan</span>
                            <AccountingNumber :value="calculatedTotal" bold />
                        </div>
                    </div>
                </div>

                <!-- Keterangan & Nomor Referensi -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <div class="sm:col-span-2">
                        <Input
                            id="ocr-description"
                            v-model="form.description"
                            label="Keterangan / Uraian"
                            required
                            :maxlength="500"
                            show-count
                            placeholder="Mis. Pembelian kertas HVS dan tinta printer"
                            :error="form.errors.description"
                        />
                    </div>
                    <Input
                        id="ocr-ref"
                        v-model="form.reference_no"
                        label="No. Bukti (opsional)"
                        :maxlength="100"
                        placeholder="Otomatis jika kosong"
                        hint="Boleh dikosongkan"
                        :error="form.errors.reference_no"
                    />
                </div>

                <!-- Kotak Konfirmasi Wajib -->
                <div class="rounded-[var(--radius-md)] border border-[var(--border-strong)] bg-[var(--bg-sidebar)] p-3.5 space-y-2">
                    <Checkbox
                        id="ocr-verified-checkbox"
                        v-model="form.verified_checkbox"
                        label="Saya sudah mencocokkan draf dengan bukti fisik / foto kuitansi"
                        description="Mengubah kolom mana pun di atas akan mereset centang ini agar setiap perubahan selalu diperiksa ulang."
                    />
                    <p v-if="resetNotice" role="status" class="flex items-center gap-1.5 text-[12px] text-[var(--warn-fg)] font-medium">
                        <AlertTriangle class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                        <span>Ada perubahan data, centang konfirmasi telah direset. Silakan periksa dan centang ulang.</span>
                    </p>
                    <p v-if="form.errors.verified_checkbox" role="alert" class="text-[12px] text-[var(--danger-fg)]">
                        {{ form.errors.verified_checkbox }}
                    </p>
                </div>

                <!-- Error kebijakan kas negatif dari server -->
                <UiAlert v-if="form.errors.confirm_negative_cash" variant="warning">
                    {{ form.errors.confirm_negative_cash }}
                </UiAlert>

                <!-- Tombol Aksi -->
                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-[var(--border-subtle)]">
                    <Button
                        type="button"
                        variant="ghost"
                        class="text-[var(--danger-fg)] hover:bg-[var(--danger-bg)]"
                        @click="discardDialogOpen = true"
                    >
                        <template #icon-left>
                            <Trash2 class="w-4 h-4" aria-hidden="true" />
                        </template>
                        Buang Draf
                    </Button>

                    <Button
                        type="submit"
                        variant="primary"
                        :disabled="!canSubmit"
                        :loading="form.processing || checkingWarnings"
                    >
                        <template #icon-left>
                            <CheckCircle2 class="w-4 h-4" aria-hidden="true" />
                        </template>
                        Simpan ke Buku Kas
                    </Button>
                </div>
            </form>
        </Card>

        <!-- Modal Peringatan Duplikat & Kas Negatif -->
        <Modal
            :open="warningModalOpen"
            title="Periksa Peringatan Sebelum Menyimpan"
            size="md"
            @close="warningModalOpen = false"
        >
            <div class="space-y-3">
                <UiAlert v-if="cashNegativeWarning" :variant="cashNegativeWarning.policy === 'block' ? 'danger' : 'warning'" title="Peringatan Saldo Kas Tunai Negatif">
                    {{ cashNegativeWarning.message }}
                </UiAlert>

                <UiAlert v-if="duplicateWarnings.length > 0" variant="warning" title="Kemungkinan Transaksi Ganda">
                    <ul class="list-disc pl-4 space-y-1 text-[12.5px]">
                        <li v-for="dup in duplicateWarnings" :key="`${dup.match_type}-${dup.transaction_id}`">
                            {{ dup.reason }} ({{ formatDateId(dup.trx_date) }} ·
                            <span class="font-sans tabular-nums font-medium">{{ formatRupiah(dup.amount) }}</span>)
                        </li>
                    </ul>
                </UiAlert>
            </div>

            <template #footer>
                <Button variant="secondary" @click="warningModalOpen = false">Kembali Periksa</Button>
                <Button
                    v-if="cashNegativeWarning?.policy !== 'block'"
                    variant="primary"
                    :loading="form.processing"
                    @click="cashNegativeWarning ? proceedWithNegativeCash() : executeSubmission()"
                >
                    Tetap Simpan
                </Button>
            </template>
        </Modal>

        <!-- Dialog Konfirmasi Buang Draf -->
        <AlertDialog
            :open="discardDialogOpen"
            title="Buang Draf Scan OCR?"
            description="Draf pemindaian ini beserta seluruh foto yang belum tertaut ke transaksi akan dihapus permanen."
            confirm-label="Ya, Buang Draf"
            @cancel="discardDialogOpen = false"
            @confirm="handleDiscardConfirmed"
        />
    </div>
</template>
