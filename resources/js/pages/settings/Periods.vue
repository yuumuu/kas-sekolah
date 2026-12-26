<script setup lang="ts">
import PeriodClosedCelebration from '@/components/feedback/PeriodClosedCelebration.vue';
import {
    AlertDialog,
    Badge,
    Button,
    DataTable,
    Modal,
    Textarea,
    type DataTableColumn,
} from '@/components/ui/kit';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Lock } from 'lucide-vue-next';
import { computed, ref } from 'vue';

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

const columns: DataTableColumn[] = [
    { key: 'label', label: 'Periode', width: '160px' },
    { key: 'status', label: 'Status', width: '130px' },
    { key: 'posted_count', label: 'Transaksi', width: '160px' },
    { key: 'history', label: 'Riwayat Tutup / Buka' },
    { key: 'actions', label: 'Aksi', width: '160px', align: 'right' },
];

const tableRows = computed(() => props.periods as unknown as Record<string, unknown>[]);
const asPeriod = (row: Record<string, unknown>) => row as unknown as PeriodRow;

const closingPeriod = ref<PeriodRow | null>(null);
const recentlyClosed = ref<{ label: string; period: string } | null>(null);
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
    const { period, label } = closingPeriod.value;
    closingPeriod.value = null;
    router.post(
        route('settings.periods.close'),
        { period },
        {
            preserveScroll: true,
            onSuccess: () => {
                recentlyClosed.value = { label, period };
            },
        },
    );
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
    if (!iso) return '-';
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
    <Head :title="`Tutup Periode ${year} · Pengaturan`" />

    <SettingsLayout title="Pengaturan · Tutup Periode" active-tab="periods">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold">Tutup &amp; Buka Kembali Periode</h2>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">
                        Periode yang ditutup menolak tambah, ubah, dan pembatalan transaksi. Membuka kembali wajib disertai alasan dan tercatat di riwayat aktivitas.
                    </p>
                </div>

                <div class="inline-flex items-center rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden text-[13px]">
                    <Button
                        size="xs"
                        variant="ghost"
                        class="!h-[32px] !px-2.5 !rounded-none border-r border-[var(--border-default)]"
                        aria-label="Tahun sebelumnya"
                        @click="changeYear(-1)"
                    >
                        <ChevronLeft class="w-4 h-4" aria-hidden="true" />
                    </Button>
                    <span class="px-4 font-sans font-semibold tabular-nums">{{ year }}</span>
                    <Button
                        size="xs"
                        variant="ghost"
                        class="!h-[32px] !px-2.5 !rounded-none border-l border-[var(--border-default)]"
                        aria-label="Tahun berikutnya"
                        @click="changeYear(1)"
                    >
                        <ChevronRight class="w-4 h-4" aria-hidden="true" />
                    </Button>
                </div>
            </div>

            <PeriodClosedCelebration
                v-if="recentlyClosed"
                :period-label="recentlyClosed.label"
                :period-code="recentlyClosed.period"
                @dismiss="recentlyClosed = null"
            />

            <DataTable
                :columns="columns"
                :rows="tableRows"
                row-key="period"
                client-side
                :searchable="false"
                empty-title="Belum ada periode"
                empty-description="Tidak ada data periode untuk tahun ini."
            >
                <template #cell-label="{ row }">
                    <div class="font-medium">
                        {{ asPeriod(row).label }}
                        <span class="block font-sans tabular-nums text-[11px] text-[var(--text-muted)]">{{ asPeriod(row).period }}</span>
                    </div>
                </template>

                <template #cell-status="{ row }">
                    <Badge v-if="asPeriod(row).status === 'closed'" variant="warning" size="sm">
                        <span class="inline-flex items-center gap-1">
                            <Lock class="w-3 h-3 shrink-0" aria-hidden="true" />
                            Tertutup
                        </span>
                    </Badge>
                    <Badge v-else variant="success" size="sm" dot>
                        Terbuka
                    </Badge>
                </template>

                <template #cell-posted_count="{ row }">
                    <span class="font-sans tabular-nums text-[12.5px]">
                        {{ asPeriod(row).posted_count }} aktif
                        <span v-if="asPeriod(row).void_count > 0" class="text-[var(--text-muted)]">· {{ asPeriod(row).void_count }} batal</span>
                    </span>
                </template>

                <template #cell-history="{ row }">
                    <div class="text-[12px] text-[var(--text-secondary)]">
                        <div v-if="asPeriod(row).status === 'closed' && asPeriod(row).closed_at">
                            Ditutup oleh <strong>{{ asPeriod(row).closed_by_name || '-' }}</strong> pada
                            <span class="font-sans tabular-nums">{{ formatDateTimeWib(asPeriod(row).closed_at) }}</span>
                        </div>
                        <div v-else-if="asPeriod(row).reopened_at">
                            Dibuka kembali oleh <strong>{{ asPeriod(row).reopened_by_name || '-' }}</strong>
                            (<span class="font-sans tabular-nums">{{ formatDateTimeWib(asPeriod(row).reopened_at) }}</span>):
                            <em>"{{ asPeriod(row).reopen_reason }}"</em>
                        </div>
                        <span v-else class="text-[var(--text-muted)]">-</span>
                    </div>
                </template>

                <template #cell-actions="{ row }">
                    <div class="whitespace-nowrap">
                        <Button
                            v-if="asPeriod(row).status === 'open'"
                            size="xs"
                            variant="secondary"
                            @click="closingPeriod = asPeriod(row)"
                        >
                            Tutup Periode
                        </Button>
                        <Button
                            v-else
                            size="xs"
                            variant="outline"
                            class="text-[var(--warn-fg)] border-[var(--warn-border)] hover:bg-[var(--warn-bg)]"
                            @click="openReopenModal(asPeriod(row))"
                        >
                            Buka Kembali
                        </Button>
                    </div>
                </template>
            </DataTable>

            <!-- Modal Buka Kembali Periode (FR-AUD-02) -->
            <Modal
                :open="reopening !== null"
                :title="reopening ? `Buka Kembali Periode ${reopening.label}` : 'Buka Kembali Periode'"
                description="Alasan wajib diisi dan akan dicatat permanen di riwayat aktivitas."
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
                :description="closingPeriod ? `Tutup periode ${closingPeriod.label} (${closingPeriod.period})? Setelah ditutup, tambah, ubah, dan pembatalan transaksi pada periode ini akan ditolak.` : ''"
                confirm-label="Ya, Tutup Periode"
                @cancel="closingPeriod = null"
                @confirm="confirmClosePeriod"
            />
        </div>
    </SettingsLayout>
</template>
