<script setup lang="ts">
import AppIcon from '@/components/AppIcon.vue';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface PeriodRow {
    period: string;
    label: string;
    status: 'open' | 'closed';
    posted_count: number;
    void_count: number;
    closed_by_name: string | null;
    closed_at: string | null;
    reopen_reason: string | null;
    reopened_by_name: string | null;
    reopened_at: string | null;
}

const props = defineProps<{
    year: number;
    periods: PeriodRow[];
}>();

const reopening = ref<PeriodRow | null>(null);
const reopenForm = useForm({
    period: '',
    reopen_reason: '',
});

function changeYear(delta: number) {
    router.get('/pengaturan/periode', { year: props.year + delta }, { preserveScroll: true });
}

function closePeriod(row: PeriodRow) {
    if (!confirm(`Tutup periode ${row.label} (${row.period})? Setelah ditutup, tambah/ubah/void transaksi pada periode ini akan ditolak (BR-04).`)) {
        return;
    }
    router.post(route('settings.periods.close'), { period: row.period }, { preserveScroll: true });
}

function openReopenModal(row: PeriodRow) {
    reopening.value = row;
    reopenForm.period = row.period;
    reopenForm.reopen_reason = '';
    reopenForm.clearErrors();
}

function submitReopen() {
    reopenForm.post(route('settings.periods.reopen'), {
        preserveScroll: true,
        onSuccess: () => {
            reopening.value = null;
            reopenForm.reset();
        },
    });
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
</script>

<template>
    <Head :title="`Tutup Periode ${year} — Pengaturan`" />

    <SettingsLayout title="Pengaturan · Tutup Periode" active-tab="periods">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold">Tutup &amp; Buka Kembali Periode (FR-AUD-01, FR-AUD-02)</h2>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">
                        Periode yang ditutup menolak tambah, ubah, dan void transaksi (BR-04). Membuka kembali wajib disertai alasan dan tercatat di audit log.
                    </p>
                </div>

                <div class="inline-flex items-center rounded-md border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden text-[13px]">
                    <button type="button" class="px-3 h-[32px] hover:bg-[var(--bg-hover)] border-r border-[var(--border-default)]" @click="changeYear(-1)" aria-label="Tahun sebelumnya">‹</button>
                    <span class="px-4 font-semibold tabular-nums">{{ year }}</span>
                    <button type="button" class="px-3 h-[32px] hover:bg-[var(--bg-hover)] border-l border-[var(--border-default)]" @click="changeYear(1)" aria-label="Tahun berikutnya">›</button>
                </div>
            </div>

            <div class="border border-[var(--border-default)] rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="attio-grid">
                        <thead>
                            <tr>
                                <th class="w-[160px]">Periode</th>
                                <th class="w-[130px]">Status</th>
                                <th class="w-[160px]">Transaksi</th>
                                <th>Riwayat Tutup / Buka</th>
                                <th class="w-[160px] text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in periods" :key="row.period">
                                <td class="font-medium">
                                    {{ row.label }}
                                    <span class="block font-mono text-[11px] text-[var(--text-muted)]">{{ row.period }}</span>
                                </td>
                                <td>
                                    <span
                                        class="inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[11.5px] font-semibold"
                                        :class="row.status === 'closed'
                                            ? 'border-[var(--warn-border)] bg-[var(--warn-bg)] text-[var(--warn-fg)]'
                                            : 'border-[var(--in-border)] bg-[var(--in-bg)] text-[var(--in-fg)]'"
                                    >
                                        <AppIcon v-if="row.status === 'closed'" name="lock" :size="12" />
                                        {{ row.status === 'closed' ? 'Tertutup' : 'Terbuka' }}
                                    </span>
                                </td>
                                <td class="tabular-nums text-[12.5px]">
                                    {{ row.posted_count }} aktif
                                    <span v-if="row.void_count > 0" class="text-[var(--text-muted)]">· {{ row.void_count }} batal</span>
                                </td>
                                <td class="text-[12px] text-[var(--text-secondary)]">
                                    <div v-if="row.status === 'closed' && row.closed_at">
                                        Ditutup oleh <strong>{{ row.closed_by_name || '—' }}</strong> pada {{ formatDateTimeWib(row.closed_at) }}
                                    </div>
                                    <div v-else-if="row.reopened_at">
                                        Dibuka kembali oleh <strong>{{ row.reopened_by_name || '—' }}</strong> ({{ formatDateTimeWib(row.reopened_at) }}):
                                        <em>"{{ row.reopen_reason }}"</em>
                                    </div>
                                    <span v-else class="text-[var(--text-muted)]">—</span>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <button
                                        v-if="row.status === 'open'"
                                        type="button"
                                        class="attio-btn-secondary min-h-[28px] py-0.5 px-2.5 text-[12px]"
                                        @click="closePeriod(row)"
                                    >
                                        Tutup Periode
                                    </button>
                                    <button
                                        v-else
                                        type="button"
                                        class="attio-btn-secondary min-h-[28px] py-0.5 px-2.5 text-[12px] text-[var(--warn-fg)]"
                                        @click="openReopenModal(row)"
                                    >
                                        Buka Kembali
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Modal Buka Kembali Periode (FR-AUD-02) -->
            <div v-if="reopening" class="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4" role="dialog" aria-modal="true">
                <form class="w-full max-w-md rounded-xl border border-[var(--border-default)] bg-[var(--bg-surface)] p-5 space-y-4 shadow-xl" @submit.prevent="submitReopen">
                    <div>
                        <h3 class="text-base font-semibold">Buka Kembali Periode {{ reopening.label }}</h3>
                        <p class="text-[12.5px] text-[var(--text-secondary)] mt-0.5">
                            Alasan wajib diisi dan akan dicatat permanen di riwayat audit (FR-AUD-02).
                        </p>
                    </div>
                    <div>
                        <label for="reopen-reason" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Alasan Pembukaan Kembali *</label>
                        <textarea
                            id="reopen-reason"
                            v-model="reopenForm.reopen_reason"
                            rows="3"
                            required
                            minlength="3"
                            placeholder="Contoh: Ada kuitansi pembelian ATK yang tertinggal saat tutup buku."
                            class="attio-input"
                        />
                        <p v-if="reopenForm.errors.reopen_reason" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ reopenForm.errors.reopen_reason }}</p>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" class="attio-btn-secondary" @click="reopening = null">Batal</button>
                        <button type="submit" :disabled="reopenForm.processing" class="attio-btn-primary">Buka Kembali</button>
                    </div>
                </form>
            </div>
        </div>
    </SettingsLayout>
</template>
