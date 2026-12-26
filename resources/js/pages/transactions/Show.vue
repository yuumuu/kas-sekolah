<script setup lang="ts">
import {
    AccountingNumber,
    AlertDialog,
    AuditDiffViewer,
    Badge,
    Button,
    Card,
    Checkbox,
    CopyButton,
    DocumentStamp,
    Modal,
    Textarea,
    Timeline,
    Tooltip,
    UiAlert,
    type TimelineItem,
} from '@/components/ui/kit';
import ReceiptPhotoViewer from '@/components/scans/ReceiptPhotoViewer.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AttachmentItem, OcrBreakdown, SharedData, TransactionSource, TransactionStatus, TransactionType } from '@/types';
import {
    AUDIT_FIELD_LABELS,
    auditActionTone,
    formatAuditAction,
    formatAuditValue,
    formatReceiptTypeLabel,
} from '@/utils/auditFormatters';
import { formatDateId, formatRupiah } from '@/utils/format';
import { formatFileSize } from '@/utils/transactionRules';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, ArrowLeftRight, Download, ExternalLink, Lock, Maximize2, Pencil, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface AuditEntry {
    id: number;
    action: string;
    actor_name: string;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    created_at: string | null;
}

const props = defineProps<{
    transaction: {
        id: number;
        type: TransactionType;
        status: TransactionStatus;
        source: TransactionSource;
        is_transfer?: boolean;
        transfer_group_id?: string | null;
        transfer_pair_id?: number | null;
        transfer_pair?: {
            id: number;
            type: TransactionType;
            status: TransactionStatus;
            reference_no: string | null;
            account_name: string | null;
        } | null;
        trx_date: string;
        amount: number;
        description: string;
        counterparty: string | null;
        reference_no: string | null;
        void_reason: string | null;
        voided_at: string | null;
        created_at: string | null;
        updated_at: string | null;
        account: { id: number; name: string; type: 'bank' | 'cash' } | null;
        category: { id: number; name: string; type: TransactionType } | null;
        fund_source: { id: number; name: string } | null;
        creator_name: string | null;
        updater_name: string | null;
        voider_name: string | null;
        attachments: AttachmentItem[];
    };
    isPeriodClosed: boolean;
    auditLogs: AuditEntry[];
    ocrBreakdown?: OcrBreakdown | null;
}>();

const page = usePage<SharedData>();
const isBendahara = computed(() => page.props.auth.user?.role === 'bendahara' || page.props.auth.user?.role === 'admin');
const canModify = computed(() => isBendahara.value && props.transaction.status === 'posted' && !props.isPeriodClosed);

const showVoidModal = ref(false);
const deletingAttachment = ref<AttachmentItem | null>(null);
const showPhotoLightbox = ref(false);
const imageAttachments = computed(() => props.transaction.attachments.filter((a) => a.mime.startsWith('image/')));

const voidForm = useForm({
    void_reason: '',
    confirm_negative_cash: false as boolean,
});

function submitVoid() {
    voidForm.post(route('transactions.void', { transaction: props.transaction.id }), {
        preserveScroll: true,
        onSuccess: () => {
            showVoidModal.value = false;
            voidForm.reset();
        },
    });
}

function confirmDeleteAttachment() {
    if (!deletingAttachment.value) return;
    const id = deletingAttachment.value.id;
    deletingAttachment.value = null;
    router.delete(route('attachments.destroy', { attachment: id }), { preserveScroll: true });
}

function formatDateTimeWib(iso: string | null): string {
    if (!iso) return '-';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return iso;
    return (
        new Intl.DateTimeFormat('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            timeZone: 'Asia/Jakarta',
        }).format(d) + ' WIB'
    );
}

const auditMap = computed(() => {
    const map = new Map<number, AuditEntry>();
    for (const entry of props.auditLogs) {
        map.set(entry.id, entry);
    }
    return map;
});

const timelineItems = computed<TimelineItem[]>(() =>
    props.auditLogs.map((entry) => ({
        id: entry.id,
        title: formatAuditAction(entry.action),
        timestamp: formatDateTimeWib(entry.created_at),
        actor: entry.actor_name,
        tone: auditActionTone(entry.action),
    })),
);
</script>

<template>
    <Head :title="`Detail Transaksi #${transaction.id} · Buku Kas Sekolah`" />

    <AppLayout
        :title="`Detail Transaksi ${transaction.reference_no || `#${transaction.id}`}`"
        icon="ledger"
        :breadcrumbs="[
            { label: 'Buku Kas', href: '/buku-kas' },
            { label: transaction.reference_no || `#${transaction.id}` },
        ]"
    >
        <div class="max-w-4xl mx-auto p-4 md:p-6 space-y-5 w-full">
            <!-- Page Header & Action Bar -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-base font-semibold text-[var(--text-primary)]">
                        Detail Transaksi {{ transaction.reference_no || `#${transaction.id}` }}
                    </h1>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">
                        Rincian lengkap transaksi, bukti lampiran privat, dan jejak perubahan.
                    </p>
                </div>
                <Link href="/buku-kas">
                    <Button variant="secondary" size="sm">
                        <template #icon-left>
                            <ArrowLeft class="w-3.5 h-3.5" aria-hidden="true" />
                        </template>
                        Kembali ke Buku Kas
                    </Button>
                </Link>
            </div>
            <!-- Status Banner bila batal atau periode tertutup -->
            <UiAlert
                v-if="transaction.status === 'void'"
                variant="danger"
                title="Transaksi Ini Telah Dibatalkan"
            >
                <p>Alasan: <strong>{{ transaction.void_reason }}</strong></p>
                <p class="text-[12px] opacity-90 mt-0.5 font-sans tabular-nums">
                    Dibatalkan oleh {{ transaction.voider_name || '-' }} pada {{ formatDateTimeWib(transaction.voided_at) }}. Data tetap tersimpan sebagai arsip namun tidak dihitung ke saldo.
                </p>
            </UiAlert>

            <UiAlert v-if="isPeriodClosed" variant="warning">
                <div class="flex items-center gap-2">
                    <Lock class="w-4 h-4 shrink-0" aria-hidden="true" />
                    <span>Periode transaksi ini sudah ditutup sehingga tidak dapat diubah atau dibatalkan.</span>
                </div>
            </UiAlert>

            <UiAlert
                v-if="transaction.is_transfer && transaction.transfer_pair"
                variant="info"
                title="Transaksi Transfer Antar Akun"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5">
                        <ArrowLeftRight class="w-4 h-4 shrink-0" aria-hidden="true" />
                        <span>
                            Pasangan {{ transaction.transfer_pair.type === 'in' ? 'Kas Masuk di' : 'Kas Keluar dari' }}
                            <strong>{{ transaction.transfer_pair.account_name || 'Akun pasangan' }}</strong>
                            ({{ transaction.transfer_pair.reference_no || `#${transaction.transfer_pair.id}` }}).
                        </span>
                    </span>
                    <Link :href="`/transactions/${transaction.transfer_pair.id}`">
                        <Button variant="secondary" size="xs">
                            Lihat Pasangan
                        </Button>
                    </Link>
                </div>
            </UiAlert>

            <!-- Kartu Ringkasan Utama -->
            <Card class="relative overflow-hidden">
                <DocumentStamp
                    v-if="transaction.status === 'void'"
                    status="void"
                    label="BATAL"
                    position="top-right"
                    size="sm"
                    class="opacity-85"
                />
                <template #header>
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="space-y-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <Badge :variant="transaction.type === 'in' ? 'success' : 'danger'" size="md">
                                    {{ transaction.type === 'in' ? 'Kas Masuk' : 'Kas Keluar' }}
                                </Badge>
                                <span class="inline-flex items-center gap-1 font-sans tabular-nums text-[12px] font-medium text-[var(--text-secondary)]">
                                    <span>{{ transaction.reference_no || `#${transaction.id}` }}</span>
                                    <CopyButton
                                        :text="transaction.reference_no || `#${transaction.id}`"
                                        size="xs"
                                        variant="ghost"
                                        tooltip="Salin nomor bukti"
                                    />
                                </span>
                                <span class="text-[12px] text-[var(--text-muted)]">
                                    · {{ transaction.source === 'ocr' ? 'Pindai Kuitansi' : transaction.source === 'transfer' ? 'Transfer' : 'Input Manual' }}
                                </span>
                                <Badge v-if="transaction.is_transfer" variant="info" size="sm">
                                    <ArrowLeftRight class="w-3 h-3 shrink-0" aria-hidden="true" />
                                    <span>Transfer</span>
                                </Badge>
                            </div>
                            <h2
                                class="text-lg font-semibold"
                                :class="transaction.status === 'void' ? 'line-through text-[var(--text-muted)]' : 'text-[var(--text-primary)]'"
                            >
                                {{ transaction.description }}
                            </h2>
                        </div>

                        <div class="text-right shrink-0">
                            <div class="text-[11.5px] text-[var(--text-muted)]">Nominal</div>
                            <AccountingNumber
                                :value="transaction.type === 'in' ? transaction.amount : -transaction.amount"
                                negative-format="minus"
                                show-sign
                                bold
                                :color-mode="transaction.status === 'void' ? 'none' : transaction.type === 'in' ? 'income' : 'expense'"
                                class="text-2xl"
                                :class="transaction.status === 'void' ? 'line-through !text-[var(--text-muted)]' : ''"
                            />
                        </div>
                    </div>
                </template>

                <template #body>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-[13px]">
                        <div>
                            <dt class="text-[11.5px] text-[var(--text-muted)]">Tanggal Transaksi</dt>
                            <dd class="mt-0.5 font-medium font-sans tabular-nums">{{ formatDateId(transaction.trx_date, 'long') }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11.5px] text-[var(--text-muted)]">Akun Kas / Rekening</dt>
                            <dd class="mt-0.5 font-medium inline-flex items-center gap-2">
                                <span
                                    v-if="transaction.account"
                                    class="w-2 h-2 rounded-full"
                                    :class="transaction.account.type === 'bank' ? 'bg-blue-500' : 'bg-emerald-500'"
                                />
                                {{ transaction.account?.name ?? '-' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[11.5px] text-[var(--text-muted)]">Kategori</dt>
                            <dd class="mt-0.5 font-medium">{{ transaction.category?.name ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11.5px] text-[var(--text-muted)]">Sumber Dana</dt>
                            <dd class="mt-0.5 font-medium inline-flex items-center gap-1.5">
                                <template v-if="transaction.fund_source">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[var(--border-strong)] shrink-0" aria-hidden="true" />
                                    <span>{{ transaction.fund_source.name }}</span>
                                </template>
                                <span v-else class="text-[var(--text-muted)]">-</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[11.5px] text-[var(--text-muted)]">{{ transaction.type === 'out' ? 'Penerima / Toko' : 'Penyetor / Pihak Terkait' }}</dt>
                            <dd class="mt-0.5 font-medium">{{ transaction.counterparty || '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11.5px] text-[var(--text-muted)]">Dicatat Oleh</dt>
                            <dd class="mt-0.5 font-medium">
                                {{ transaction.creator_name || '-' }}
                                <div class="text-[11px] font-normal text-[var(--text-muted)] font-sans tabular-nums">{{ formatDateTimeWib(transaction.created_at) }}</div>
                            </dd>
                        </div>
                    </dl>
                </template>

                <template v-if="canModify" #footer>
                    <div class="w-full flex flex-wrap items-center justify-end gap-2">
                        <Link v-if="!transaction.is_transfer" :href="`/transactions/${transaction.id}/edit`">
                            <Button variant="secondary" size="sm">
                                <template #icon-left>
                                    <Pencil class="w-3.5 h-3.5" aria-hidden="true" />
                                </template>
                                Ubah Transaksi
                            </Button>
                        </Link>
                        <Button variant="danger" size="sm" @click="showVoidModal = true">
                            <template #icon-left>
                                <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
                            </template>
                            {{ transaction.is_transfer ? 'Batalkan Transfer (Kedua Sisi)' : 'Batalkan Transaksi' }}
                        </Button>
                    </div>
                </template>
            </Card>

            <!-- Rincian Item Kuitansi -->
            <Card v-if="ocrBreakdown" data-testid="transaction-ocr-breakdown">
                <template #header>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-[13.5px] font-semibold">Rincian Item Kuitansi</h3>
                        <span v-if="ocrBreakdown.receipt_type" class="text-[12px] text-[var(--text-secondary)]">
                            {{ formatReceiptTypeLabel(ocrBreakdown.receipt_type) }}
                        </span>
                    </div>
                </template>

                <template #body>
                    <div class="space-y-3">
                        <div v-if="ocrBreakdown.items.length > 0" class="overflow-x-auto border border-[var(--border-default)] rounded-[var(--radius-sm)]">
                            <table class="w-full text-[12.5px]">
                                <thead class="text-[11.5px] text-[var(--text-muted)] border-b border-[var(--border-subtle)] bg-[var(--bg-subtle)]/60">
                                    <tr>
                                        <th class="text-left font-medium px-3 py-2">Nama Item</th>
                                        <th class="text-right font-medium px-2 py-2 w-[72px]">Qty</th>
                                        <th class="text-right font-medium px-2 py-2 w-[124px]">Harga Satuan</th>
                                        <th class="text-right font-medium px-3 py-2 w-[128px]">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[var(--border-subtle)]">
                                    <tr v-for="(item, idx) in ocrBreakdown.items" :key="`${item.name}-${idx}`">
                                        <td class="px-3 py-2 text-[var(--text-primary)]">{{ item.name }}</td>
                                        <td class="px-2 py-2 text-right font-sans tabular-nums text-[var(--text-secondary)]">{{ item.qty }}</td>
                                        <td class="px-2 py-2 text-right whitespace-nowrap">
                                            <AccountingNumber v-if="item.unit_price !== null" :value="item.unit_price" class="w-full" />
                                            <span v-else class="text-[var(--text-muted)]">-</span>
                                        </td>
                                        <td class="px-3 py-2 text-right whitespace-nowrap">
                                            <AccountingNumber v-if="item.subtotal !== null" :value="item.subtotal" bold class="w-full" />
                                            <span v-else class="text-[var(--text-muted)]">-</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="max-w-xs ml-auto space-y-1 text-[12.5px]">
                            <div v-if="ocrBreakdown.subtotal !== null" class="flex items-center justify-between gap-4 text-[var(--text-secondary)]">
                                <span>Subtotal</span>
                                <AccountingNumber :value="ocrBreakdown.subtotal" />
                            </div>
                            <div v-if="ocrBreakdown.discount !== null && ocrBreakdown.discount > 0" class="flex items-center justify-between gap-4 text-[var(--in-fg)]">
                                <span>Diskon</span>
                                <AccountingNumber :value="-ocrBreakdown.discount" negative-format="minus" color-mode="income" />
                            </div>
                            <div v-if="ocrBreakdown.tax !== null && ocrBreakdown.tax > 0" class="flex items-center justify-between gap-4 text-[var(--text-secondary)]">
                                <span>Pajak / PPN</span>
                                <span class="font-sans tabular-nums">+{{ formatRupiah(ocrBreakdown.tax) }}</span>
                            </div>
                        </div>
                    </div>
                </template>
            </Card>

            <!-- Lampiran Bukti -->
            <Card>
                <template #header>
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-[13.5px] font-semibold">Lampiran Bukti ({{ transaction.attachments.length }})</h3>
                        <span class="text-[11.5px] text-[var(--text-muted)]">Tersimpan aman dan hanya dapat dibuka oleh pengguna sekolah</span>
                    </div>
                </template>

                <div v-if="transaction.attachments.length === 0" class="py-4 text-center text-[13px] text-[var(--text-muted)]">
                    Tidak ada lampiran bukti pada transaksi ini.
                </div>

                <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div
                        v-for="att in transaction.attachments"
                        :key="att.id"
                        class="border border-[var(--border-default)] rounded-[var(--radius-md)] overflow-hidden bg-[var(--bg-canvas)] flex flex-col"
                    >
                        <button
                            v-if="att.mime.startsWith('image/')"
                            type="button"
                            class="h-44 w-full bg-[var(--bg-subtle)] flex items-center justify-center overflow-hidden hover:opacity-95 transition"
                            aria-label="Perbesar foto bukti"
                            @click="showPhotoLightbox = true"
                        >
                            <img :src="att.url" :alt="att.original_name" class="max-h-full max-w-full object-contain" />
                        </button>
                        <div v-else class="h-24 bg-[var(--bg-subtle)] flex items-center justify-center text-[13px] font-medium text-[var(--text-secondary)]">
                            Dokumen PDF
                        </div>

                        <div class="p-3 flex items-center justify-between gap-2 border-t border-[var(--border-subtle)] text-[12px]">
                            <div class="min-w-0">
                                <div class="font-medium truncate">{{ att.original_name }}</div>
                                <div class="text-[11px] text-[var(--text-muted)] font-sans tabular-nums">{{ formatFileSize(att.size) }}</div>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <Tooltip v-if="att.mime.startsWith('image/')" text="Perbesar foto (Zoom)">
                                    <Button size="icon" variant="ghost" class="!h-7 !w-7" aria-label="Perbesar foto" @click="showPhotoLightbox = true">
                                        <Maximize2 class="w-3.5 h-3.5" aria-hidden="true" />
                                    </Button>
                                </Tooltip>
                                <Tooltip text="Buka di tab baru">
                                    <a :href="att.url" target="_blank" rel="noopener">
                                        <Button size="icon" variant="ghost" class="!h-7 !w-7" aria-label="Buka di tab baru">
                                            <ExternalLink class="w-3.5 h-3.5" aria-hidden="true" />
                                        </Button>
                                    </a>
                                </Tooltip>
                                <Tooltip text="Unduh berkas">
                                    <a :href="att.download_url">
                                        <Button size="icon" variant="ghost" class="!h-7 !w-7" aria-label="Unduh berkas">
                                            <Download class="w-3.5 h-3.5" aria-hidden="true" />
                                        </Button>
                                    </a>
                                </Tooltip>
                                <Tooltip v-if="canModify" text="Hapus lampiran">
                                    <Button
                                        size="icon"
                                        variant="ghost"
                                        class="!h-7 !w-7 text-[var(--danger-fg)] hover:bg-[var(--danger-bg)]"
                                        aria-label="Hapus lampiran"
                                        @click="deletingAttachment = att"
                                    >
                                        <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
                                    </Button>
                                </Tooltip>
                            </div>
                        </div>
                    </div>
                </div>
            </Card>

            <!-- Riwayat Perubahan -->
            <Card>
                <template #header>
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-[13.5px] font-semibold">Riwayat Perubahan</h3>
                        <span class="text-[11.5px] text-[var(--text-muted)]">Catatan permanen, tidak dapat dihapus</span>
                    </div>
                </template>

                <div v-if="auditLogs.length === 0" class="py-4 text-center text-[13px] text-[var(--text-muted)]">
                    Belum ada riwayat perubahan tercatat untuk transaksi ini.
                </div>

                <Timeline v-else :items="timelineItems">
                    <template #footer="{ item }">
                        <AuditDiffViewer
                            v-if="auditMap.get(Number(item.id))?.old_values || auditMap.get(Number(item.id))?.new_values"
                            :before="auditMap.get(Number(item.id))?.old_values ?? null"
                            :after="auditMap.get(Number(item.id))?.new_values ?? null"
                            :field-labels="AUDIT_FIELD_LABELS"
                            :value-formatter="formatAuditValue"
                            :only-changed="Boolean(auditMap.get(Number(item.id))?.old_values)"
                        />
                    </template>
                </Timeline>
            </Card>
        </div>

        <!-- Modal Batalkan Transaksi -->
        <Modal
            :open="showVoidModal"
            title="Batalkan Transaksi"
            description="Transaksi tidak dihapus permanen. Data tetap tampil sebagai arsip dengan status dibatalkan dan tidak dihitung ke saldo."
            size="md"
            @close="showVoidModal = false"
        >
            <form id="void-transaction-form" class="space-y-4" @submit.prevent="submitVoid">
                <UiAlert v-if="transaction.is_transfer" variant="warning">
                    Transaksi ini bagian dari transfer antar akun. Membatalkan transaksi ini akan membatalkan <strong>kedua sisi</strong> (akun asal dan akun tujuan) secara bersamaan.
                </UiAlert>
                <Textarea
                    id="void-reason"
                    v-model="voidForm.void_reason"
                    label="Alasan Pembatalan"
                    required
                    :rows="3"
                    placeholder="Contoh: Salah input nominal, diganti dengan transaksi baru."
                    :error="voidForm.errors.void_reason"
                />

                <UiAlert v-if="voidForm.errors.confirm_negative_cash" variant="warning">
                    <div class="space-y-2">
                        <p>{{ voidForm.errors.confirm_negative_cash }}</p>
                        <Checkbox
                            id="void-confirm-negative"
                            v-model="voidForm.confirm_negative_cash"
                            label="Saya mengerti saldo Kas Tunai menjadi negatif"
                        />
                    </div>
                </UiAlert>
            </form>

            <template #footer>
                <Button variant="secondary" @click="showVoidModal = false">Batal</Button>
                <Button type="submit" form="void-transaction-form" variant="danger" :loading="voidForm.processing">
                    Ya, Batalkan Transaksi
                </Button>
            </template>
        </Modal>

        <Modal
            :open="showPhotoLightbox"
            :title="`Pratinjau Bukti · ${transaction.reference_no || `#${transaction.id}`}`"
            size="xl"
            @close="showPhotoLightbox = false"
        >
            <ReceiptPhotoViewer :attachments="imageAttachments" />
            <template #footer>
                <Button variant="secondary" @click="showPhotoLightbox = false">Tutup</Button>
            </template>
        </Modal>

        <AlertDialog
            :open="deletingAttachment !== null"
            title="Hapus Lampiran Bukti?"
            :description="deletingAttachment ? `Lampiran &quot;${deletingAttachment.original_name}&quot; akan dihapus dari transaksi ini.` : ''"
            confirm-label="Ya, Hapus"
            @cancel="deletingAttachment = null"
            @confirm="confirmDeleteAttachment"
        />
    </AppLayout>
</template>
