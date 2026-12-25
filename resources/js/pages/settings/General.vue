<script setup lang="ts">
import { Button, Card, CurrencyInput, Switch, UiAlert, UiSelect } from '@/components/ui/kit';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import type { AppSettings, SharedData } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    setting: AppSettings & { id: number };
    ocrExecutionMode: string;
    ocrDriver: string;
    geminiModel: string;
}>();

const page = usePage<SharedData>();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');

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
    { value: 'warn', label: 'Peringatan dan konfirmasi (Disarankan)' },
    { value: 'block', label: 'Blokir simpan' },
];

function submit() {
    form.put(route('settings.general.update'));
}
</script>

<template>
    <Head title="Aturan Pembukuan · Pengaturan" />

    <SettingsLayout title="Pengaturan · Aturan Pembukuan" active-tab="general">
        <form @submit.prevent="submit" class="max-w-2xl space-y-5">
            <div>
                <h2 class="text-base font-semibold">Aturan Pembukuan</h2>
                <p class="text-[12.5px] text-[var(--text-secondary)]">
                    Aturan harian pencatatan transaksi kas sekolah yang berlaku untuk semua bendahara.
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

                        <div class="space-y-3 pt-3 border-t border-[var(--border-subtle)]">
                            <Switch
                                id="future-date"
                                v-model="form.allow_future_transaction_date"
                                label="Izinkan tanggal transaksi di masa depan"
                                description="Sebaiknya tetap nonaktif untuk mencegah salah ketik tanggal."
                            />

                            <Switch
                                id="ocr-enabled"
                                v-model="form.ocr_enabled"
                                label="Aktifkan pembacaan kuitansi otomatis (AI)"
                                description="Aktifkan hanya setelah sekolah menyetujui. Saat nonaktif, foto tetap bisa diunggah dan diisi manual."
                            />
                        </div>

                        <UiAlert variant="info">
                            Pengaturan teknis seperti kunci API, nama sistem, tema bawaan, dan batas unggah dikelola oleh <strong>Admin Sistem</strong>.
                            <Link v-if="isAdmin" href="/pengaturan/sistem" class="font-semibold underline ml-1">
                                Buka Pengaturan Sistem
                            </Link>
                        </UiAlert>
                    </div>
                </template>

                <template #footer>
                    <div class="w-full flex justify-end">
                        <Button type="submit" variant="primary" :loading="form.processing">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Aturan' }}
                        </Button>
                    </div>
                </template>
            </Card>
        </form>
    </SettingsLayout>
</template>
