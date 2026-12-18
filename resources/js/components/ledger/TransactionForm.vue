<script setup lang="ts">
import AppIcon from '@/components/AppIcon.vue';
import {
    Badge,
    Button,
    Card,
    CurrencyInput,
    DatePicker,
    Input,
    Modal,
    UiAlert,
    UiSelect,
} from '@/components/ui/kit';
import type { AccountOption, AttachmentItem, CategoryOption, FundSourceOption, SharedData, TransactionType } from '@/types';
import { formatDateId, formatRupiah } from '@/utils/format';
import { formatFileSize, isReceiptRequired, isSppRelated } from '@/utils/transactionRules';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { AlertTriangle, Lock } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface EditableTransaction {
    id: number;
    type: TransactionType;
    status: 'posted' | 'void';
    trx_date: string;
    account_id: number;
    category_id: number;
    fund_source_id: number;
    amount: number;
    description: string;
    counterparty: string | null;
    reference_no: string | null;
    attachments: AttachmentItem[];
}

interface DuplicateWarning {
    reason: string;
    match_type: string;
    transaction_id: number;
    trx_date: string;
    amount: number;
    counterparty: string | null;
    description: string;
}

interface CashNegativeWarning {
    is_negative: boolean;
    policy: 'warn' | 'block';
    projected_balance: number;
    min_balance: number;
    message: string | null;
}

const props = withDefaults(
    defineProps<{
        mode: 'create' | 'edit';
        defaultType?: TransactionType;
        defaultDate?: string;
        transaction?: EditableTransaction | null;
        isPeriodClosed?: boolean;
        accounts: AccountOption[];
        categories: CategoryOption[];
        fundSources: FundSourceOption[];
    }>(),
    {
        defaultType: 'out',
        defaultDate: () => new Date().toISOString().slice(0, 10),
        transaction: null,
        isPeriodClosed: false,
    },
);

const page = usePage<SharedData>();
const receiptThreshold = computed(() => page.props.appSettings?.receipt_required_threshold ?? 100000);
const maxUploadMb = computed(() => page.props.appSettings?.max_upload_size_mb ?? 10);

const form = useForm({
    type: (props.transaction?.type ?? props.defaultType) as TransactionType,
    trx_date: props.transaction?.trx_date ?? props.defaultDate,
    account_id: (props.transaction?.account_id ?? props.accounts[0]?.id ?? '') as number | '',
    category_id: (props.transaction?.category_id ?? '') as number | '',
    fund_source_id: (props.transaction?.fund_source_id ?? props.fundSources[0]?.id ?? '') as number | '',
    amount: props.transaction?.amount ?? 0,
    description: props.transaction?.description ?? '',
    counterparty: props.transaction?.counterparty ?? '',
    reference_no: props.transaction?.reference_no ?? '',
    confirm_negative_cash: false as boolean,
    attachments: [] as File[],
    remove_attachment_ids: [] as number[],
});

const existingAttachments = ref<AttachmentItem[]>(props.transaction?.attachments ? [...props.transaction.attachments] : []);
const newFiles = ref<File[]>([]);
const checkingWarnings = ref(false);
const duplicateWarnings = ref<DuplicateWarning[]>([]);
const cashNegativeWarning = ref<CashNegativeWarning | null>(null);
const showWarningModal = ref(false);
const warningsCheckError = ref<string | null>(null);

const accountOptions = computed(() =>
    props.accounts.map((acc) => ({
        value: String(acc.id),
        label: `${acc.name}${!acc.is_active ? ' (Nonaktif)' : ''}`,
    })),
);

const filteredCategories = computed(() =>
    props.categories.filter((cat) => cat.type === form.type),
);

const categoryOptions = computed(() =>
    filteredCategories.value.map((cat) => ({
        value: String(cat.id),
        label: `${cat.name}${!cat.is_active ? ' (Nonaktif)' : ''}`,
    })),
);

const fundSourceOptions = computed(() =>
    props.fundSources.map((src) => ({
        value: String(src.id),
        label: `${src.name}${!src.is_active ? ' (Nonaktif)' : ''}`,
    })),
);

const selectedCategory = computed(() =>
    props.categories.find((cat) => cat.id === Number(form.category_id)),
);

const selectedFundSource = computed(() =>
    props.fundSources.find((src) => src.id === Number(form.fund_source_id)),
);

const numericAmount = computed(() => Number(form.amount) || 0);

const receiptRequired = computed(() =>
    isReceiptRequired(form.type, numericAmount.value, receiptThreshold.value),
);

const activeAttachmentCount = computed(() =>
    existingAttachments.value.filter((a) => !form.remove_attachment_ids.includes(a.id)).length + newFiles.value.length,
);

const showSppHint = computed(() =>
    isSppRelated(selectedCategory.value?.name, selectedFundSource.value?.name),
);

watch(
    () => form.type,
    (newType) => {
        const current = props.categories.find((c) => c.id === Number(form.category_id));
        if (current && current.type !== newType) {
            form.category_id = '';
        }
        form.confirm_negative_cash = false;
    },
);

watch(
    () => [form.account_id, form.amount, form.trx_date],
    () => {
        form.confirm_negative_cash = false;
    },
);

function handleFileSelection(event: Event) {
    const input = event.target as HTMLInputElement;
    if (!input.files) return;
    const picked = Array.from(input.files);
    newFiles.value = [...newFiles.value, ...picked];
    form.attachments = [...newFiles.value];
    input.value = '';
}

function removeNewFile(index: number) {
    newFiles.value.splice(index, 1);
    form.attachments = [...newFiles.value];
}

function toggleRemoveExisting(id: number) {
    if (form.remove_attachment_ids.includes(id)) {
        form.remove_attachment_ids = form.remove_attachment_ids.filter((item) => item !== id);
    } else {
        form.remove_attachment_ids = [...form.remove_attachment_ids, id];
    }
}

function getXsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
    return match ? decodeURIComponent(match[1]) : '';
}

async function runWarningCheck(): Promise<boolean> {
    checkingWarnings.value = true;
    warningsCheckError.value = null;
    duplicateWarnings.value = [];
    cashNegativeWarning.value = null;

    try {
        const fd = new FormData();
        fd.append('type', form.type);
        fd.append('trx_date', form.trx_date);
        fd.append('account_id', String(form.account_id));
        fd.append('amount', String(numericAmount.value));
        fd.append('counterparty', form.counterparty ?? '');
        if (props.mode === 'edit' && props.transaction) {
            fd.append('exclude_transaction_id', String(props.transaction.id));
        }
        newFiles.value.forEach((file) => {
            fd.append('attachments[]', file);
        });

        const response = await fetch(route('transactions.check-warnings'), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-XSRF-TOKEN': getXsrfToken(),
            },
            body: fd,
        });

        if (!response.ok) {
            return true;
        }

        const data = (await response.json()) as {
            duplicates: DuplicateWarning[];
            cash_negative: CashNegativeWarning;
        };

        duplicateWarnings.value = data.duplicates ?? [];
        cashNegativeWarning.value = data.cash_negative?.is_negative ? data.cash_negative : null;

        if (duplicateWarnings.value.length > 0 || cashNegativeWarning.value !== null) {
            showWarningModal.value = true;
            return false;
        }

        return true;
    } catch {
        warningsCheckError.value = 'Pemeriksaan peringatan otomatis sementara dilewati; validasi server tetap berjalan.';
        return true;
    } finally {
        checkingWarnings.value = false;
    }
}

function submitActual() {
    showWarningModal.value = false;
    if (cashNegativeWarning.value && cashNegativeWarning.value.policy === 'warn') {
        form.confirm_negative_cash = true;
    }

    form.attachments = [...newFiles.value];

    if (props.mode === 'edit' && props.transaction) {
        // PHP tidak mem-parse multipart/form-data pada PUT mentah — gunakan _method=put.
        form.transform((data) => ({
            ...data,
            _method: 'put',
        })).post(route('transactions.update', { transaction: props.transaction.id }), {
            forceFormData: true,
        });
    } else {
        form.post(route('transactions.store'), {
            forceFormData: true,
        });
    }
}

async function onSubmit() {
    if (props.isPeriodClosed) return;
    if (props.transaction?.status === 'void') return;

    const okToProceed = await runWarningCheck();
    if (okToProceed) {
        submitActual();
    }
}

const formErrorList = computed(() => {
    const raw = form.errors as Record<string, string | undefined>;
    return Object.entries(raw).filter((entry): entry is [string, string] => Boolean(entry[1]));
});
</script>

<template>
    <div class="max-w-3xl mx-auto p-4 md:p-6 space-y-5">
        <UiAlert
            v-if="isPeriodClosed"
            variant="warning"
            title="Periode transaksi ini sudah ditutup (BR-04)"
        >
            <div class="flex items-start gap-2">
                <Lock class="w-4 h-4 shrink-0 mt-0.5" aria-hidden="true" />
                <span>Buka kembali periode terlebih dahulu bila ingin mengubah atau menambah transaksi.</span>
            </div>
        </UiAlert>

        <UiAlert v-if="warningsCheckError" variant="info">
            {{ warningsCheckError }}
        </UiAlert>

        <UiAlert
            v-if="formErrorList.length > 0"
            variant="danger"
            title="Mohon periksa kembali isian berikut:"
        >
            <ul class="list-disc list-inside space-y-0.5 mt-1">
                <li v-for="[field, message] in formErrorList" :key="field">{{ message }}</li>
            </ul>
        </UiAlert>

        <form @submit.prevent="onSubmit">
            <Card>
                <template #header>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="inline-flex rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-0.5">
                            <button
                                type="button"
                                class="px-3.5 py-1.5 rounded-[var(--radius-sm)] text-[13px] font-semibold transition inline-flex items-center gap-1.5"
                                :class="form.type === 'in'
                                    ? 'bg-[var(--in-bg)] text-[var(--in-fg)] border border-[var(--in-border)]'
                                    : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                                @click="form.type = 'in'"
                            >
                                <AppIcon name="cash-in" :size="16" />
                                Kas Masuk
                            </button>
                            <button
                                type="button"
                                class="px-3.5 py-1.5 rounded-[var(--radius-sm)] text-[13px] font-semibold transition inline-flex items-center gap-1.5"
                                :class="form.type === 'out'
                                    ? 'bg-[var(--out-bg)] text-[var(--out-fg)] border border-[var(--out-border)]'
                                    : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                                @click="form.type = 'out'"
                            >
                                <AppIcon name="cash-out" :size="16" />
                                Kas Keluar
                            </button>
                        </div>

                        <Badge v-if="receiptRequired" variant="warning" size="md">
                            <AlertTriangle class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                            <span>Bukti Wajib (≥ {{ formatRupiah(receiptThreshold) }})</span>
                        </Badge>
                    </div>
                </template>

                <template #body>
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <DatePicker
                                id="trx-date"
                                :model-value="form.trx_date || null"
                                label="Tanggal Transaksi"
                                required
                                :clearable="false"
                                :disabled="isPeriodClosed"
                                :error="form.errors.trx_date"
                                @update:model-value="(val) => (form.trx_date = val ?? '')"
                            />
                            <CurrencyInput
                                id="trx-amount"
                                :model-value="numericAmount"
                                :min="0"
                                :step="10000"
                                :show-stepper="false"
                                label="Nominal (Rp bulat)"
                                required
                                :disabled="isPeriodClosed"
                                :error="form.errors.amount"
                                :hint="numericAmount > 0 ? `Terbaca: ${formatRupiah(numericAmount)}` : 'Masukkan nominal bulat tanpa desimal.'"
                                @update:model-value="(val) => (form.amount = val)"
                            />
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <UiSelect
                                id="trx-account"
                                :model-value="String(form.account_id)"
                                :options="accountOptions"
                                label="Akun Kas / Rekening"
                                placeholder="Pilih akun..."
                                required
                                :disabled="isPeriodClosed"
                                :error="form.errors.account_id"
                                @update:model-value="(val) => (form.account_id = val === '' ? '' : Number(val))"
                            />

                            <UiSelect
                                id="trx-category"
                                :model-value="String(form.category_id)"
                                :options="categoryOptions"
                                label="Kategori"
                                placeholder="Pilih kategori..."
                                required
                                :disabled="isPeriodClosed"
                                :error="form.errors.category_id"
                                @update:model-value="(val) => (form.category_id = val === '' ? '' : Number(val))"
                            />

                            <UiSelect
                                id="trx-fund"
                                :model-value="String(form.fund_source_id)"
                                :options="fundSourceOptions"
                                label="Sumber Dana (BR-10)"
                                placeholder="Pilih sumber dana..."
                                required
                                :disabled="isPeriodClosed"
                                :error="form.errors.fund_source_id"
                                @update:model-value="(val) => (form.fund_source_id = val === '' ? '' : Number(val))"
                            />
                        </div>

                        <UiAlert v-if="showSppHint" variant="info">
                            Catatan BR-14: Penerimaan SPP dicatat agregat per hari sebagai kas masuk biasa (bukan per siswa).
                        </UiAlert>

                        <Input
                            id="trx-description"
                            v-model="form.description"
                            label="Keterangan / Uraian"
                            required
                            :maxlength="500"
                            show-count
                            placeholder="Contoh: Pembelian kertas HVS & spidol papan tulis"
                            :disabled="isPeriodClosed"
                            :error="form.errors.description"
                        />

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <Input
                                id="trx-counterparty"
                                v-model="form.counterparty"
                                :label="form.type === 'out' ? 'Penerima / Nama Toko' : 'Penyetor / Pihak Terkait (Opsional)'"
                                :maxlength="150"
                                placeholder="Contoh: Toko ATK Harapan"
                                :disabled="isPeriodClosed"
                                :error="form.errors.counterparty"
                            />
                            <Input
                                id="trx-ref"
                                v-model="form.reference_no"
                                label="Nomor Bukti / Referensi (Opsional)"
                                :maxlength="100"
                                tabular-nums
                                placeholder="Contoh: BKK-2612-001"
                                :disabled="isPeriodClosed"
                                :error="form.errors.reference_no"
                            />
                        </div>

                        <!-- Lampiran Bukti -->
                        <div class="pt-3 border-t border-[var(--border-subtle)] space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label for="trx-files" class="text-[12.5px] font-semibold text-[var(--text-primary)]">
                                    Lampiran Bukti (JPG, PNG, WebP, PDF · maks {{ maxUploadMb }} MB/berkas)
                                </label>
                                <span class="text-[11.5px] text-[var(--text-muted)] font-sans tabular-nums">
                                    {{ activeAttachmentCount }} berkas terlampir
                                </span>
                            </div>

                            <input
                                id="trx-files"
                                type="file"
                                multiple
                                accept="image/jpeg,image/png,image/webp,application/pdf"
                                class="block w-full text-[12.5px] text-[var(--text-secondary)] file:mr-3 file:rounded-[var(--radius-sm)] file:border file:border-[var(--border-default)] file:bg-[var(--bg-subtle)] file:px-3 file:py-1.5 file:text-[12px] file:font-medium file:text-[var(--text-primary)] hover:file:bg-[var(--bg-hover)]"
                                :disabled="isPeriodClosed"
                                @change="handleFileSelection"
                            />
                            <p v-if="form.errors.attachments" role="alert" class="text-[12px] text-[var(--danger-fg)]">{{ form.errors.attachments }}</p>

                            <!-- Daftar lampiran lama (mode edit) -->
                            <div v-if="existingAttachments.length > 0" class="space-y-1.5">
                                <div class="text-[11.5px] font-medium text-[var(--text-muted)]">Lampiran tersimpan:</div>
                                <div
                                    v-for="att in existingAttachments"
                                    :key="att.id"
                                    class="flex items-center justify-between gap-2 rounded-[var(--radius-sm)] border px-3 py-2 text-[12.5px]"
                                    :class="form.remove_attachment_ids.includes(att.id)
                                        ? 'border-[var(--danger-border)] bg-[var(--danger-bg)] line-through opacity-75'
                                        : 'border-[var(--border-default)] bg-[var(--bg-subtle)]'"
                                >
                                    <div class="min-w-0">
                                        <a :href="att.url" target="_blank" rel="noopener" class="font-medium text-[var(--link-fg)] hover:underline truncate block">
                                            {{ att.original_name }}
                                        </a>
                                        <span class="text-[11px] text-[var(--text-muted)] font-sans tabular-nums">{{ formatFileSize(att.size) }}</span>
                                    </div>
                                    <Button
                                        size="xs"
                                        variant="secondary"
                                        @click="toggleRemoveExisting(att.id)"
                                    >
                                        {{ form.remove_attachment_ids.includes(att.id) ? 'Batalkan hapus' : 'Hapus' }}
                                    </Button>
                                </div>
                            </div>

                            <!-- Daftar berkas baru dipilih -->
                            <div v-if="newFiles.length > 0" class="space-y-1.5">
                                <div class="text-[11.5px] font-medium text-[var(--text-muted)]">Berkas baru yang akan diunggah:</div>
                                <div
                                    v-for="(file, idx) in newFiles"
                                    :key="`${file.name}-${idx}`"
                                    class="flex items-center justify-between gap-2 rounded-[var(--radius-sm)] border border-[var(--in-border)] bg-[var(--in-bg)] px-3 py-2 text-[12.5px]"
                                >
                                    <div class="min-w-0">
                                        <span class="font-medium text-[var(--text-primary)] truncate block">{{ file.name }}</span>
                                        <span class="text-[11px] text-[var(--text-secondary)] font-sans tabular-nums">{{ formatFileSize(file.size) }}</span>
                                    </div>
                                    <Button size="xs" variant="ghost" class="text-[var(--danger-fg)]" @click="removeNewFile(idx)">
                                        Lepas
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <template #footer>
                    <div class="w-full flex flex-wrap items-center justify-between gap-2">
                        <Link :href="mode === 'edit' && transaction ? route('transactions.show', { transaction: transaction.id }) : route('ledger.index')">
                            <Button variant="secondary" type="button">Batal</Button>
                        </Link>
                        <Button
                            type="submit"
                            variant="primary"
                            :loading="form.processing || checkingWarnings"
                            :disabled="isPeriodClosed"
                        >
                            {{ checkingWarnings ? 'Memeriksa...' : form.processing ? 'Menyimpan...' : mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Transaksi' }}
                        </Button>
                    </div>
                </template>
            </Card>
        </form>

        <!-- Modal Peringatan Duplikat (FR-TRX-07) & Kas Tunai Negatif (BR-06) -->
        <Modal
            :open="showWarningModal"
            title="Periksa Sebelum Menyimpan"
            description="Sistem mendeteksi kondisi penting pada transaksi yang akan disimpan."
            size="md"
            @close="showWarningModal = false"
        >
            <div class="space-y-3">
                <UiAlert
                    v-if="duplicateWarnings.length > 0"
                    variant="warning"
                    title="Potensi Duplikat Terdeteksi (FR-TRX-07 — Tidak Memblokir)"
                >
                    <ul class="space-y-1.5 mt-1">
                        <li
                            v-for="(dup, idx) in duplicateWarnings"
                            :key="idx"
                            class="border-t border-[var(--warn-border)]/30 pt-1.5 first:border-t-0 first:pt-0"
                        >
                            <div class="font-medium">{{ dup.reason }}</div>
                            <div class="text-[11.5px] opacity-90 font-sans tabular-nums">
                                {{ formatDateId(dup.trx_date) }} · {{ formatRupiah(dup.amount) }} · {{ dup.counterparty || '—' }} · {{ dup.description }}
                            </div>
                        </li>
                    </ul>
                </UiAlert>

                <UiAlert
                    v-if="cashNegativeWarning"
                    :variant="cashNegativeWarning.policy === 'block' ? 'danger' : 'warning'"
                    :title="cashNegativeWarning.policy === 'block' ? 'Diblokir: Saldo Kas Tunai Negatif (BR-06)' : 'Peringatan: Saldo Kas Tunai Negatif (BR-06)'"
                >
                    {{ cashNegativeWarning.message }}
                </UiAlert>
            </div>

            <template #footer>
                <Button variant="secondary" @click="showWarningModal = false">
                    Kembali &amp; Periksa
                </Button>
                <Button
                    v-if="!cashNegativeWarning || cashNegativeWarning.policy !== 'block'"
                    variant="primary"
                    @click="submitActual"
                >
                    {{ cashNegativeWarning ? 'Saya Mengerti, Tetap Simpan' : 'Tetap Simpan' }}
                </Button>
            </template>
        </Modal>
    </div>
</template>
