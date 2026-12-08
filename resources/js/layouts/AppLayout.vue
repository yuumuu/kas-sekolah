<script setup lang="ts">
import AppIcon from '@/components/AppIcon.vue';
import type { AppIconName } from '@/components/iconRegistry';
import { useIconPack, type IconPack } from '@/composables/useIconPack';
import { useTheme } from '@/composables/useTheme';
import type { BreadcrumbItem, SharedData } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

withDefaults(
    defineProps<{
        title?: string;
        icon?: AppIconName;
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        title: 'Buku Kas Sekolah',
        icon: 'dashboard',
        breadcrumbs: () => [],
    },
);

const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user);
const schoolName = computed(() => page.props.schoolProfile?.name ?? 'Buku Kas Sekolah');
const isBendahara = computed(() => user.value?.role === 'bendahara');
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

const { theme, toggleTheme } = useTheme();
const { iconPack, setIconPack, options: iconPackOptions } = useIconPack();

const mobileMenuOpen = ref(false);
const pendingGKey = ref(false);
let gKeyTimer: ReturnType<typeof setTimeout> | null = null;

interface NavEntry {
    label: string;
    href: string;
    prefix: string;
    icon: AppIconName;
    shortcut: string;
    tooltip: string;
}

const mainNavItems: NavEntry[] = [
    { label: 'Dashboard', href: '/dashboard', prefix: '/dashboard', icon: 'dashboard', shortcut: 'D', tooltip: 'Buka halaman Dashboard' },
    { label: 'Kas Masuk', href: '/kas-masuk', prefix: '/kas-masuk', icon: 'cash-in', shortcut: 'I', tooltip: 'Buka halaman Kas Masuk' },
    { label: 'Kas Keluar', href: '/kas-keluar', prefix: '/kas-keluar', icon: 'cash-out', shortcut: 'O', tooltip: 'Buka halaman Kas Keluar' },
    { label: 'Buku Kas', href: '/buku-kas', prefix: '/buku-kas', icon: 'ledger', shortcut: 'B', tooltip: 'Buka halaman Buku Kas' },
    { label: 'Laporan Bulanan', href: '/laporan/bulanan', prefix: '/laporan', icon: 'report', shortcut: 'L', tooltip: 'Buka Laporan Bulanan' },
    { label: 'Audit Log', href: '/audit-log', prefix: '/audit-log', icon: 'audit', shortcut: 'A', tooltip: 'Buka riwayat Audit Log' },
];

const initials = computed(() => {
    const name = user.value?.name ?? 'KS';
    return name
        .split(/\s+/)
        .slice(0, 2)
        .map((w) => w.charAt(0).toUpperCase())
        .join('');
});

function isActiveUrl(prefix: string): boolean {
    return page.url.startsWith(prefix);
}

function handleIconChange(event: Event) {
    const value = (event.target as HTMLSelectElement).value as IconPack;
    setIconPack(value);
}

function logout() {
    router.post(route('logout'));
}

function onKeydown(event: KeyboardEvent) {
    const activeTag = document.activeElement?.tagName;
    if (activeTag === 'INPUT' || activeTag === 'TEXTAREA' || activeTag === 'SELECT') return;

    const key = event.key.toLowerCase();
    if (pendingGKey.value) {
        pendingGKey.value = false;
        if (gKeyTimer) clearTimeout(gKeyTimer);
        if (key === 'd') router.visit('/dashboard');
        else if (key === 'i') router.visit('/kas-masuk');
        else if (key === 'o') router.visit('/kas-keluar');
        else if (key === 'b') router.visit('/buku-kas');
        else if (key === 'l') router.visit('/laporan/bulanan');
        else if (key === 'a') router.visit('/audit-log');
        else if (key === 's' && isBendahara.value) router.visit('/pengaturan/profil');
        return;
    }

    if (key === 'g' && !event.metaKey && !event.ctrlKey && !event.altKey) {
        pendingGKey.value = true;
        gKeyTimer = setTimeout(() => {
            pendingGKey.value = false;
        }, 1200);
    }
}

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    if (gKeyTimer) clearTimeout(gKeyTimer);
});
</script>

<template>
    <div class="min-h-screen flex bg-[var(--bg-canvas)] text-[var(--text-primary)]">
        <!-- Sidebar Desktop (> 700px) — Presisi Attio (#FAFAFA, 232px) -->
        <aside class="hidden min-[701px]:flex w-[232px] shrink-0 flex-col gap-2.5 border-r border-[var(--border-default)] bg-[var(--bg-sidebar)] p-2.5 select-none no-print">
            <!-- Workspace Header -->
            <div class="flex items-center gap-2 px-1.5 py-1">
                <div class="w-6 h-6 rounded-md bg-[#266df0] text-white grid place-items-center text-[10.5px] font-bold shrink-0">
                    KS
                </div>
                <div class="min-w-0">
                    <div class="truncate text-[13px] font-semibold leading-tight text-[var(--text-primary)]">
                        {{ schoolName }}
                    </div>
                </div>
            </div>

            <!-- Shortcut hint -->
            <div class="flex items-center justify-between gap-2 rounded-md border border-[var(--border-default)] bg-[var(--bg-surface)] px-2.5 py-1.5 text-[12px] text-[var(--text-muted)]">
                <span>Menu cepat</span>
                <span class="inline-flex items-center gap-0.5">
                    <span class="kbd-chip">G</span>
                    <span class="kbd-chip">B</span>
                </span>
            </div>

            <!-- Menu Utama -->
            <div>
                <div class="flex items-center gap-1 px-2 py-1 text-[11px] font-medium text-[var(--text-muted)]">
                    <span>⌄</span>
                    <span>Menu Utama</span>
                </div>
                <nav class="flex flex-col gap-0.5">
                    <Link
                        v-for="item in mainNavItems"
                        :key="item.href"
                        :href="item.href"
                        class="group relative flex items-center gap-2 rounded-md px-2 py-1.5 text-[13px] font-medium transition"
                        :class="isActiveUrl(item.prefix)
                            ? 'bg-[var(--bg-active)] text-[var(--text-primary)] font-semibold'
                            : 'text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]'"
                    >
                        <AppIcon :name="item.icon" :size="17" />
                        <span>{{ item.label }}</span>
                        <span class="nav-item-tooltip">
                            <span>{{ item.tooltip }}</span>
                            <span class="inline-flex items-center gap-1">
                                <span class="kbd-chip !bg-[var(--tooltip-kbd-bg)] !border-[var(--tooltip-kbd-bd)] !text-[var(--tooltip-fg)]">G</span>
                                <span class="text-[10.5px] text-[var(--tooltip-muted)]">lalu</span>
                                <span class="kbd-chip !bg-[var(--tooltip-kbd-bg)] !border-[var(--tooltip-kbd-bd)] !text-[var(--tooltip-fg)]">{{ item.shortcut }}</span>
                            </span>
                        </span>
                    </Link>

                    <div class="px-2 pt-2 pb-0.5 text-[10.5px] font-medium text-[var(--text-muted)]">
                        Segera hadir (M4): Pindai Kuitansi OCR
                    </div>
                </nav>
            </div>

            <!-- Menu Pengelolaan (khusus Bendahara — Lampiran A) -->
            <div v-if="isBendahara">
                <div class="flex items-center gap-1 px-2 py-1 text-[11px] font-medium text-[var(--text-muted)]">
                    <span>⌄</span>
                    <span>Pengelolaan</span>
                </div>
                <nav class="flex flex-col gap-0.5">
                    <Link
                        href="/pengaturan/profil"
                        class="group relative flex items-center gap-2 rounded-md px-2 py-1.5 text-[13px] font-medium transition"
                        :class="isActiveUrl('/pengaturan')
                            ? 'bg-[var(--bg-active)] text-[var(--text-primary)] font-semibold'
                            : 'text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]'"
                    >
                        <AppIcon name="settings" :size="17" />
                        <span>Pengaturan</span>
                        <span class="nav-item-tooltip">
                            <span>Buka Pengaturan</span>
                            <span class="inline-flex items-center gap-1">
                                <span class="kbd-chip !bg-[var(--tooltip-kbd-bg)] !border-[var(--tooltip-kbd-bd)] !text-[var(--tooltip-fg)]">G</span>
                                <span class="text-[10.5px] text-[var(--tooltip-muted)]">lalu</span>
                                <span class="kbd-chip !bg-[var(--tooltip-kbd-bg)] !border-[var(--tooltip-kbd-bd)] !text-[var(--tooltip-fg)]">S</span>
                            </span>
                        </span>
                    </Link>
                </nav>
            </div>

            <!-- Footer Sidebar: Preferensi Ikon + Profil + Atribusi Lisensi -->
            <div class="mt-auto pt-2.5 border-t border-[var(--border-default)] space-y-2">
                <div class="rounded-md border border-[var(--border-default)] bg-[var(--bg-surface)] p-2 space-y-1">
                    <label for="icon-pack-select" class="block text-[10px] font-semibold uppercase tracking-wide text-[var(--text-muted)]">
                        Preferensi Ikon
                    </label>
                    <select
                        id="icon-pack-select"
                        :value="iconPack"
                        @change="handleIconChange"
                        class="w-full rounded border border-[var(--border-default)] bg-[var(--bg-subtle)] px-1.5 py-1 text-[12px] font-medium text-[var(--text-primary)]"
                    >
                        <option v-for="opt in iconPackOptions" :key="opt.value" :value="opt.value">
                            {{ opt.label }}
                        </option>
                    </select>
                </div>

                <div class="flex items-center justify-between gap-2 px-1 py-1">
                    <div class="flex items-center gap-2 min-w-0">
                        <div class="w-7 h-7 rounded-full bg-[var(--brand-accent-soft)] border border-[var(--brand-accent-border)] text-[var(--link-fg)] grid place-items-center text-[11px] font-semibold shrink-0">
                            {{ initials }}
                        </div>
                        <div class="min-w-0">
                            <div class="truncate text-[12.5px] font-semibold leading-tight">{{ user?.name }}</div>
                            <div class="text-[11px] text-[var(--text-muted)]">
                                {{ isBendahara ? 'Bendahara' : 'Pembaca' }}
                            </div>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="text-[11.5px] text-[var(--text-secondary)] hover:text-[var(--danger-fg)] font-medium px-1.5 py-1"
                        @click="logout"
                    >
                        Keluar
                    </button>
                </div>

                <p class="px-1 text-[9.5px] leading-snug text-[var(--text-muted)]">
                    Ikon: Sticker/Vadivam/Pixel (MIT) · Solar (480 Design, CC BY 4.0)
                </p>
            </div>
        </aside>

        <!-- Drawer Navigasi Mobile (≤ 700px) -->
        <div v-if="mobileMenuOpen" class="fixed inset-0 z-50 min-[701px]:hidden no-print" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-black/40" @click="mobileMenuOpen = false"></div>
            <div class="relative h-full w-[260px] bg-[var(--bg-sidebar)] border-r border-[var(--border-default)] p-3 flex flex-col gap-3">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-semibold truncate">{{ schoolName }}</span>
                    <button type="button" class="min-w-[44px] min-h-[44px] grid place-items-center text-lg" @click="mobileMenuOpen = false" aria-label="Tutup menu">×</button>
                </div>
                <nav class="flex flex-col gap-1">
                    <Link
                        v-for="item in mainNavItems"
                        :key="item.href"
                        :href="item.href"
                        class="flex items-center gap-2.5 rounded-md px-3 min-h-[44px] text-[14px] font-medium hover:bg-[var(--bg-hover)]"
                        :class="isActiveUrl(item.prefix) ? 'bg-[var(--bg-active)] text-[var(--text-primary)] font-semibold' : 'text-[var(--text-secondary)]'"
                        @click="mobileMenuOpen = false"
                    >
                        <AppIcon :name="item.icon" :size="18" />
                        <span>{{ item.label }}</span>
                    </Link>
                    <Link v-if="isBendahara" href="/pengaturan/profil" class="flex items-center gap-2.5 rounded-md px-3 min-h-[44px] text-[14px] font-medium hover:bg-[var(--bg-hover)]" @click="mobileMenuOpen = false">
                        <AppIcon name="settings" :size="18" />
                        <span>Pengaturan</span>
                    </Link>
                </nav>
                <div class="mt-auto space-y-2 border-t border-[var(--border-default)] pt-3">
                    <select :value="iconPack" @change="handleIconChange" aria-label="Preferensi Ikon" class="w-full min-h-[44px] rounded-md border border-[var(--border-default)] bg-[var(--bg-surface)] px-2 text-[13px]">
                        <option v-for="opt in iconPackOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                    </select>
                    <button type="button" class="attio-btn-secondary w-full min-h-[44px]" @click="logout">Keluar</button>
                </div>
            </div>
        </div>

        <!-- Area Utama -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Baris 1 Header Tipis (44px) -->
            <header class="sticky top-0 z-20 h-[44px] flex items-center justify-between gap-2 px-4 border-b border-[var(--border-default)] bg-[var(--bg-canvas)] no-print">
                <div class="flex items-center gap-2 min-w-0">
                    <button
                        type="button"
                        class="min-[701px]:hidden min-w-[36px] min-h-[36px] grid place-items-center rounded-md border border-[var(--border-default)] text-sm"
                        aria-label="Buka menu navigasi"
                        @click="mobileMenuOpen = true"
                    >
                        ☰
                    </button>
                    <AppIcon :name="icon" :size="16" />
                    <h1 class="truncate text-[13.5px] font-semibold">{{ title }}</h1>
                    <span
                        v-if="!isBendahara"
                        class="inline-flex items-center rounded-full border border-[var(--brand-accent-border)] bg-[var(--brand-accent-soft)] px-2 py-0.5 text-[11px] font-medium text-[var(--link-fg)]"
                    >
                        Hanya Lihat
                    </span>
                </div>

                <div class="flex items-center gap-1.5">
                    <slot name="header-actions" />
                    <button
                        type="button"
                        class="min-w-[32px] min-h-[32px] grid place-items-center rounded-md hover:bg-[var(--bg-hover)] text-[14px]"
                        :title="theme === 'dark' ? 'Pindah ke Mode Terang' : 'Pindah ke Mode Gelap'"
                        aria-label="Ganti tema terang atau gelap"
                        @click="toggleTheme"
                    >
                        {{ theme === 'dark' ? '☀' : '◐' }}
                    </button>
                </div>
            </header>

            <!-- Flash Messages -->
            <div v-if="flashSuccess || flashError" class="px-4 pt-3 no-print" aria-live="polite">
                <div
                    v-if="flashSuccess"
                    class="rounded-md border border-[var(--in-border)] bg-[var(--in-bg)] px-3 py-2 text-[12.5px] text-[var(--in-fg)]"
                >
                    {{ flashSuccess }}
                </div>
                <div
                    v-if="flashError"
                    class="rounded-md border border-[var(--danger-border)] bg-[var(--danger-bg)] px-3 py-2 text-[12.5px] text-[var(--danger-fg)]"
                >
                    {{ flashError }}
                </div>
            </div>

            <main class="flex-1 min-w-0 flex flex-col">
                <slot />
            </main>
        </div>
    </div>
</template>
