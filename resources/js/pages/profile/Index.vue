<script setup lang="ts">
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import { ICON_REGISTRY, type AppIconName } from '@/components/iconRegistry';
import {
    Avatar,
    Badge,
    Button,
    Card,
    Input,
    Switch,
    Tabs,
    UiAlert,
    UiKbd,
} from '@/components/ui/kit';
import { useIconPack, type IconPack } from '@/composables/useIconPack';
import { useSidebarState } from '@/composables/useSidebarState';
import { useTableDensity } from '@/composables/useTableDensity';
import { useTextScale, type TextScale } from '@/composables/useTextScale';
import AppLayout from '@/layouts/AppLayout.vue';
import type { SharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Check, Lock, Palette, ShieldCheck, User as UserIcon } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = withDefaults(
    defineProps<{
        initialTab?: 'account' | 'security' | 'preferences';
        mustVerifyEmail?: boolean;
        status?: string | null;
    }>(),
    {
        initialTab: 'account',
        mustVerifyEmail: false,
        status: null,
    },
);

const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user);
const isBendahara = computed(() => user.value?.role === 'bendahara' || user.value?.role === 'admin');
const roleBadgeLabel = computed(() => {
    if (user.value?.role === 'admin') return 'Admin Sistem';
    if (user.value?.role === 'bendahara') return 'Bendahara';
    return 'Pembaca (Hanya Lihat)';
});

const activeTab = ref<'account' | 'security' | 'preferences'>(props.initialTab);
const tabItems = [
    { key: 'account', label: 'Profil Akun', icon: UserIcon },
    { key: 'security', label: 'Keamanan', icon: Lock },
    { key: 'preferences', label: 'Preferensi Sistem', icon: Palette },
];

const profileForm = useForm({
    name: user.value?.name ?? '',
    email: user.value?.email ?? '',
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const { iconPack, setIconPack } = useIconPack();
const { density, setDensity } = useTableDensity();
const { textScale, setTextScale } = useTextScale();
const { isCollapsed, setCollapsed } = useSidebarState();

const textScaleTabs = [
    { key: 'normal', label: 'Normal (Standar)' },
    { key: 'large', label: 'Besar (Ramah Baca)' },
];

const previewIcons: AppIconName[] = ['dashboard', 'cash-in', 'cash-out', 'ledger', 'scan'];

const iconPackCards: Array<{
    value: IconPack;
    label: string;
    description: string;
    license: string;
}> = [
    {
        value: 'sticker',
        label: 'Stiker (Bawaan)',
        description: 'Hangat dan ramah untuk navigasi harian bendahara.',
        license: 'MIT',
    },
    {
        value: 'solar',
        label: 'Solar Bold Duotone',
        description: 'Dua nada tegas bergaya tampilan keuangan modern.',
        license: 'CC BY 4.0 · 480 Design',
    },
    {
        value: 'vadivam',
        label: 'Vadivam (Minimal)',
        description: 'Garis bersih dan ringan untuk kepadatan tinggi.',
        license: 'MIT',
    },
    {
        value: 'pixelarticons',
        label: 'Pixelarticons',
        description: 'Gaya retro tajam yang unik dan berkarakter.',
        license: 'MIT',
    },
];

const densityTabs = [
    { key: 'compact', label: 'Padat (Lebih Banyak Baris)' },
    { key: 'comfortable', label: 'Lega (Jarak Lebih Luas)' },
];

const shortcutItems = [
    { label: 'Buka pencarian cepat', keys: ['Ctrl', 'K'] },
    { label: 'Lipat / perluas sidebar', keys: ['Ctrl', 'B'] },
    { label: 'Ke Dashboard', keys: ['G', 'D'] },
    { label: 'Ke Kas Masuk', keys: ['G', 'I'] },
    { label: 'Ke Kas Keluar', keys: ['G', 'O'] },
    { label: 'Ke Buku Kas', keys: ['G', 'B'] },
    { label: 'Ke Galeri Bukti', keys: ['G', 'G'] },
    { label: 'Ke Laporan Bulanan', keys: ['G', 'L'] },
    { label: 'Ke Riwayat Aktivitas', keys: ['G', 'A'] },
    { label: 'Ke Slide Presentasi', keys: ['G', 'V'] },
    { label: 'Pindai Kuitansi (Bendahara)', keys: ['G', 'P'] },
    { label: 'Pengaturan Sekolah (Bendahara)', keys: ['G', 'S'] },
];

function formatLastLogin(iso?: string | null): string {
    if (!iso) return 'Belum tercatat';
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

function reopenOnboardingTour() {
    window.dispatchEvent(new CustomEvent('kas:open-onboarding-tour'));
}

function submitProfile() {
    profileForm.patch(route('profile.update'), {
        preserveScroll: true,
    });
}

function submitPassword() {
    passwordForm.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
        onError: (errors) => {
            if (errors.password) {
                passwordForm.reset('password', 'password_confirmation');
            }
            if (errors.current_password) {
                passwordForm.reset('current_password');
            }
        },
    });
}
</script>

<template>
    <Head title="Profil & Preferensi · Buku Kas Sekolah" />

    <AppLayout
        title="Profil & Preferensi"
        icon="settings"
        :breadcrumbs="[{ label: 'Profil & Preferensi' }]"
    >
        <div class="p-4 md:p-6 max-w-4xl mx-auto w-full space-y-5">
            <!-- Header Identitas Akun -->
            <Card variant="bordered" padding="lg">
                <div class="flex flex-wrap items-center gap-4">
                    <Avatar :name="user?.name ?? 'KS'" size="lg" />
                    <div class="space-y-1 min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-lg font-semibold text-[var(--text-primary)] truncate">
                                {{ user?.name }}
                            </h1>
                            <Badge :variant="isBendahara ? 'brand' : 'neutral'" size="sm">
                                {{ roleBadgeLabel }}
                            </Badge>
                            <Badge v-if="user?.position" variant="info" size="sm">
                                {{ user.position }}
                            </Badge>
                        </div>
                        <p class="text-[13px] text-[var(--text-secondary)] truncate">{{ user?.email }}</p>
                        <p class="text-[11.5px] text-[var(--text-muted)] font-sans tabular-nums">
                            Login terakhir: {{ formatLastLogin(user?.last_login_at) }}
                        </p>
                    </div>
                </div>
            </Card>

            <!-- Navigasi Tab -->
            <Tabs
                :model-value="activeTab"
                :items="tabItems"
                @update:model-value="(val) => (activeTab = val as 'account' | 'security' | 'preferences')"
            />

            <!-- Tab 1: Profil Akun -->
            <Card v-if="activeTab === 'account'" variant="bordered" padding="lg">
                <template #header>
                    <div>
                        <h2 class="text-[14.5px] font-semibold text-[var(--text-primary)]">Informasi Akun</h2>
                        <p class="text-[12px] text-[var(--text-secondary)]">
                            Perbarui nama tampilan dan alamat email untuk login.
                        </p>
                    </div>
                </template>

                <form class="space-y-4 max-w-lg" @submit.prevent="submitProfile">
                    <UiAlert v-if="profileForm.recentlySuccessful" variant="success">
                        Profil akun berhasil diperbarui.
                    </UiAlert>

                    <Input
                        id="profile-name"
                        v-model="profileForm.name"
                        label="Nama Lengkap"
                        required
                        autocomplete="name"
                        :error="profileForm.errors.name"
                    />

                    <Input
                        id="profile-email"
                        v-model="profileForm.email"
                        type="email"
                        label="Alamat Email"
                        required
                        autocomplete="email"
                        :error="profileForm.errors.email"
                    />

                    <UiAlert variant="info">
                        <div class="flex items-start gap-2">
                            <ShieldCheck class="w-4 h-4 shrink-0 mt-0.5" aria-hidden="true" />
                            <span>
                                Untuk menjaga jejak audit kas sekolah, akun tidak dapat dihapus sendiri dari halaman ini. Hubungi bendahara utama bila perlu menonaktifkan akun.
                            </span>
                        </div>
                    </UiAlert>

                    <div class="flex justify-end pt-2">
                        <Button type="submit" variant="primary" :loading="profileForm.processing">
                            Simpan Profil
                        </Button>
                    </div>
                </form>
            </Card>

            <!-- Tab 2: Keamanan / Kata Sandi -->
            <Card v-else-if="activeTab === 'security'" variant="bordered" padding="lg">
                <template #header>
                    <div>
                        <h2 class="text-[14.5px] font-semibold text-[var(--text-primary)]">Ubah Kata Sandi</h2>
                        <p class="text-[12px] text-[var(--text-secondary)]">
                            Gunakan kata sandi yang panjang dan unik agar akun tetap aman.
                        </p>
                    </div>
                </template>

                <form class="space-y-4 max-w-lg" @submit.prevent="submitPassword">
                    <UiAlert v-if="passwordForm.recentlySuccessful" variant="success">
                        Kata sandi berhasil diperbarui.
                    </UiAlert>

                    <Input
                        id="current_password"
                        v-model="passwordForm.current_password"
                        type="password"
                        password-toggle
                        label="Kata Sandi Saat Ini"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan kata sandi saat ini"
                        :error="passwordForm.errors.current_password"
                    />

                    <Input
                        id="password"
                        v-model="passwordForm.password"
                        type="password"
                        password-toggle
                        label="Kata Sandi Baru"
                        required
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        :error="passwordForm.errors.password"
                    />

                    <Input
                        id="password_confirmation"
                        v-model="passwordForm.password_confirmation"
                        type="password"
                        password-toggle
                        label="Konfirmasi Kata Sandi Baru"
                        required
                        autocomplete="new-password"
                        placeholder="Ulangi kata sandi baru"
                        :error="passwordForm.errors.password_confirmation"
                    />

                    <div class="flex justify-end pt-2">
                        <Button type="submit" variant="primary" :loading="passwordForm.processing">
                            Simpan Kata Sandi
                        </Button>
                    </div>
                </form>
            </Card>

            <!-- Tab 3: Preferensi Sistem -->
            <div v-else class="space-y-5">
                <Card variant="bordered" padding="lg">
                    <template #header>
                        <div>
                            <h2 class="text-[14.5px] font-semibold text-[var(--text-primary)]">Tema &amp; Paket Ikon</h2>
                            <p class="text-[12px] text-[var(--text-secondary)]">
                                Preferensi disimpan otomatis di browser perangkat ini dan langsung berlaku di seluruh aplikasi.
                            </p>
                        </div>
                    </template>

                    <div class="space-y-5">
                        <div class="space-y-2">
                            <div class="text-[12.5px] font-medium text-[var(--text-secondary)]">Mode Warna</div>
                            <AppearanceTabs />
                        </div>

                        <div class="space-y-2.5">
                            <div class="text-[12.5px] font-medium text-[var(--text-secondary)]">Paket Ikon Navigasi</div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <button
                                    v-for="pack in iconPackCards"
                                    :key="pack.value"
                                    type="button"
                                    class="text-left rounded-[var(--radius-md)] border p-3.5 transition space-y-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]"
                                    :class="iconPack === pack.value
                                        ? 'border-[var(--brand-accent)] bg-[var(--brand-accent-soft)]/50 ring-1 ring-[var(--brand-accent)]/30'
                                        : 'border-[var(--border-default)] bg-[var(--bg-surface)] hover:border-[var(--border-strong)]'"
                                    @click="setIconPack(pack.value)"
                                >
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <div class="text-[13px] font-semibold text-[var(--text-primary)]">{{ pack.label }}</div>
                                            <div class="text-[11.5px] text-[var(--text-secondary)]">{{ pack.description }}</div>
                                        </div>
                                        <span
                                            v-if="iconPack === pack.value"
                                            class="w-5 h-5 rounded-full bg-[var(--brand-accent)] text-white grid place-items-center shrink-0"
                                            aria-label="Aktif"
                                        >
                                            <Check class="w-3 h-3" aria-hidden="true" />
                                        </span>
                                    </div>

                                    <div class="flex items-center gap-2.5 px-2.5 py-2 rounded-[var(--radius-sm)] border border-[var(--border-subtle)] bg-[var(--bg-canvas)]">
                                        <component
                                            :is="ICON_REGISTRY[pack.value][iconName]"
                                            v-for="iconName in previewIcons"
                                            :key="iconName"
                                            class="w-5 h-5 shrink-0"
                                            aria-hidden="true"
                                        />
                                    </div>

                                    <div class="text-[10.5px] text-[var(--text-muted)]">Lisensi: {{ pack.license }}</div>
                                </button>
                            </div>
                        </div>
                    </div>
                </Card>

                <Card variant="bordered" padding="lg">
                    <template #header>
                        <div>
                            <h2 class="text-[14.5px] font-semibold text-[var(--text-primary)]">Tata Letak &amp; Kerapatan</h2>
                            <p class="text-[12px] text-[var(--text-secondary)]">
                                Atur kenyamanan membaca tabel Buku Kas dan perilaku sidebar.
                            </p>
                        </div>
                    </template>

                    <div class="space-y-4">
                        <div class="space-y-2">
                            <div class="text-[12.5px] font-medium text-[var(--text-secondary)]">Kerapatan Baris Tabel Buku Kas</div>
                            <Tabs
                                :model-value="density"
                                variant="pills"
                                :items="densityTabs"
                                @update:model-value="(val) => setDensity(val as 'compact' | 'comfortable')"
                            />
                        </div>

                        <div class="space-y-2 pt-3 border-t border-[var(--border-subtle)]">
                            <div class="text-[12.5px] font-medium text-[var(--text-secondary)]">Ukuran Teks Aplikasi</div>
                            <Tabs
                                :model-value="textScale"
                                variant="pills"
                                :items="textScaleTabs"
                                @update:model-value="(val) => setTextScale(val as TextScale)"
                            />
                            <p class="text-[11.5px] text-[var(--text-muted)]">
                                Pilih mode Besar bila ingin huruf sedikit lebih lega saat membaca nominal dan laporan.
                            </p>
                        </div>

                        <div class="pt-3 border-t border-[var(--border-subtle)]">
                            <Switch
                                id="pref-sidebar-collapsed"
                                :model-value="isCollapsed"
                                label="Lipat sidebar secara bawaan"
                                description="Memberi ruang layar lebih lebar untuk tabel Buku Kas dan layar verifikasi OCR."
                                @update:model-value="(val) => setCollapsed(val)"
                            />
                        </div>
                        <div class="pt-3 border-t border-[var(--border-subtle)] flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="text-[13px] font-medium text-[var(--text-primary)]">Panduan Penggunaan Aplikasi</div>
                                <div class="text-[11.5px] text-[var(--text-secondary)]">
                                    Tampilkan ulang tur singkat 4 langkah untuk mengenal menu dan fitur utama.
                                </div>
                            </div>
                            <Button variant="secondary" size="sm" @click="reopenOnboardingTour">
                                Ulangi Panduan Tur (4 Langkah)
                            </Button>
                        </div>
                    </div>
                </Card>

                <Card variant="bordered" padding="lg">
                    <template #header>
                        <h2 class="text-[14.5px] font-semibold text-[var(--text-primary)]">Pintasan Keyboard</h2>
                    </template>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2 text-[12.5px]">
                        <div
                            v-for="item in shortcutItems"
                            :key="item.label"
                            class="flex items-center justify-between gap-2 py-1 border-b border-[var(--border-subtle)] last:border-b-0"
                        >
                            <span class="text-[var(--text-secondary)]">{{ item.label }}</span>
                            <span class="inline-flex items-center gap-0.5 shrink-0">
                                <UiKbd v-for="k in item.keys" :key="k">{{ k }}</UiKbd>
                            </span>
                        </div>
                    </div>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
