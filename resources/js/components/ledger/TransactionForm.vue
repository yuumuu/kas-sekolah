<script setup lang="ts">
import AppIcon from '@/components/AppIcon.vue';
import type { AccountOption, AttachmentItem, CategoryOption, FundSourceOption, SharedData, TransactionType } from '@/types';
import { formatDateId, formatRupiah } from '@/utils/format';
import { formatFileSize, isReceiptRequired, isSppRelated } from '@/utils/transactionRules';
import { Link, useForm, usePage } from '@inertiajs/vue3';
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
    account_id: props.transaction?.account_id ?? (props.accounts[0]?.id ?? ''),
    category_id: props.transaction?.category_id ?? '',
    fund_source_id: props.transaction?.fund_source_id ?? (props.fundSources[0]?.id ?? ''),
    amount: props.transaction?.amount ?? ('' as number | ''),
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

const filteredCategories = computed(() =>
    props.categories.filter((cat) => cat.type === form.type),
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
        <div
            v-if="isPeriodClosed"
            class="flex items-start gap-2.5 rounded-lg border border-[var(--warn-border)] bg-[var(--warn-bg)] px-4 py-3 text-[13px] text-[var(--warn-fg)]"
        >
            <AppIcon name="lock" :size="18" class="shrink-0 mt-0.5" />
            <div>
                <p class="font-semibold">Periode transaksi ini sudah ditutup (BR-04).</p>
                <p class="text-[12px] opacity-90">Buka kembali periode terlebih dahulu bila ingin mengubah atau menambah transaksi.</p>
            </div>
        </div>

        <div
            v-if="warningsCheckError"
            class="rounded-md border border-[var(--border-default)] bg-[var(--bg-subtle)] px-3 py-2 text-[12px] text-[var(--text-secondary)]"
        >
            {{ warningsCheckError }}
        </div>

        <div
            v-if="formErrorList.length > 0"
            class="rounded-lg border border-[var(--danger-border)] bg-[var(--danger-bg)] px-4 py-3 text-[12.5px] text-[var(--danger-fg)] space-y-1"
            role="alert"
        >
            <div class="font-semibold">Mohon periksa kembali isian berikut:</div>
            <ul class="list-disc list-inside space-y-0.5">
                <li v-for="[field, message] in formErrorList" :key="field">{{ message }}</li>
            </ul>
        </div>

        <form class="border border-[var(--border-default)] rounded-xl bg-[var(--bg-surface)] overflow-hidden" @submit.prevent="onSubmit">
            <!-- Jenis Transaksi -->
            <div class="p-4 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)] flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex rounded-lg border border-[var(--border-default)] bg-[var(--bg-surface)] p-0.5">
                    <button
                        type="button"
                        class="px-3.5 py-1.5 rounded-md text-[13px] font-semibold transition inline-flex items-center gap-1.5"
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
                        class="px-3.5 py-1.5 rounded-md text-[13px] font-semibold transition inline-flex items-center gap-1.5"
                        :class="form.type === 'out'
                            ? 'bg-[var(--out-bg)] text-[var(--out-fg)] border border-[var(--out-border)]'
                            : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                        @click="form.type = 'out'"
                    >
                        <AppIcon name="cash-out" :size="16" />
                        Kas Keluar
                    </button>
                </div>

                <span
                    v-if="receiptRequired"
                    class="inline-flex items-center gap-1.5 rounded-md border border-[var(--warn-border)] bg-[var(--warn-bg)] px-2.5 py-1 text-[11.5px] font-semibold text-[var(--warn-fg)]"
                >
                    <AppIcon name="warning" :size="14" />
                    Bukti Wajib (≥ {{ formatRupiah(receiptThreshold) }})
                </span>
            </div>

            <div class="p-4 md:p-5 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="trx-date" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Tanggal Transaksi *</label>
                        <input id="trx-date" v-model="form.trx_date" type="date" required class="attio-input tabular-nums" :disabled="isPeriodClosed" />
                        <p v-if="form.errors.trx_date" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.trx_date }}</p>
                    </div>
                    <div>
                        <label for="trx-amount" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Nominal (Rp bulat) *</label>
                        <input
                            id="trx-amount"
                            v-model="form.amount"
                            type="number"
                            min="1"
                            step="1"
                            required
                            placeholder="Contoh: 150000"
                            class="attio-input tabular-nums font-semibold"
                            :disabled="isPeriodClosed"
                        />
                        <p v-if="numericAmount > 0" class="mt-1 text-[11.5px] text-[var(--text-muted)] tabular-nums">
                            Terbaca: {{ formatRupiah(numericAmount) }}
                        </p>
                        <p v-if="form.errors.amount" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.amount }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="trx-account" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Akun Kas / Rekening *</label>
                        <select id="trx-account" v-model="form.account_id" required class="attio-input" :disabled="isPeriodClosed">
                            <option value="" disabled>Pilih akun…</option>
                            <option v-for="acc in accounts" :key="acc.id" :value="acc.id">
                                {{ acc.name }}{{ !acc.is_active ? ' (Nonaktif)' : '' }}
                            </option>
                        </select>
                        <p v-if="form.errors.account_id" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.account_id }}</p>
                    </div>

                    <div>
                        <label for="trx-category" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Kategori *</label>
                        <select id="trx-category" v-model="form.category_id" required class="attio-input" :disabled="isPeriodClosed">
                            <option value="" disabled>Pilih kategori…</option>
                            <option v-for="cat in filteredCategories" :key="cat.id" :value="cat.id">
                                {{ cat.name }}{{ !cat.is_active ? ' (Nonaktif)' : '' }}
                            </option>
                        </select>
                        <p v-if="form.errors.category_id" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.category_id }}</p>
                    </div>

                    <div>
                        <label for="trx-fund" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Sumber Dana * (BR-10)</label>
                        <select id="trx-fund" v-model="form.fund_source_id" required class="attio-input" :disabled="isPeriodClosed">
                            <option value="" disabled>Pilih sumber dana…</option>
                            <option v-for="src in fundSources" :key="src.id" :value="src.id">
                                {{ src.name }}{{ !src.is_active ? ' (Nonaktif)' : '' }}
                            </option>
                        </select>
                        <p v-if="form.errors.fund_source_id" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.fund_source_id }}</p>
                    </div>
                </div>

                <div
                    v-if="showSppHint"
                    class="rounded-md border border-[var(--brand-accent-border)] bg-[var(--brand-accent-soft)] px-3 py-2 text-[12px] text-[var(--link-fg)]"
                >
                    Catatan BR-14: Penerimaan SPP dicatat agregat per hari sebagai kas masuk biasa (bukan per siswa).
                </div>

                <div>
                    <label for="trx-description" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Keterangan / Uraian *</label>
                    <input
                        id="trx-description"
                        v-model="form.description"
                        type="text"
                        required
                        maxlength="500"
                        placeholder="Contoh: Pembelian kertas HVS & spidol papan tulis"
                        class="attio-input"
                        :disabled="isPeriodClosed"
                    />
                    <p v-if="form.errors.description" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.description }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="trx-counterparty" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">
                            {{ form.type === 'out' ? 'Penerima / Nama Toko' : 'Penyetor / Pihak Terkait (Opsional)' }}
                        </label>
                        <input
                            id="trx-counterparty"
                            v-model="form.counterparty"
                            type="text"
                            maxlength="150"
                            placeholder="Contoh: Toko ATK Harapan"
                            class="attio-input"
                            :disabled="isPeriodClosed"
                        />
                        <p v-if="form.errors.counterparty" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.counterparty }}</p>
                    </div>
                    <div>
                        <label for="trx-ref" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Nomor Bukti / Referensi (Opsional)</label>
                        <input
                            id="trx-ref"
                            v-model="form.reference_no"
                            type="text"
                            maxlength="100"
                            placeholder="Contoh: BKK-2612-001"
                            class="attio-input font-mono"
                            :disabled="isPeriodClosed"
                        />
                        <p v-if="form.errors.reference_no" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.reference_no }}</p>
                    </div>
                </div>

                <!-- Lampiran Bukti -->
                <div class="pt-2 border-t border-[var(--border-subtle)] space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="trx-files" class="text-[12.5px] font-semibold text-[var(--text-primary)]">
                            Lampiran Bukti (JPG, PNG, WebP, PDF · maks {{ maxUploadMb }} MB/berkas)
                        </label>
                        <span class="text-[11.5px] text-[var(--text-muted)]">
                            {{ activeAttachmentCount }} berkas terlampir
                        </span>
                    </div>

                    <input
                        id="trx-files"
                        type="file"
                        multiple
                        accept="image/jpeg,image/png,image/webp,application/pdf"
                        class="block w-full text-[12.5px] text-[var(--text-secondary)] file:mr-3 file:rounded-md file:border file:border-[var(--border-default)] file:bg-[var(--bg-subtle)] file:px-3 file:py-1.5 file:text-[12px] file:font-medium file:text-[var(--text-primary)] hover:file:bg-[var(--bg-hover)]"
                        :disabled="isPeriodClosed"
                        @change="handleFileSelection"
                    />
                    <p v-if="form.errors.attachments" class="text-[12px] text-[var(--danger-fg)]">{{ form.errors.attachments }}</p>

                    <!-- Daftar lampiran lama (mode edit) -->
                    <div v-if="existingAttachments.length > 0" class="space-y-1.5">
                        <div class="text-[11.5px] font-medium text-[var(--text-muted)]">Lampiran tersimpan:</div>
                        <div
                            v-for="att in existingAttachments"
                            :key="att.id"
                            class="flex items-center justify-between gap-2 rounded-md border px-3 py-2 text-[12.5px]"
                            :class="form.remove_attachment_ids.includes(att.id)
                                ? 'border-[var(--danger-border)] bg-[var(--danger-bg)] line-through opacity-75'
                                : 'border-[var(--border-default)] bg-[var(--bg-subtle)]'"
                        >
                            <div class="min-w-0">
                                <a :href="att.url" target="_blank" rel="noopener" class="font-medium text-[var(--link-fg)] hover:underline truncate block">
                                    {{ att.original_name }}
                                </a>
                                <span class="text-[11px] text-[var(--text-muted)]">{{ formatFileSize(att.size) }}</span>
                            </div>
                            <button
                                type="button"
                                class="text-[11.5px] font-medium shrink-0 px-2 py-1 rounded border border-[var(--border-default)] bg-[var(--bg-surface)]"
                                @click="toggleRemoveExisting(att.id)"
                            >
                                {{ form.remove_attachment_ids.includes(att.id) ? 'Batalkan hapus' : 'Hapus' }}
                            </button>
                        </div>
                    </div>

                    <!-- Daftar berkas baru dipilih -->
                    <div v-if="newFiles.length > 0" class="space-y-1.5">
                        <div class="text-[11.5px] font-medium text-[var(--text-muted)]">Berkas baru yang akan diunggah:</div>
                        <div
                            v-for="(file, idx) in newFiles"
                            :key="`${file.name}-${idx}`"
                            class="flex items-center justify-between gap-2 rounded-md border border-[var(--in-border)] bg-[var(--in-bg)] px-3 py-2 text-[12.5px]"
                        >
                            <div class="min-w-0">
                                <span class="font-medium text-[var(--text-primary)] truncate block">{{ file.name }}</span>
                                <span class="text-[11px] text-[var(--text-secondary)]">{{ formatFileSize(file.size) }}</span>
                            </div>
                            <button type="button" class="text-[11.5px] font-medium text-[var(--danger-fg)] px-2 py-1" @click="removeNewFile(idx)">
                                Lepas
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 px-4 md:px-5 py-3 border-t border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                <Link
                    :href="mode === 'edit' && transaction ? route('transactions.show', { transaction: transaction.id }) : route('ledger.index')"
                    class="attio-btn-secondary"
                >
                    Batal
                </Link>
                <button
                    type="submit"
                    class="attio-btn-primary"
                    :disabled="form.processing || checkingWarnings || isPeriodClosed"
                >
                    {{ checkingWarnings ? 'Memeriksa…' : form.processing ? 'Menyimpan…' : mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Transaksi' }}
                </button>
            </div>
        </form>

        <!-- Modal Peringatan Duplikat (FR-TRX-07) & Kas Tunai Negatif (BR-06) -->
        <div
            v-if="showWarningModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="warning-modal-title"
        >
            <div class="w-full max-w-lg rounded-xl border border-[var(--border-default)] bg-[var(--bg-surface)] p-5 space-y-4 shadow-xl">
                <div class="flex items-start gap-2.5">
                    <AppIcon name="warning" :size="22" class="shrink-0 mt-0.5" />
                    <div>
                        <h3 id="warning-modal-title" class="text-base font-semibold">Periksa Sebelum Menyimpan</h3>
                        <p class="text-[12.5px] text-[var(--text-secondary)]">
                            Sistem mendeteksi kondisi penting pada transaksi yang akan disimpan.
                        </p>
                    </div>
                </div>

                <!-- Peringatan Duplikat Non-blocking (FR-TRX-07) -->
                <div
                    v-if="duplicateWarnings.length > 0"
                    class="rounded-lg border border-[var(--warn-border)] bg-[var(--warn-bg)] p-3 space-y-2 text-[12.5px] text-[var(--warn-fg)]"
                >
                    <div class="font-semibold">Potensi Duplikat Terdeteksi (FR-TRX-07 — Tidak Memblokir)</div>
                    <ul class="space-y-1.5">
                        <li v-for="(dup, idx) in duplicateWarnings" :key="idx" class="border-t border-[var(--warn-border)]/30 pt-1.5 first:border-t-0 first:pt-0">
                            <div class="font-medium">{{ dup.reason }}</div>
                            <div class="text-[11.5px] opacity-90 tabular-nums">
                                {{ formatDateId(dup.trx_date) }} · {{ formatRupiah(dup.amount) }} · {{ dup.counterparty || '—' }} · {{ dup.description }}
                            </div>
                        </li>
                    </ul>
                </div>

                <!-- Peringatan / Blokir Kas Tunai Negatif (BR-06) -->
                <div
                    v-if="cashNegativeWarning"
                    class="rounded-lg border p-3 space-y-1 text-[12.5px]"
                    :class="cashNegativeWarning.policy === 'block'
                        ? 'border-[var(--danger-border)] bg-[var(--danger-bg)] text-[var(--danger-fg)]'
                        : 'border-[var(--warn-border)] bg-[var(--warn-bg)] text-[var(--warn-fg)]'"
                >
                    <div class="font-semibold">
                        {{ cashNegativeWarning.policy === 'block' ? 'Diblokir: Saldo Kas Tunai Negatif (BR-06)' : 'Peringatan: Saldo Kas Tunai Negatif (BR-06)' }}
                    </div>
                    <p>{{ cashNegativeWarning.message }}</p>
                </div>

                <div class="flex flex-wrap justify-end gap-2 pt-1">
                    <button type="button" class="attio-btn-secondary" @click="showWarningModal = false">
                        Kembali &amp; Periksa
                    </button>
                    <button
                        v-if="!cashNegativeWarning || cashNegativeWarning.policy !== 'block'"
                        type="button"
                        class="attio-btn-primary"
                        @click="submitActual"
                    >
                        {{ cashNegativeWarning ? 'Saya Mengerti, Tetap Simpan' : 'Tetap Simpan' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
