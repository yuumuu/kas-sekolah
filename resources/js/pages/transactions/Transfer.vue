<script setup lang="ts">
import {
    Button,
    Card,
    CurrencyInput,
    DatePicker,
    FileUploader,
    Input,
    Modal,
    UiAlert,
    UiSelect,
    type UploadFileItem,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AccountOption, CashNegativeWarning, FundSourceOption, SharedData } from '@/types';
import { formatRupiah } from '@/utils/format';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, ArrowLeftRight, Info } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface TransferAccountOption extends AccountOption {
    current_balance: number;
}

const props = defineProps<{
    defaultDate: string;
    accounts: TransferAccountOption[];
    fundSources: FundSourceOption[];
}>();

const page = usePage<SharedData>();
const maxUploadMb = computed(() => page.props.appSettings?.max_upload_size_mb ?? 10);

const form = useForm({
    trx_date: props.defaultDate,
    from_account_id: (props.accounts[0]?.id ?? '') as number | '',
    to_account_id: (props.accounts[1]?.id ?? '') as number | '',
    fund_source_id: (props.fundSources[0]?.id ?? '') as number | '',
    amount: 0,
    description: '',
    reference_no: '',
    confirm_negative_cash: false as boolean,
    attachments: [] as File[],
});

const uploadItems = ref<UploadFileItem[]>([]);
const newFiles = computed<File[]>(() =>
    uploadItems.value
        .map((item) => item.file)
        .filter((file): file is File => file instanceof File),
);

const checkingWarnings = ref(false);
const cashNegativeWarning = ref<CashNegativeWarning | null>(null);
const showWarningModal = ref(false);
const warningsCheckError = ref<string | null>(null);

const fromAccountOptions = computed(() =>
    props.accounts.map((acc) => ({
        value: String(acc.id),
        label: `${acc.name} · ${formatRupiah(acc.current_balance)}`,
    })),
);

const toAccountOptions = computed(() =>
    props.accounts.map((acc) => ({
        value: String(acc.id),
        label: `${acc.name} · ${formatRupiah(acc.current_balance)}`,
        disabled: String(acc.id) === String(form.from_account_id),
    })),
);

const fundSourceOptions = computed(() =>
    props.fundSources.map((src) => ({
        value: String(src.id),
        label: src.name,
    })),
);

const selectedFromAccount = computed(() =>
    props.accounts.find((acc) => acc.id === Number(form.from_account_id)),
);
const selectedToAccount = computed(() =>
    props.accounts.find((acc) => acc.id === Number(form.to_account_id)),
);
const projectedFromBalance = computed(() =>
    selectedFromAccount.value ? selectedFromAccount.value.current_balance - (Number(form.amount) || 0) : 0,
);
const projectedToBalance = computed(() =>
    selectedToAccount.value ? selectedToAccount.value.current_balance + (Number(form.amount) || 0) : 0,
);
const exceedsAvailableBalance = computed(() =>
    Boolean(selectedFromAccount.value && (Number(form.amount) || 0) > selectedFromAccount.value.current_balance),
);

watch(
    () => form.from_account_id,
    (newFrom) => {
        if (newFrom && String(form.to_account_id) === String(newFrom)) {
            const fallback = props.accounts.find((acc) => String(acc.id) !== String(newFrom));
            form.to_account_id = fallback ? fallback.id : '';
        }
        form.confirm_negative_cash = false;
    },
);

watch(
    () => [form.amount, form.trx_date],
    () => {
        form.confirm_negative_cash = false;
    },
);

watch(newFiles, (files) => {
    form.attachments = [...files];
});

function getXsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
    return match ? decodeURIComponent(match[1]) : '';
}

async function runWarningCheck(): Promise<boolean> {
    checkingWarnings.value = true;
    warningsCheckError.value = null;
    cashNegativeWarning.value = null;

    try {
        const fd = new FormData();
        fd.append('trx_date', form.trx_date);
        fd.append('from_account_id', String(form.from_account_id));
        fd.append('amount', String(Number(form.amount) || 0));

        const response = await fetch(route('transfers.check-warnings'), {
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
            cash_negative: CashNegativeWarning;
        };

        if (data.cash_negative?.is_negative) {
            cashNegativeWarning.value = data.cash_negative;
            showWarningModal.value = true;
            return false;
        }

        return true;
    } catch {
        warningsCheckError.value = 'Pemeriksaan peringatan saldo sementara dilewati; validasi server tetap berjalan.';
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
    form.post(route('transfers.store'), {
        forceFormData: true,
    });
}

async function onSubmit() {
    const ok = await runWarningCheck();
    if (ok) {
        submitActual();
    }
}

const formErrorList = computed(() => {
    const raw = form.errors as Record<string, string | undefined>;
    return Object.entries(raw).filter((entry): entry is [string, string] => Boolean(entry[1]));
});
</script>

<template>
    <Head title="Transfer Antar Akun · Buku Kas Sekolah" />

    <AppLayout
        title="Transfer Antar Akun"
        icon="ledger"
        :breadcrumbs="[
            { label: 'Buku Kas', href: '/buku-kas' },
            { label: 'Transfer Antar Akun' },
        ]"
    >
        <div class="max-w-3xl mx-auto p-4 md:p-6 space-y-5 w-full">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-base font-semibold text-[var(--text-primary)]">Transfer Antar Akun</h1>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">Pindahkan saldo antar rekening bank dan kas tunai secara berpasangan.</p>
                </div>
                <Link href="/buku-kas">
                    <Button variant="secondary" size="sm">
                        <template #icon-left>
                            <ArrowLeft class="w-3.5 h-3.5" aria-hidden="true" />
                        </template>
                        Buku Kas
                    </Button>
                </Link>
            </div>
            <UiAlert variant="info" title="Cara Kerja Transfer Antar Akun">
                <div class="flex items-start gap-2">
                    <Info class="w-4 h-4 shrink-0 mt-0.5" aria-hidden="true" />
                    <p>
                        Transfer dicatat otomatis sebagai sepasang transaksi (<strong>Transfer Keluar</strong> dari akun asal dan <strong>Transfer Masuk</strong> ke akun tujuan).
                        Saldo kedua akun berubah sesuai nominal, namun <strong>tidak menambah</strong> total Kas Masuk atau Kas Keluar gabungan sekolah.
                        Transfer tidak dapat diubah satu sisi; bila perlu koreksi, batalkan transfer lalu buat ulang.
                    </p>
                </div>
            </UiAlert>

            <UiAlert v-if="accounts.length < 2" variant="warning" title="Minimal 2 Akun Kas Aktif Diperlukan">
                Tambahkan atau aktifkan minimal dua akun kas/rekening terlebih dahulu di menu Pengaturan Akun.
            </UiAlert>

            <UiAlert v-if="warningsCheckError" variant="info">
                {{ warningsCheckError }}
            </UiAlert>

            <UiAlert
                v-if="formErrorList.length > 0"
                variant="danger"
                title="Mohon periksa kembali isian transfer:"
            >
                <ul class="list-disc list-inside space-y-0.5 mt-1">
                    <li v-for="[field, message] in formErrorList" :key="field">{{ message }}</li>
                </ul>
            </UiAlert>

            <form @submit.prevent="onSubmit">
                <Card>
                    <template #header>
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2 text-[14px] font-semibold text-[var(--text-primary)]">
                                <ArrowLeftRight class="w-4 h-4 text-[var(--brand-accent)]" aria-hidden="true" />
                                <span>Formulir Pemindahan Dana</span>
                            </div>
                            <span
                                v-if="selectedFromAccount && selectedToAccount"
                                class="text-[12px] text-[var(--text-secondary)] font-medium"
                            >
                                {{ selectedFromAccount.name }} ke {{ selectedToAccount.name }}
                            </span>
                        </div>
                    </template>

                    <template #body>
                        <div class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <DatePicker
                                    id="transfer-date"
                                    v-model="form.trx_date"
                                    label="Tanggal Transfer"
                                    required
                                    :clearable="false"
                                    :error="form.errors.trx_date"
                                />

                                <UiSelect
                                    id="transfer-fund-source"
                                    :model-value="String(form.fund_source_id)"
                                    :options="fundSourceOptions"
                                    label="Sumber Dana"
                                    placeholder="Pilih sumber dana"
                                    required
                                    :error="form.errors.fund_source_id"
                                    @update:model-value="(val) => (form.fund_source_id = val ? Number(val) : '')"
                                />
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <UiSelect
                                    id="transfer-from-account"
                                    :model-value="String(form.from_account_id)"
                                    :options="fromAccountOptions"
                                    label="Dari Akun (Asal)"
                                    placeholder="Pilih akun asal"
                                    required
                                    :error="form.errors.from_account_id"
                                    @update:model-value="(val) => (form.from_account_id = val ? Number(val) : '')"
                                />

                                <UiSelect
                                    id="transfer-to-account"
                                    :model-value="String(form.to_account_id)"
                                    :options="toAccountOptions"
                                    label="Ke Akun (Tujuan)"
                                    placeholder="Pilih akun tujuan"
                                    required
                                    :error="form.errors.to_account_id"
                                    @update:model-value="(val) => (form.to_account_id = val ? Number(val) : '')"
                                />
                            </div>

                            <!-- Info Dana Kas & Proyeksi Saldo -->
                            <div
                                v-if="selectedFromAccount || selectedToAccount"
                                class="grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-subtle)] p-3 text-[12.5px]"
                            >
                                <div v-if="selectedFromAccount" class="space-y-0.5">
                                    <div class="text-[11.5px] text-[var(--text-muted)]">Saldo tersedia di {{ selectedFromAccount.name }}</div>
                                    <div class="font-semibold font-sans tabular-nums text-[15px] text-[var(--text-primary)]">
                                        {{ formatRupiah(selectedFromAccount.current_balance) }}
                                    </div>
                                    <div
                                        v-if="Number(form.amount) > 0"
                                        class="text-[11.5px] font-sans tabular-nums"
                                        :class="projectedFromBalance < 0 ? 'text-[var(--danger-fg)] font-medium' : 'text-[var(--text-secondary)]'"
                                    >
                                        Setelah transfer: {{ formatRupiah(projectedFromBalance) }}
                                    </div>
                                </div>
                                <div v-if="selectedToAccount" class="space-y-0.5 sm:border-l sm:border-[var(--border-default)] sm:pl-3">
                                    <div class="text-[11.5px] text-[var(--text-muted)]">Saldo saat ini di {{ selectedToAccount.name }}</div>
                                    <div class="font-semibold font-sans tabular-nums text-[15px] text-[var(--text-primary)]">
                                        {{ formatRupiah(selectedToAccount.current_balance) }}
                                    </div>
                                    <div
                                        v-if="Number(form.amount) > 0"
                                        class="text-[11.5px] font-sans tabular-nums text-[var(--in-fg)]"
                                    >
                                        Setelah transfer: {{ formatRupiah(projectedToBalance) }}
                                    </div>
                                </div>
                            </div>

                            <UiAlert v-if="exceedsAvailableBalance && selectedFromAccount" variant="danger" title="Saldo Tidak Mencukupi">
                                Nominal transfer ({{ formatRupiah(Number(form.amount) || 0) }}) melebihi saldo tersedia di
                                <strong>{{ selectedFromAccount.name }}</strong> ({{ formatRupiah(selectedFromAccount.current_balance) }}).
                                Kurangi nominal transfer agar tidak melebihi dana yang ada.
                            </UiAlert>

                            <CurrencyInput
                                id="transfer-amount"
                                v-model="form.amount"
                                label="Nominal Transfer"
                                required
                                :min="0"
                                :error="form.errors.amount"
                            />

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <Input
                                    id="transfer-description"
                                    v-model="form.description"
                                    label="Keterangan (Opsional)"
                                    :maxlength="500"
                                    placeholder="Contoh: Tarik tunai untuk operasional mingguan"
                                    :error="form.errors.description"
                                />

                                <Input
                                    id="transfer-ref"
                                    v-model="form.reference_no"
                                    label="Nomor Bukti / Slip (Opsional)"
                                    :maxlength="100"
                                    tabular-nums
                                    placeholder="Otomatis dibuat jika dikosongkan"
                                    hint="Boleh dikosongkan"
                                    :error="form.errors.reference_no"
                                />
                            </div>

                            <div class="pt-3 border-t border-[var(--border-subtle)] space-y-2.5">
                                <div class="text-[12.5px] font-semibold text-[var(--text-primary)]">
                                    Lampiran Slip / Bukti Transfer (Opsional · maks {{ maxUploadMb }} MB/berkas)
                                </div>
                                <FileUploader
                                    v-model="uploadItems"
                                    accept="image/jpeg,image/png,image/webp,application/pdf"
                                    :max-size-mb="maxUploadMb"
                                    :max-files="5"
                                    :error="form.errors.attachments"
                                    sticker="report"
                                />
                            </div>
                        </div>
                    </template>

                    <template #footer>
                        <div class="w-full flex flex-wrap items-center justify-between gap-2">
                            <Link href="/buku-kas">
                                <Button variant="secondary" type="button">Batal</Button>
                            </Link>
                            <Button
                                type="submit"
                                variant="primary"
                                :loading="form.processing || checkingWarnings"
                                :disabled="accounts.length < 2 || exceedsAvailableBalance"
                            >
                                {{ checkingWarnings ? 'Memeriksa...' : form.processing ? 'Menyimpan...' : 'Simpan Transfer' }}
                            </Button>
                        </div>
                    </template>
                </Card>
            </form>
        </div>

        <!-- Modal Peringatan Kas Tunai Negatif (BR-06) -->
        <Modal
            :open="showWarningModal"
            title="Periksa Saldo Akun Asal"
            description="Transfer ini akan menurunkan saldo akun Kas Tunai menjadi negatif."
            size="md"
            @close="showWarningModal = false"
        >
            <UiAlert
                v-if="cashNegativeWarning"
                :variant="cashNegativeWarning.policy === 'block' ? 'danger' : 'warning'"
                :title="cashNegativeWarning.policy === 'block' ? 'Diblokir: Saldo Kas Tunai Negatif' : 'Peringatan: Saldo Kas Tunai Negatif'"
            >
                {{ cashNegativeWarning.message }}
            </UiAlert>

            <template #footer>
                <Button variant="secondary" @click="showWarningModal = false">
                    Kembali &amp; Periksa
                </Button>
                <Button
                    v-if="!cashNegativeWarning || cashNegativeWarning.policy !== 'block'"
                    variant="primary"
                    @click="submitActual"
                >
                    Saya Mengerti, Tetap Transfer
                </Button>
            </template>
        </Modal>
    </AppLayout>
</template>
