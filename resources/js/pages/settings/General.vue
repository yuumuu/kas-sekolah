<script setup lang="ts">
import { Button, Card, CurrencyInput, Input, Switch, UiSelect } from '@/components/ui/kit';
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

const negativePolicyOptions = [
    { value: 'warn', label: 'Peringatan & Konfirmasi (Default)' },
    { value: 'block', label: 'Blokir Simpan' },
];

function submit() {
    form.put(route('settings.general.update'));
}
</script>

<template>
    <Head title="Pengaturan Umum · Pengaturan" />

    <SettingsLayout title="Pengaturan · Umum" active-tab="general">
        <form @submit.prevent="submit" class="max-w-2xl space-y-5">
            <div>
                <h2 class="text-base font-semibold">Pengaturan Umum</h2>
                <p class="text-[12.5px] text-[var(--text-secondary)]">
                    Aturan validasi transaksi, kebijakan saldo kas tunai negatif, dan sakelar layanan OCR.
                </p>
            </div>

            <Card>
                <template #body>
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <CurrencyInput
                                id="threshold"
                                :model-value="Number(form.receipt_required_threshold) || 0"
                                :min="0"
                                :step="10000"
                                label="Ambang Bukti Wajib Kas Keluar (Rp)"
                                hint="Isi 0 jika tidak ingin mewajibkan lampiran bukti."
                                @update:model-value="(val) => (form.receipt_required_threshold = val)"
                            />
                            <UiSelect
                                id="neg-policy"
                                v-model="form.cash_negative_policy"
                                :options="negativePolicyOptions"
                                label="Kebijakan Saldo Kas Tunai Negatif"
                            />
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <Input
                                id="max-size"
                                :model-value="String(form.max_upload_size_mb)"
                                type="number"
                                label="Maks. Ukuran Berkas (MB)"
                                tabular-nums
                                @update:model-value="(val) => (form.max_upload_size_mb = Number(val) || 1)"
                            />
                            <Input
                                id="max-photos"
                                :model-value="String(form.max_scan_photos)"
                                type="number"
                                label="Maks. Foto per Scan"
                                tabular-nums
                                @update:model-value="(val) => (form.max_scan_photos = Number(val) || 1)"
                            />
                            <Input
                                id="retention"
                                :model-value="String(form.ocr_draft_retention_days)"
                                type="number"
                                label="Retensi Draf OCR (Hari)"
                                tabular-nums
                                @update:model-value="(val) => (form.ocr_draft_retention_days = Number(val) || 1)"
                            />
                        </div>

                        <div class="space-y-3 pt-3 border-t border-[var(--border-subtle)]">
                            <Switch
                                id="future-date"
                                v-model="form.allow_future_transaction_date"
                                label="Izinkan tanggal transaksi di masa depan"
                                description="Bawaan nonaktif untuk mencegah kesalahan pencatatan."
                            />

                            <Switch
                                id="ocr-enabled"
                                v-model="form.ocr_enabled"
                                label="Aktifkan pembacaan kuitansi otomatis (AI)"
                                description="Aktifkan hanya setelah sekolah menyetujui pengiriman gambar kuitansi untuk dibaca otomatis. Saat nonaktif, seluruh alur unggah foto dan isi manual tetap berjalan."
                            />
                        </div>

                        <div class="rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-subtle)] px-3 py-2 text-[12px] text-[var(--text-secondary)]">
                            Layanan pembacaan saat ini:
                            <strong class="text-[var(--text-primary)] font-medium">{{ ocrDriver === 'gemini' ? 'Pembacaan Otomatis AI' : ocrDriver === 'manual' ? 'Manual' : ocrDriver }}</strong>
                            · proses {{ ocrExecutionMode === 'sync' ? 'langsung' : 'antrean' }}
                            <template v-if="ocrDriver === 'gemini'"> · model {{ geminiModel }}</template>
                        </div>
                    </div>
                </template>

                <template #footer>
                    <div class="w-full flex justify-end">
                        <Button type="submit" variant="primary" :loading="form.processing">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}
                        </Button>
                    </div>
                </template>
            </Card>
        </form>
    </SettingsLayout>
</template>
