<script setup lang="ts">
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import type { AppSettings } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    setting: AppSettings & { id: number };
    ocrExecutionMode: string;
    ocrDriver: string;
    geminiModel: string;
}>();

const form = useForm({
    receipt_required_threshold: props.setting.receipt_required_threshold,
    max_upload_size_mb: props.setting.max_upload_size_mb,
    max_scan_photos: props.setting.max_scan_photos,
    cash_negative_policy: props.setting.cash_negative_policy,
    allow_future_transaction_date: props.setting.allow_future_transaction_date,
    ocr_enabled: props.setting.ocr_enabled,
    ocr_draft_retention_days: props.setting.ocr_draft_retention_days,
});

function submit() {
    form.put(route('settings.general.update'));
}
</script>

<template>
    <Head title="Pengaturan Umum — Pengaturan" />

    <SettingsLayout title="Pengaturan · Umum" active-tab="general">
        <form @submit.prevent="submit" class="max-w-2xl space-y-5">
            <div>
                <h2 class="text-base font-semibold">Pengaturan Umum (FR-MST-04)</h2>
                <p class="text-[12.5px] text-[var(--text-secondary)]">
                    Aturan validasi transaksi, kebijakan saldo kas tunai negatif, dan sakelar layanan OCR.
                </p>
            </div>

            <div class="rounded-lg border border-[var(--border-default)] bg-[var(--bg-surface)] p-5 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="threshold" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">
                            Ambang Bukti Wajib Kas Keluar (Rp)
                        </label>
                        <input id="threshold" v-model.number="form.receipt_required_threshold" type="number" min="0" step="1000" class="attio-input tabular-nums" />
                        <p class="mt-1 text-[11.5px] text-[var(--text-muted)]">Isi 0 untuk menonaktifkan syarat wajib bukti (BR-13).</p>
                    </div>
                    <div>
                        <label for="neg-policy" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">
                            Kebijakan Saldo Kas Tunai Negatif (BR-06)
                        </label>
                        <select id="neg-policy" v-model="form.cash_negative_policy" class="attio-input">
                            <option value="warn">Peringatan &amp; Konfirmasi (Default)</option>
                            <option value="block">Blokir Simpan</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="max-size" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Maks. Ukuran Berkas (MB)</label>
                        <input id="max-size" v-model.number="form.max_upload_size_mb" type="number" min="1" max="20" class="attio-input tabular-nums" />
                    </div>
                    <div>
                        <label for="max-photos" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Maks. Foto per Scan</label>
                        <input id="max-photos" v-model.number="form.max_scan_photos" type="number" min="1" max="5" class="attio-input tabular-nums" />
                    </div>
                    <div>
                        <label for="retention" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Retensi Draf OCR (Hari)</label>
                        <input id="retention" v-model.number="form.ocr_draft_retention_days" type="number" min="1" max="90" class="attio-input tabular-nums" />
                    </div>
                </div>

                <div class="space-y-3 pt-2 border-t border-[var(--border-subtle)]">
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input v-model="form.allow_future_transaction_date" type="checkbox" class="mt-0.5 accent-[#266df0]" />
                        <span>
                            <span class="block text-[13px] font-medium">Izinkan tanggal transaksi di masa depan (BR-08)</span>
                            <span class="block text-[11.5px] text-[var(--text-muted)]">Bawaan nonaktif untuk mencegah kesalahan pencatatan.</span>
                        </span>
                    </label>

                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input v-model="form.ocr_enabled" type="checkbox" class="mt-0.5 accent-[#266df0]" />
                        <span>
                            <span class="block text-[13px] font-medium">Aktifkan pengiriman gambar kuitansi ke layanan OCR cloud (FR-OCR-15)</span>
                            <span class="block text-[11.5px] text-[var(--text-muted)]">
                                Aktifkan hanya setelah sekolah menyetujui. Saat nonaktif, seluruh alur unggah foto &amp; isi manual tetap berjalan.
                            </span>
                        </span>
                    </label>
                </div>

                <div class="rounded-md border border-[var(--border-default)] bg-[var(--bg-subtle)] p-3 text-[12px] text-[var(--text-secondary)]">
                    Konfigurasi server OCR: driver <strong class="font-mono text-[var(--text-primary)]">{{ ocrDriver }}</strong>,
                    mode eksekusi <strong class="font-mono text-[var(--text-primary)]">{{ ocrExecutionMode }}</strong>,
                    model <strong class="font-mono text-[var(--text-primary)]">{{ geminiModel }}</strong>.
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" :disabled="form.processing" class="attio-btn-primary">
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}
                </button>
            </div>
        </form>
    </SettingsLayout>
</template>
