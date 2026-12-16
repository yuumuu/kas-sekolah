<script setup lang="ts">
import {
    AlertDialog,
    Badge,
    Button,
    Modal,
    Textarea,
} from '@/components/ui/kit';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Lock } from 'lucide-vue-next';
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

const closingPeriod = ref<PeriodRow | null>(null);
const reopening = ref<PeriodRow | null>(null);
const reopenForm = useForm({
    period: '',
    reopen_reason: '',
});

function changeYear(delta: number) {
    router.get('/pengaturan/periode', { year: props.year + delta }, { preserveScroll: true });
}

function confirmClosePeriod() {
    if (!closingPeriod.value) return;
    const period = closingPeriod.value.period;
    closingPeriod.value = null;
    router.post(route('settings.periods.close'), { period }, { preserveScroll: true });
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

                <div class="inline-flex items-center rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden text-[13px]">
                    <button
                        type="button"
                        class="px-2.5 h-[32px] grid place-items-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] border-r border-[var(--border-default)] transition"
                        aria-label="Tahun sebelumnya"
                        @click="changeYear(-1)"
                    >
                        <ChevronLeft class="w-4 h-4" aria-hidden="true" />
                    </button>
                    <span class="px-4 font-sans font-semibold tabular-nums">{{ year }}</span>
                    <button
                        type="button"
                        class="px-2.5 h-[32px] grid place-items-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] border-l border-[var(--border-default)] transition"
                        aria-label="Tahun berikutnya"
                        @click="changeYear(1)"
                    >
                        <ChevronRight class="w-4 h-4" aria-hidden="true" />
                    </button>
                </div>
            </div>

            <div class="border border-[var(--border-default)] rounded-[var(--radius-lg)] overflow-hidden">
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
                                    <span class="block font-sans tabular-nums text-[11px] text-[var(--text-muted)]">{{ row.period }}</span>
                                </td>
                                <td>
                                    <Badge :variant="row.status === 'closed' ? 'warning' : 'success'" size="sm">
                                        <span class="inline-flex items-center gap-1">
                                            <Lock v-if="row.status === 'closed'" class="w-3 h-3 shrink-0" aria-hidden="true" />
                                            {{ row.status === 'closed' ? 'Tertutup' : 'Terbuka' }}
                                        </span>
                                    </Badge>
                                </td>
                                <td class="font-sans tabular-nums text-[12.5px]">
                                    {{ row.posted_count }} aktif
                                    <span v-if="row.void_count > 0" class="text-[var(--text-muted)]">· {{ row.void_count }} batal</span>
                                </td>
                                <td class="text-[12px] text-[var(--text-secondary)]">
                                    <div v-if="row.status === 'closed' && row.closed_at">
                                        Ditutup oleh <strong>{{ row.closed_by_name || '—' }}</strong> pada <span class="font-sans tabular-nums">{{ formatDateTimeWib(row.closed_at) }}</span>
                                    </div>
                                    <div v-else-if="row.reopened_at">
                                        Dibuka kembali oleh <strong>{{ row.reopened_by_name || '—' }}</strong> (<span class="font-sans tabular-nums">{{ formatDateTimeWib(row.reopened_at) }}</span>):
                                        <em>"{{ row.reopen_reason }}"</em>
                                    </div>
                                    <span v-else class="text-[var(--text-muted)]">—</span>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <Button
                                        v-if="row.status === 'open'"
                                        size="xs"
                                        variant="secondary"
                                        @click="closingPeriod = row"
                                    >
                                        Tutup Periode
                                    </Button>
                                    <Button
                                        v-else
                                        size="xs"
                                        variant="outline"
                                        class="text-[var(--warn-fg)] border-[var(--warn-border)] hover:bg-[var(--warn-bg)]"
                                        @click="openReopenModal(row)"
                                    >
                                        Buka Kembali
                                    </Button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Modal Buka Kembali Periode (FR-AUD-02) -->
            <Modal
                :open="reopening !== null"
                :title="reopening ? `Buka Kembali Periode ${reopening.label}` : 'Buka Kembali Periode'"
                description="Alasan wajib diisi dan akan dicatat permanen di riwayat audit (FR-AUD-02)."
                size="sm"
                @close="reopening = null"
            >
                <form id="reopen-period-form" class="space-y-4" @submit.prevent="submitReopen">
                    <Textarea
                        id="reopen-reason"
                        v-model="reopenForm.reopen_reason"
                        label="Alasan Pembukaan Kembali"
                        :rows="3"
                        required
                        auto-resize
                        placeholder="Contoh: Ada kuitansi pembelian ATK yang tertinggal saat tutup buku."
                        :error="reopenForm.errors.reopen_reason"
                    />
                </form>

                <template #footer>
                    <Button variant="secondary" @click="reopening = null">Batal</Button>
                    <Button type="submit" form="reopen-period-form" variant="primary" :loading="reopenForm.processing">
                        Buka Kembali
                    </Button>
                </template>
            </Modal>

            <AlertDialog
                :open="closingPeriod !== null"
                variant="warning"
                title="Tutup Periode?"
                :description="closingPeriod ? `Tutup periode ${closingPeriod.label} (${closingPeriod.period})? Setelah ditutup, tambah, ubah, dan void transaksi pada periode ini akan ditolak (BR-04).` : ''"
                confirm-label="Ya, Tutup Periode"
                @cancel="closingPeriod = null"
                @confirm="confirmClosePeriod"
            />
        </div>
    </SettingsLayout>
</template>
