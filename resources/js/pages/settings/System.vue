<script setup lang="ts">
import { ICON_REGISTRY, type AppIconName } from '@/components/iconRegistry';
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
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Check, KeyRound, Monitor, Moon, ShieldCheck, Sun } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    system: {
        system_name: string;
        sidebar_brand_mode: 'school' | 'system' | 'both';
        system_short_code: string;
        default_theme: 'light' | 'dark' | 'system';
        default_icon_pack: 'sticker' | 'solar' | 'vadivam' | 'pixelarticons';
        default_table_density: 'compact' | 'comfortable';
        table_striped: boolean;
        auto_reference_no: boolean;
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
    schoolPreview: {
        name: string;
        logo_url: string | null;
    };
}>();

const form = useForm({
    system_name: props.system.system_name,
    sidebar_brand_mode: props.system.sidebar_brand_mode,
    system_short_code: props.system.system_short_code,
    default_theme: props.system.default_theme,
    default_icon_pack: props.system.default_icon_pack,
    default_table_density: props.system.default_table_density,
    table_striped: props.system.table_striped,
    auto_reference_no: props.system.auto_reference_no,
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

const previewIcons: AppIconName[] = ['dashboard', 'cash-in', 'cash-out', 'ledger', 'scan'];

const brandModeCards = [
    { value: 'school', label: 'Nama Sekolah', desc: 'Menampilkan nama sekolah saja' },
    { value: 'system', label: 'Nama Sistem', desc: 'Menampilkan nama sistem saja' },
    { value: 'both', label: 'Keduanya', desc: 'Nama sekolah di atas, sistem di bawah' },
] as const;

const themeCards = [
    { value: 'light', label: 'Terang', desc: 'Bersih & jelas di siang hari', Icon: Sun, previewBg: 'bg-white border-[#e4e7ec]' },
    { value: 'dark', label: 'Gelap', desc: 'Nyaman di ruangan redup', Icon: Moon, previewBg: 'bg-[#111316] border-[#323741]' },
    { value: 'system', label: 'Ikuti Perangkat', desc: 'Menyesuaikan pengaturan OS', Icon: Monitor, previewBg: 'bg-gradient-to-r from-white from-50% to-[#111316] to-50% border-[#cbd5e1]' },
] as const;

const iconPackCards = [
    { value: 'sticker', label: 'Stiker (Bawaan)', desc: 'Hangat & mudah dikenali' },
    { value: 'solar', label: 'Solar Bold Duotone', desc: 'Dua nada tegas modern' },
    { value: 'vadivam', label: 'Vadivam Minimal', desc: 'Garis bersih & ringan' },
    { value: 'pixelarticons', label: 'Pixelarticons', desc: 'Gaya retro tajam' },
] as const;

const densityCards = [
    { value: 'compact', label: 'Padat', desc: 'Menampilkan lebih banyak baris di layar' },
    { value: 'comfortable', label: 'Lega', desc: 'Jarak lebih longgar & mudah dibaca' },
] as const;

const driverOptions = [
    { value: 'gemini', label: 'Gemini AI (Pembacaan Otomatis)' },
    { value: 'manual', label: 'Manual (Tanpa AI)' },
    { value: 'fake', label: 'Simulasi Pengujian' },
];

const modeOptions = [
    { value: 'queue', label: 'Antrean Latar Belakang (Disarankan)' },
    { value: 'sync', label: 'Proses Langsung Saat Unggah' },
];

const previewTitle = computed(() =>
    form.sidebar_brand_mode === 'system' ? form.system_name || 'Buku Kas Sekolah' : props.schoolPreview.name,
);
const previewSubtitle = computed(() =>
    form.sidebar_brand_mode === 'both' ? form.system_name || 'Buku Kas Sekolah' : '',
);

function submit() {
    form.put(route('settings.system.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.gemini_api_key = '';
            form.clear_gemini_api_key = false;
            if (typeof document !== 'undefined') {
                document.documentElement.classList.toggle('table-striped', form.table_striped);
            }
        },
    });
}
</script>

<template>
    <Head title="Pengaturan Sistem · Admin" />

    <SettingsLayout title="Pengaturan Sistem" active-tab="system">
        <form class="max-w-3xl space-y-5" @submit.prevent="submit">
            <div>
                <h2 class="text-base font-semibold flex items-center gap-2">
                    <span>Pengaturan Sistem</span>
                    <Badge variant="brand" size="sm">Khusus Admin</Badge>
                </h2>
                <p class="text-[12.5px] text-[var(--text-secondary)]">
                    Kelola identitas sidebar, tema &amp; ikon bawaan, gaya tabel, penomoran bukti, kunci API AI, dan aturan lanjutan sistem.
                </p>
            </div>

            <!-- Bagian 1: Identitas Sistem & Sidebar -->
            <Card variant="bordered" padding="lg">
                <template #header>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-[14px] font-semibold">Identitas Sistem &amp; Tampilan Sidebar</h3>
                            <p class="text-[12px] text-[var(--text-secondary)]">
                                Mengatur nama &amp; lencana di pojok kiri atas sidebar (termasuk nama sekolah).
                            </p>
                        </div>
                        <Link href="/pengaturan/profil" class="text-[12px] font-medium text-[var(--link-fg)] hover:underline">
                            Ubah Nama &amp; Logo Sekolah
                        </Link>
                    </div>
                </template>

                <div class="space-y-4">
                    <!-- Pratinjau mini pojok kiri sidebar -->
                    <div class="rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-sidebar)] p-3 flex items-center justify-between gap-3">
                        <span class="text-[11.5px] text-[var(--text-muted)]">Pratinjau Sidebar:</span>
                        <div class="flex items-center gap-2 px-2.5 py-1.5 rounded-md border border-[var(--border-subtle)] bg-[var(--bg-canvas)] min-w-[200px] max-w-[260px]">
                            <img
                                v-if="schoolPreview.logo_url"
                                :src="schoolPreview.logo_url"
                                alt="Logo"
                                class="w-6 h-6 rounded object-contain bg-white shrink-0"
                            />
                            <div
                                v-else
                                class="w-6 h-6 rounded-md bg-[#266df0] text-white grid place-items-center text-[10px] font-bold shrink-0"
                            >
                                {{ (form.system_short_code || 'KS').slice(0, 3).toUpperCase() }}
                            </div>
                            <div class="min-w-0 leading-tight">
                                <div class="truncate text-[12.5px] font-semibold text-[var(--text-primary)]">{{ previewTitle }}</div>
                                <div v-if="previewSubtitle" class="truncate text-[10.5px] text-[var(--text-muted)]">{{ previewSubtitle }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <Input
                                id="sys-name"
                                v-model="form.system_name"
                                label="Nama Sistem"
                                required
                                :maxlength="120"
                                placeholder="Buku Kas Sekolah"
                                :error="form.errors.system_name"
                            />
                        </div>
                        <Input
                            id="sys-short-code"
                            v-model="form.system_short_code"
                            label="Inisial Lencana"
                            :maxlength="3"
                            placeholder="KS"
                            hint="Tampil jika belum ada logo"
                            :error="form.errors.system_short_code"
                        />
                    </div>

                    <div class="space-y-2">
                        <div class="text-[12.5px] font-medium text-[var(--text-secondary)]">Teks yang Ditampilkan di Sidebar</div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <button
                                v-for="item in brandModeCards"
                                :key="item.value"
                                type="button"
                                class="text-left rounded-[var(--radius-md)] border p-3 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]"
                                :class="form.sidebar_brand_mode === item.value
                                    ? 'border-[var(--brand-accent)] bg-[var(--brand-accent-soft)]/50 ring-1 ring-[var(--brand-accent)]/30'
                                    : 'border-[var(--border-default)] bg-[var(--bg-surface)] hover:border-[var(--border-strong)]'"
                                @click="form.sidebar_brand_mode = item.value"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[12.5px] font-semibold text-[var(--text-primary)]">{{ item.label }}</span>
                                    <span
                                        v-if="form.sidebar_brand_mode === item.value"
                                        class="w-4 h-4 rounded-full bg-[var(--brand-accent)] text-white grid place-items-center shrink-0"
                                    >
                                        <Check class="w-2.5 h-2.5" aria-hidden="true" />
                                    </span>
                                </div>
                                <div class="mt-0.5 text-[11px] text-[var(--text-secondary)]">{{ item.desc }}</div>
                            </button>
                        </div>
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

            <!-- Bagian 2: Tema, Ikon, & Gaya Tabel Bawaan (Radio Card) -->
            <Card variant="bordered" padding="lg">
                <template #header>
                    <div>
                        <h3 class="text-[14px] font-semibold">Tema, Paket Ikon, &amp; Gaya Tabel Bawaan</h3>
                        <p class="text-[12px] text-[var(--text-secondary)]">
                            Menjadi tampilan awal bagi pengguna baru. Tiap pengguna tetap bisa menyesuaikan preferensi sendiri di halaman Profil.
                        </p>
                    </div>
                </template>

                <div class="space-y-5">
                    <!-- Radio Card Tema Bawaan -->
                    <div class="space-y-2">
                        <div class="text-[12.5px] font-medium text-[var(--text-secondary)]">Tema Warna Bawaan</div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <button
                                v-for="t in themeCards"
                                :key="t.value"
                                type="button"
                                class="text-left rounded-[var(--radius-md)] border p-3 transition space-y-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]"
                                :class="form.default_theme === t.value
                                    ? 'border-[var(--brand-accent)] bg-[var(--brand-accent-soft)]/50 ring-1 ring-[var(--brand-accent)]/30'
                                    : 'border-[var(--border-default)] bg-[var(--bg-surface)] hover:border-[var(--border-strong)]'"
                                @click="form.default_theme = t.value"
                            >
                                <div class="h-10 rounded-[var(--radius-sm)] border" :class="t.previewBg" />
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="inline-flex items-center gap-1.5 text-[12.5px] font-semibold text-[var(--text-primary)]">
                                            <component :is="t.Icon" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                            <span>{{ t.label }}</span>
                                        </div>
                                        <div class="text-[11px] text-[var(--text-secondary)]">{{ t.desc }}</div>
                                    </div>
                                    <span
                                        v-if="form.default_theme === t.value"
                                        class="w-4 h-4 rounded-full bg-[var(--brand-accent)] text-white grid place-items-center shrink-0 mt-0.5"
                                    >
                                        <Check class="w-2.5 h-2.5" aria-hidden="true" />
                                    </span>
                                </div>
                            </button>
                        </div>
                    </div>

                    <!-- Radio Card Paket Ikon Bawaan -->
                    <div class="space-y-2">
                        <div class="text-[12.5px] font-medium text-[var(--text-secondary)]">Paket Ikon Bawaan</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <button
                                v-for="pack in iconPackCards"
                                :key="pack.value"
                                type="button"
                                class="text-left rounded-[var(--radius-md)] border p-3 transition space-y-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]"
                                :class="form.default_icon_pack === pack.value
                                    ? 'border-[var(--brand-accent)] bg-[var(--brand-accent-soft)]/50 ring-1 ring-[var(--brand-accent)]/30'
                                    : 'border-[var(--border-default)] bg-[var(--bg-surface)] hover:border-[var(--border-strong)]'"
                                @click="form.default_icon_pack = pack.value"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="text-[12.5px] font-semibold text-[var(--text-primary)]">{{ pack.label }}</div>
                                        <div class="text-[11px] text-[var(--text-secondary)]">{{ pack.desc }}</div>
                                    </div>
                                    <span
                                        v-if="form.default_icon_pack === pack.value"
                                        class="w-4 h-4 rounded-full bg-[var(--brand-accent)] text-white grid place-items-center shrink-0"
                                    >
                                        <Check class="w-2.5 h-2.5" aria-hidden="true" />
                                    </span>
                                </div>
                                <div class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-[var(--radius-sm)] border border-[var(--border-subtle)] bg-[var(--bg-canvas)]">
                                    <component
                                        :is="ICON_REGISTRY[pack.value][iconName]"
                                        v-for="iconName in previewIcons"
                                        :key="iconName"
                                        class="w-5 h-5 shrink-0"
                                        aria-hidden="true"
                                    />
                                </div>
                            </button>
                        </div>
                    </div>

                    <!-- Kerapatan Tabel & Baris Belang + Penomoran Otomatis -->
                    <div class="space-y-3 pt-2 border-t border-[var(--border-subtle)]">
                        <div class="text-[12.5px] font-medium text-[var(--text-secondary)]">Kerapatan Tabel Bawaan</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <button
                                v-for="d in densityCards"
                                :key="d.value"
                                type="button"
                                class="text-left rounded-[var(--radius-md)] border p-3 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]"
                                :class="form.default_table_density === d.value
                                    ? 'border-[var(--brand-accent)] bg-[var(--brand-accent-soft)]/50 ring-1 ring-[var(--brand-accent)]/30'
                                    : 'border-[var(--border-default)] bg-[var(--bg-surface)] hover:border-[var(--border-strong)]'"
                                @click="form.default_table_density = d.value"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[12.5px] font-semibold text-[var(--text-primary)]">{{ d.label }}</span>
                                    <span
                                        v-if="form.default_table_density === d.value"
                                        class="w-4 h-4 rounded-full bg-[var(--brand-accent)] text-white grid place-items-center shrink-0"
                                    >
                                        <Check class="w-2.5 h-2.5" aria-hidden="true" />
                                    </span>
                                </div>
                                <div class="text-[11px] text-[var(--text-secondary)]">{{ d.desc }}</div>
                            </button>
                        </div>

                        <Switch
                            id="sys-striped"
                            v-model="form.table_striped"
                            label="Aktifkan baris tabel belang halus (zebra striping)"
                            description="Membantu mata melacak angka dari kiri ke kanan pada tabel yang lebar."
                        />

                        <Switch
                            id="sys-auto-ref"
                            v-model="form.auto_reference_no"
                            label="Buat nomor bukti otomatis saat dikosongkan"
                            description="Sistem otomatis memberi nomor urut BKM-YYMM-001, BKK-YYMM-001, atau TRF-YYMM-001."
                        />
                    </div>
                </div>
            </Card>

            <!-- Bagian 3: Layanan AI & API Key -->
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

            <!-- Bagian 4: Pengaturan Lanjutan -->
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
