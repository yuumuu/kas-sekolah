<script setup lang="ts">
import AppIcon from '@/components/AppIcon.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AttachmentItem, SharedData, TransactionSource, TransactionStatus, TransactionType } from '@/types';
import { formatDateId, formatRupiah } from '@/utils/format';
import { formatFileSize, getFundSourcePillClass } from '@/utils/transactionRules';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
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
}>();

const page = usePage<SharedData>();
const isBendahara = computed(() => page.props.auth.user?.role === 'bendahara');
const canModify = computed(() => isBendahara.value && props.transaction.status === 'posted' && !props.isPeriodClosed);

const showVoidModal = ref(false);
const voidForm = useForm({
    void_reason: '',
    confirm_negative_cash: false,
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

function deleteAttachment(att: AttachmentItem) {
    if (!confirm(`Hapus lampiran "${att.original_name}"?`)) return;
    router.delete(route('attachments.destroy', { attachment: att.id }), { preserveScroll: true });
}

function formatDateTimeWib(iso: string | null): string {
    if (!iso) return '—';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return iso;
    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        timeZone: 'Asia/Jakarta',
    }).format(d) + ' WIB';
}

function actionLabel(action: string): string {
    if (action === 'transaction.created') return 'Dibuat';
    if (action === 'transaction.updated') return 'Diubah';
    if (action === 'transaction.voided') return 'Dibatalkan (Void)';
    return action;
}
</script>

<template>
    <Head :title="`Detail Transaksi #${transaction.id} — Buku Kas Sekolah`" />

    <AppLayout :title="`Detail Transaksi ${transaction.reference_no || `#${transaction.id}`}`" icon="ledger">
        <template #header-actions>
            <Link href="/buku-kas" class="attio-btn-secondary min-h-[28px] py-0.5 px-2.5 text-[12px]">
                ← Buku Kas
            </Link>
        </template>

        <div class="max-w-4xl mx-auto p-4 md:p-6 space-y-5">
            <!-- Status Banner bila void atau periode tertutup -->
            <div
                v-if="transaction.status === 'void'"
                class="rounded-lg border border-[var(--danger-border)] bg-[var(--danger-bg)] px-4 py-3 text-[13px] text-[var(--danger-fg)] space-y-1"
            >
                <div class="font-semibold">Transaksi Ini Telah Dibatalkan (Void — BR-05)</div>
                <p>Alasan: <strong>{{ transaction.void_reason }}</strong></p>
                <p class="text-[12px] opacity-90">
                    Dibatalkan oleh {{ transaction.voider_name || '—' }} pada {{ formatDateTimeWib(transaction.voided_at) }}. Data tetap tersimpan namun tidak dihitung ke saldo.
                </p>
            </div>

            <div
                v-if="isPeriodClosed"
                class="flex items-start gap-2.5 rounded-lg border border-[var(--warn-border)] bg-[var(--warn-bg)] px-4 py-3 text-[13px] text-[var(--warn-fg)]"
            >
                <AppIcon name="lock" :size="18" class="shrink-0 mt-0.5" />
                <span>Periode transaksi ini sudah ditutup sehingga tidak dapat diubah atau dibatalkan (BR-04).</span>
            </div>

            <!-- Kartu Ringkasan Utama -->
            <section class="border border-[var(--border-default)] rounded-xl bg-[var(--bg-surface)] overflow-hidden">
                <div class="p-4 md:p-5 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)] flex flex-wrap items-start justify-between gap-4">
                    <div class="space-y-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11.5px] font-semibold"
                                :class="transaction.type === 'in'
                                    ? 'border-[var(--in-border)] bg-[var(--in-bg)] text-[var(--in-fg)]'
                                    : 'border-[var(--out-border)] bg-[var(--out-bg)] text-[var(--out-fg)]'"
                            >
                                {{ transaction.type === 'in' ? 'Kas Masuk' : 'Kas Keluar' }}
                            </span>
                            <span class="font-mono text-[12px] text-[var(--text-secondary)]">
                                {{ transaction.reference_no || `#${transaction.id}` }}
                            </span>
                            <span class="inline-flex items-center rounded border border-[var(--border-default)] bg-[var(--bg-surface)] px-1.5 py-0.5 text-[11px] font-medium text-[var(--text-muted)]">
                                Sumber: {{ transaction.source === 'ocr' ? 'OCR' : 'Manual' }}
                            </span>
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
                        <div
                            class="text-2xl font-semibold tabular-nums"
                            :class="transaction.status === 'void'
                                ? 'line-through text-[var(--text-muted)]'
                                : transaction.type === 'in' ? 'text-[var(--in-fg)]' : 'text-[var(--out-fg)]'"
                        >
                            {{ transaction.type === 'in' ? '+' : '-' }}{{ formatRupiah(transaction.amount) }}
                        </div>
                    </div>
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 divide-y sm:divide-y-0 sm:gap-px bg-[var(--border-subtle)] text-[13px]">
                    <div class="bg-[var(--bg-surface)] p-4">
                        <dt class="text-[11.5px] text-[var(--text-muted)]">Tanggal Transaksi</dt>
                        <dd class="mt-0.5 font-medium tabular-nums">{{ formatDateId(transaction.trx_date, 'long') }}</dd>
                    </div>
                    <div class="bg-[var(--bg-surface)] p-4">
                        <dt class="text-[11.5px] text-[var(--text-muted)]">Akun Kas / Rekening</dt>
                        <dd class="mt-0.5 font-medium inline-flex items-center gap-2">
                            <span
                                v-if="transaction.account"
                                class="w-2 h-2 rounded-full"
                                :class="transaction.account.type === 'bank' ? 'bg-blue-500' : 'bg-emerald-500'"
                            />
                            {{ transaction.account?.name ?? '—' }}
                        </dd>
                    </div>
                    <div class="bg-[var(--bg-surface)] p-4">
                        <dt class="text-[11.5px] text-[var(--text-muted)]">Kategori</dt>
                        <dd class="mt-0.5 font-medium">{{ transaction.category?.name ?? '—' }}</dd>
                    </div>
                    <div class="bg-[var(--bg-surface)] p-4">
                        <dt class="text-[11.5px] text-[var(--text-muted)]">Sumber Dana</dt>
                        <dd class="mt-1">
                            <span
                                v-if="transaction.fund_source"
                                class="inline-flex items-center rounded-md border px-2 py-0.5 text-[12px] font-medium"
                                :class="getFundSourcePillClass(transaction.fund_source.name)"
                            >
                                {{ transaction.fund_source.name }}
                            </span>
                        </dd>
                    </div>
                    <div class="bg-[var(--bg-surface)] p-4">
                        <dt class="text-[11.5px] text-[var(--text-muted)]">{{ transaction.type === 'out' ? 'Penerima / Toko' : 'Penyetor / Pihak Terkait' }}</dt>
                        <dd class="mt-0.5 font-medium">{{ transaction.counterparty || '—' }}</dd>
                    </div>
                    <div class="bg-[var(--bg-surface)] p-4">
                        <dt class="text-[11.5px] text-[var(--text-muted)]">Dicatat Oleh</dt>
                        <dd class="mt-0.5 font-medium">
                            {{ transaction.creator_name || '—' }}
                            <div class="text-[11px] font-normal text-[var(--text-muted)]">{{ formatDateTimeWib(transaction.created_at) }}</div>
                        </dd>
                    </div>
                </dl>

                <div v-if="canModify" class="flex flex-wrap items-center justify-end gap-2 px-4 py-3 border-t border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                    <Link :href="`/transactions/${transaction.id}/edit`" class="attio-btn-secondary">
                        Ubah Transaksi
                    </Link>
                    <button
                        type="button"
                        class="attio-btn-secondary text-[var(--danger-fg)] border-[var(--danger-border)] hover:bg-[var(--danger-bg)]"
                        @click="showVoidModal = true"
                    >
                        Batalkan (Void)
                    </button>
                </div>
            </section>

            <!-- Lampiran Bukti -->
            <section class="border border-[var(--border-default)] rounded-xl bg-[var(--bg-surface)] overflow-hidden">
                <div class="px-4 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)] flex items-center justify-between">
                    <h3 class="text-[13.5px] font-semibold">Lampiran Bukti ({{ transaction.attachments.length }})</h3>
                    <span class="text-[11.5px] text-[var(--text-muted)]">Disimpan privat &amp; terotorisasi (BR-09)</span>
                </div>

                <div v-if="transaction.attachments.length === 0" class="p-6 text-center text-[13px] text-[var(--text-muted)]">
                    Tidak ada lampiran bukti pada transaksi ini.
                </div>

                <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-4">
                    <div
                        v-for="att in transaction.attachments"
                        :key="att.id"
                        class="border border-[var(--border-default)] rounded-lg overflow-hidden bg-[var(--bg-canvas)] flex flex-col"
                    >
                        <div v-if="att.mime.startsWith('image/')" class="h-44 bg-[var(--bg-subtle)] flex items-center justify-center overflow-hidden">
                            <img :src="att.url" :alt="att.original_name" class="max-h-full max-w-full object-contain" />
                        </div>
                        <div v-else class="h-24 bg-[var(--bg-subtle)] flex items-center justify-center text-[13px] font-medium text-[var(--text-secondary)]">
                            Dokumen PDF
                        </div>

                        <div class="p-3 flex items-center justify-between gap-2 border-t border-[var(--border-subtle)] text-[12px]">
                            <div class="min-w-0">
                                <div class="font-medium truncate">{{ att.original_name }}</div>
                                <div class="text-[11px] text-[var(--text-muted)] tabular-nums">{{ formatFileSize(att.size) }}</div>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <a :href="att.url" target="_blank" rel="noopener" class="attio-btn-secondary min-h-[28px] py-0.5 px-2 text-[11.5px]">Lihat</a>
                                <a :href="att.download_url" class="attio-btn-secondary min-h-[28px] py-0.5 px-2 text-[11.5px]">Unduh</a>
                                <button
                                    v-if="canModify"
                                    type="button"
                                    class="attio-btn-secondary min-h-[28px] py-0.5 px-2 text-[11.5px] text-[var(--danger-fg)]"
                                    @click="deleteAttachment(att)"
                                >
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Riwayat Perubahan / Audit Log (FR-LED-06) -->
            <section class="border border-[var(--border-default)] rounded-xl bg-[var(--bg-surface)] overflow-hidden">
                <div class="px-4 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)] flex items-center justify-between">
                    <h3 class="text-[13.5px] font-semibold">Riwayat Perubahan (FR-LED-06)</h3>
                    <span class="text-[11.5px] text-[var(--text-muted)]">Append-only audit trail</span>
                </div>

                <div v-if="auditLogs.length === 0" class="p-6 text-center text-[13px] text-[var(--text-muted)]">
                    Belum ada riwayat perubahan tercatat untuk transaksi ini.
                </div>

                <div v-else class="divide-y divide-[var(--border-subtle)]">
                    <div v-for="entry in auditLogs" :key="entry.id" class="p-4 text-[12.5px] space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-semibold text-[var(--text-primary)]">{{ actionLabel(entry.action) }}</span>
                            <span class="text-[11.5px] text-[var(--text-muted)] tabular-nums">
                                {{ entry.actor_name }} · {{ formatDateTimeWib(entry.created_at) }}
                            </span>
                        </div>

                        <div v-if="entry.old_values || entry.new_values" class="grid grid-cols-1 md:grid-cols-2 gap-2 text-[11.5px] font-mono">
                            <div v-if="entry.old_values" class="rounded border border-[var(--border-default)] bg-[var(--bg-subtle)] p-2 overflow-x-auto">
                                <div class="text-[10.5px] font-sans font-semibold text-[var(--text-muted)] mb-1">Nilai Lama</div>
                                <pre class="whitespace-pre-wrap break-all">{{ JSON.stringify(entry.old_values, null, 2) }}</pre>
                            </div>
                            <div v-if="entry.new_values" class="rounded border border-[var(--border-default)] bg-[var(--bg-subtle)] p-2 overflow-x-auto">
                                <div class="text-[10.5px] font-sans font-semibold text-[var(--text-muted)] mb-1">Nilai Baru</div>
                                <pre class="whitespace-pre-wrap break-all">{{ JSON.stringify(entry.new_values, null, 2) }}</pre>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- Modal Void (FR-TRX-04, BR-05) -->
        <div
            v-if="showVoidModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="void-modal-title"
        >
            <form class="w-full max-w-md rounded-xl border border-[var(--border-default)] bg-[var(--bg-surface)] p-5 space-y-4 shadow-xl" @submit.prevent="submitVoid">
                <div>
                    <h3 id="void-modal-title" class="text-base font-semibold">Batalkan Transaksi (Void)</h3>
                    <p class="text-[12.5px] text-[var(--text-secondary)] mt-0.5">
                        Transaksi tidak dihapus permanen (BR-05). Data tetap tampil dengan status batal dan tidak dihitung ke saldo.
                    </p>
                </div>

                <div>
                    <label for="void-reason" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Alasan Pembatalan *</label>
                    <textarea
                        id="void-reason"
                        v-model="voidForm.void_reason"
                        rows="3"
                        required
                        minlength="3"
                        placeholder="Contoh: Salah input nominal, diganti dengan transaksi baru."
                        class="attio-input"
                    />
                    <p v-if="voidForm.errors.void_reason" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ voidForm.errors.void_reason }}</p>
                </div>

                <div
                    v-if="voidForm.errors.confirm_negative_cash"
                    class="rounded-md border border-[var(--warn-border)] bg-[var(--warn-bg)] p-3 space-y-2 text-[12px] text-[var(--warn-fg)]"
                >
                    <p>{{ voidForm.errors.confirm_negative_cash }}</p>
                    <label class="flex items-center gap-2 font-medium cursor-pointer">
                        <input v-model="voidForm.confirm_negative_cash" type="checkbox" class="accent-[#266df0]" />
                        <span>Saya mengerti saldo Kas Tunai menjadi negatif</span>
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" class="attio-btn-secondary" @click="showVoidModal = false">Batal</button>
                    <button
                        type="submit"
                        :disabled="voidForm.processing"
                        class="attio-btn-primary !bg-rose-600 hover:!bg-rose-700"
                    >
                        {{ voidForm.processing ? 'Memproses…' : 'Konfirmasi Void' }}
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
