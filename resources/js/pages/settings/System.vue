<script setup lang="ts">
import {
    Badge,
    Button,
    Card,
    Checkbox,
    Input,
    Switch,
    UiAlert,
    UiSelect,
} from '@/components/ui/kit';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { KeyRound, ShieldCheck } from 'lucide-vue-next';

const props = defineProps<{
    system: {
        system_name: string;
        default_theme: 'light' | 'dark' | 'system';
        default_icon_pack: 'sticker' | 'solar' | 'vadivam' | 'pixelarticons';
        ocr_enabled: boolean;
        ocr_driver: 'gemini' | 'manual' | 'fake';
        ocr_execution_mode: 'queue' | 'sync';
        ocr_confidence_threshold: number;
        gemini_model: string;
        gemini_timeout: number;
        max_upload_size_mb: number;
        max_scan_photos: number;
        ocr_draft_retention_days: number;
        maintenance_notice: string;
        has_stored_gemini_api_key: boolean;
        has_env_gemini_api_key: boolean;
        masked_gemini_api_key: string | null;
    };
}>();

const form = useForm({
    system_name: props.system.system_name,
    default_theme: props.system.default_theme,
    default_icon_pack: props.system.default_icon_pack,
    ocr_enabled: props.system.ocr_enabled,
    ocr_driver: props.system.ocr_driver,
    ocr_execution_mode: props.system.ocr_execution_mode,
    ocr_confidence_threshold: props.system.ocr_confidence_threshold,
    gemini_api_key: '',
    clear_gemini_api_key: false as boolean,
    gemini_model: props.system.gemini_model,
    gemini_timeout: props.system.gemini_timeout,
    max_upload_size_mb: props.system.max_upload_size_mb,
    max_scan_photos: props.system.max_scan_photos,
    ocr_draft_retention_days: props.system.ocr_draft_retention_days,
    maintenance_notice: props.system.maintenance_notice,
});

const themeOptions = [
    { value: 'light', label: 'Terang (Disarankan)' },
    { value: 'dark', label: 'Gelap' },
    { value: 'system', label: 'Mengikuti Perangkat' },
];

const iconPackOptions = [
    { value: 'sticker', label: 'Stiker (Bawaan)' },
    { value: 'solar', label: 'Solar Bold Duotone' },
    { value: 'vadivam', label: 'Vadivam Minimal' },
    { value: 'pixelarticons', label: 'Pixelarticons' },
];

const driverOptions = [
    { value: 'gemini', label: 'Gemini AI (Pembacaan Otomatis)' },
    { value: 'manual', label: 'Manual (Tanpa AI)' },
    { value: 'fake', label: 'Simulasi Pengujian' },
];

const modeOptions = [
    { value: 'queue', label: 'Antrean Latar Belakang (Disarankan)' },
    { value: 'sync', label: 'Proses Langsung Saat Unggah' },
];

function submit() {
    form.put(route('settings.system.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.gemini_api_key = '';
            form.clear_gemini_api_key = false;
        },
    });
}
</script>

<template>
    <Head title="Pengaturan Sistem · Admin" />

    <SettingsLayout title="Pengaturan Sistem" active-tab="system">
        <form class="max-w-3xl space-y-5" @submit.prevent="submit">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold flex items-center gap-2">
                        <span>Pengaturan Sistem</span>
                        <Badge variant="brand" size="sm">Khusus Admin</Badge>
                    </h2>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">
                        Kelola identitas aplikasi, kunci API AI, tema bawaan, serta pengaturan lanjutan agar layar bendahara tetap sederhana.
                    </p>
                </div>
            </div>

            <!-- Bagian 1: Identitas & Tampilan Bawaan -->
            <Card variant="bordered" padding="lg">
                <template #header>
                    <div>
                        <h3 class="text-[14px] font-semibold">Identitas &amp; Tampilan Bawaan</h3>
                        <p class="text-[12px] text-[var(--text-secondary)]">
                            Diterapkan untuk nama sistem, pengumuman, dan pengguna baru yang belum memilih preferensi sendiri.
                        </p>
                    </div>
                </template>

                <div class="space-y-4">
                    <Input
                        id="sys-name"
                        v-model="form.system_name"
                        label="Nama Sistem"
                        required
                        :maxlength="120"
                        placeholder="Buku Kas Sekolah"
                        :error="form.errors.system_name"
                    />

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <UiSelect
                            id="sys-theme"
                            v-model="form.default_theme"
                            :options="themeOptions"
                            label="Tema Bawaan Sistem"
                            :error="form.errors.default_theme"
                        />
                        <UiSelect
                            id="sys-icon-pack"
                            v-model="form.default_icon_pack"
                            :options="iconPackOptions"
                            label="Paket Ikon Bawaan"
                            :error="form.errors.default_icon_pack"
                        />
                    </div>

                    <Input
                        id="sys-notice"
                        v-model="form.maintenance_notice"
                        label="Pesan Pengumuman di Atas Halaman (Opsional)"
                        :maxlength="255"
                        placeholder="Contoh: Tutup buku bulan ini paling lambat tanggal 5."
                        hint="Kosongkan bila tidak ada pengumuman penting."
                        :error="form.errors.maintenance_notice"
                    />
                </div>
            </Card>

            <!-- Bagian 2: Layanan AI & API Key -->
            <Card variant="bordered" padding="lg">
                <template #header>
                    <div class="flex items-center gap-2">
                        <KeyRound class="w-4 h-4 text-[var(--brand-accent)]" aria-hidden="true" />
                        <div>
                            <h3 class="text-[14px] font-semibold">Kunci API &amp; Pembacaan Kuitansi (AI)</h3>
                            <p class="text-[12px] text-[var(--text-secondary)]">
                                Kunci API disimpan terenkripsi di basis data dan tidak pernah ditampilkan ulang secara utuh maupun dicatat di riwayat aktivitas.
                            </p>
                        </div>
                    </div>
                </template>

                <div class="space-y-4">
                    <Switch
                        id="sys-ocr-enabled"
                        v-model="form.ocr_enabled"
                        label="Aktifkan pembacaan kuitansi otomatis"
                        description="Jika dimatikan, seluruh foto kuitansi tetap tersimpan dan bendahara mengisi rincian secara manual."
                    />

                    <div class="rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-subtle)] p-3 flex flex-wrap items-center justify-between gap-2 text-[12px]">
                        <div class="flex items-center gap-2 text-[var(--text-secondary)]">
                            <ShieldCheck class="w-4 h-4 text-[var(--in-fg)] shrink-0" aria-hidden="true" />
                            <span v-if="system.has_stored_gemini_api_key">
                                Kunci API tersimpan terenkripsi: <strong class="font-sans tabular-nums text-[var(--text-primary)]">{{ system.masked_gemini_api_key }}</strong>
                            </span>
                            <span v-else-if="system.has_env_gemini_api_key">
                                Menggunakan kunci API dari konfigurasi server (belum ada kunci khusus di basis data).
                            </span>
                            <span v-else class="text-[var(--warn-fg)]">
                                Belum ada kunci API Gemini yang diatur.
                            </span>
                        </div>
                        <Badge v-if="system.has_stored_gemini_api_key || system.has_env_gemini_api_key" variant="success" size="sm">
                            Siap
                        </Badge>
                    </div>

                    <Input
                        id="sys-api-key"
                        v-model="form.gemini_api_key"
                        type="password"
                        password-toggle
                        label="Kunci API Gemini Baru (Kosongkan jika tidak diubah)"
                        placeholder="Masukkan kunci API baru..."
                        autocomplete="new-password"
                        :disabled="form.clear_gemini_api_key"
                        :error="form.errors.gemini_api_key"
                    />

                    <Checkbox
                        v-if="system.has_stored_gemini_api_key"
                        id="sys-clear-key"
                        v-model="form.clear_gemini_api_key"
                        label="Hapus kunci API yang tersimpan di basis data"
                    />

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-[var(--border-subtle)]">
                        <UiSelect
                            id="sys-driver"
                            v-model="form.ocr_driver"
                            :options="driverOptions"
                            label="Penyedia Pembacaan"
                            :error="form.errors.ocr_driver"
                        />
                        <UiSelect
                            id="sys-mode"
                            v-model="form.ocr_execution_mode"
                            :options="modeOptions"
                            label="Mode Pemrosesan"
                            :error="form.errors.ocr_execution_mode"
                        />
                        <Input
                            id="sys-model"
                            v-model="form.gemini_model"
                            label="Nama Model AI"
                            required
                            placeholder="gemini-2.5-flash"
                            :error="form.errors.gemini_model"
                        />
                    </div>
                </div>
            </Card>

            <!-- Bagian 3: Pengaturan Lanjutan -->
            <Card variant="bordered" padding="lg">
                <template #header>
                    <div>
                        <h3 class="text-[14px] font-semibold">Pengaturan Lanjutan &amp; Batas Unggah</h3>
                        <p class="text-[12px] text-[var(--text-secondary)]">
                            Batas waktu koneksi, sensitivitas peringatan hasil baca, dan aturan unggah berkas.
                        </p>
                    </div>
                </template>

                <div class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <Input
                            id="sys-timeout"
                            :model-value="String(form.gemini_timeout)"
                            type="number"
                            label="Batas Waktu AI (detik)"
                            hint="5 sampai 25 detik"
                            tabular-nums
                            :error="form.errors.gemini_timeout"
                            @update:model-value="(val) => (form.gemini_timeout = Number(val) || 25)"
                        />
                        <Input
                            id="sys-threshold"
                            :model-value="String(form.ocr_confidence_threshold)"
                            type="number"
                            step="0.05"
                            label="Ambang Keyakinan (0.50–0.99)"
                            hint="Di bawah angka ini akan ditandai perlu cek"
                            tabular-nums
                            :error="form.errors.ocr_confidence_threshold"
                            @update:model-value="(val) => (form.ocr_confidence_threshold = Number(val) || 0.75)"
                        />
                        <Input
                            id="sys-retention"
                            :model-value="String(form.ocr_draft_retention_days)"
                            type="number"
                            label="Simpan Draf Pindai (Hari)"
                            tabular-nums
                            :error="form.errors.ocr_draft_retention_days"
                            @update:model-value="(val) => (form.ocr_draft_retention_days = Number(val) || 14)"
                        />
                        <Input
                            id="sys-max-upload"
                            :model-value="String(form.max_upload_size_mb)"
                            type="number"
                            label="Maks. Ukuran Berkas (MB)"
                            tabular-nums
                            :error="form.errors.max_upload_size_mb"
                            @update:model-value="(val) => (form.max_upload_size_mb = Number(val) || 10)"
                        />
                        <Input
                            id="sys-max-photos"
                            :model-value="String(form.max_scan_photos)"
                            type="number"
                            label="Maks. Foto per Pindai (1–5)"
                            tabular-nums
                            :error="form.errors.max_scan_photos"
                            @update:model-value="(val) => (form.max_scan_photos = Number(val) || 5)"
                        />
                    </div>

                    <UiAlert variant="warning">
                        Pastikan <strong>Batas Waktu AI</strong> tidak melebihi 25 detik agar sesuai batas waktu server hosting pada umumnya (30 detik).
                    </UiAlert>
                </div>

                <template #footer>
                    <div class="w-full flex justify-end">
                        <Button type="submit" variant="primary" :loading="form.processing">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan Sistem' }}
                        </Button>
                    </div>
                </template>
            </Card>
        </form>
    </SettingsLayout>
</template>
