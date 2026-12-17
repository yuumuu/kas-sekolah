<script setup lang="ts">
import AppIcon from '@/components/AppIcon.vue';
import type { AppIconName } from '@/components/iconRegistry';
import { Avatar, Badge, Button, Drawer, UiAlert, UiKbd, UiSelect } from '@/components/ui/kit';
import { useIconPack, type IconPack } from '@/composables/useIconPack';
import { useTheme } from '@/composables/useTheme';
import type { BreadcrumbItem, SharedData } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import { ChevronDown, LogOut, Menu, Moon, Sun } from 'lucide-vue-next';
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

const visibleMainNavItems = computed(() => mainNavItems);

const iconPackSelectOptions = computed(() =>
    iconPackOptions.map((opt) => ({
        value: opt.value,
        label: opt.label,
    })),
);

function isActiveUrl(prefix: string): boolean {
    return page.url.startsWith(prefix);
}

function handleIconChange(value: string) {
    setIconPack(value as IconPack);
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
        else if (key === 'p' && isBendahara.value) router.visit('/scans/create');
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
                    <UiKbd>G</UiKbd>
                    <UiKbd>B</UiKbd>
                </span>
            </div>

            <!-- Menu Utama -->
            <div>
                <div class="flex items-center gap-1 px-2 py-1 text-[11px] font-medium text-[var(--text-muted)]">
                    <ChevronDown class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                    <span>Menu Utama</span>
                </div>
                <nav class="flex flex-col gap-0.5">
                    <Link
                        v-for="item in visibleMainNavItems"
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
                                <UiKbd variant="tooltip">G</UiKbd>
                                <span class="text-[10.5px] text-[var(--tooltip-muted)]">lalu</span>
                                <UiKbd variant="tooltip">{{ item.shortcut }}</UiKbd>
                            </span>
                        </span>
                    </Link>

                    <Link
                        v-if="isBendahara"
                        href="/scans/create"
                        class="group relative flex items-center gap-2 rounded-md px-2 py-1.5 text-[13px] font-medium transition"
                        :class="isActiveUrl('/scans')
                            ? 'bg-[var(--bg-active)] text-[var(--text-primary)] font-semibold'
                            : 'text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]'"
                    >
                        <AppIcon name="scan" :size="17" />
                        <span>Pindai Kuitansi</span>
                        <span class="nav-item-tooltip">
                            <span>Pindai kuitansi OCR</span>
                            <span class="inline-flex items-center gap-1">
                                <UiKbd variant="tooltip">G</UiKbd>
                                <span class="text-[10.5px] text-[var(--tooltip-muted)]">lalu</span>
                                <UiKbd variant="tooltip">P</UiKbd>
                            </span>
                        </span>
                    </Link>
                </nav>
            </div>

            <!-- Menu Pengelolaan (khusus Bendahara — Lampiran A) -->
            <div v-if="isBendahara">
                <div class="flex items-center gap-1 px-2 py-1 text-[11px] font-medium text-[var(--text-muted)]">
                    <ChevronDown class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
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
                                <UiKbd variant="tooltip">G</UiKbd>
                                <span class="text-[10.5px] text-[var(--tooltip-muted)]">lalu</span>
                                <UiKbd variant="tooltip">S</UiKbd>
                            </span>
                        </span>
                    </Link>
                </nav>
            </div>

            <!-- Footer Sidebar: Preferensi Ikon + Profil + Atribusi Lisensi -->
            <div class="mt-auto pt-2.5 border-t border-[var(--border-default)] space-y-2">
                <div class="rounded-md border border-[var(--border-default)] bg-[var(--bg-surface)] p-2">
                    <UiSelect
                        id="icon-pack-select"
                        label="Preferensi Ikon"
                        :model-value="iconPack"
                        :options="iconPackSelectOptions"
                        @update:model-value="handleIconChange"
                    />
                </div>

                <div class="flex items-center justify-between gap-2 px-1 py-1">
                    <div class="flex items-center gap-2 min-w-0">
                        <Avatar :name="user?.name ?? 'KS'" size="sm" />
                        <div class="min-w-0">
                            <div class="truncate text-[12.5px] font-semibold leading-tight">{{ user?.name }}</div>
                            <div class="text-[11px] text-[var(--text-muted)]">
                                {{ isBendahara ? 'Bendahara' : 'Pembaca' }}
                            </div>
                        </div>
                    </div>
                    <Button size="xs" variant="ghost" aria-label="Keluar" @click="logout">
                        <template #icon-left>
                            <LogOut class="w-3.5 h-3.5" aria-hidden="true" />
                        </template>
                        Keluar
                    </Button>
                </div>

                <p class="px-1 text-[9.5px] leading-snug text-[var(--text-muted)]">
                    Ikon: Sticker/Vadivam/Pixel (MIT) · Solar (480 Design, CC BY 4.0)
                </p>
            </div>
        </aside>

        <!-- Drawer Navigasi Mobile (≤ 700px) -->
        <Drawer
            :open="mobileMenuOpen"
            side="left"
            size="sm"
            :title="schoolName"
            class="min-[701px]:hidden no-print"
            @close="mobileMenuOpen = false"
        >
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
                <Link
                    v-if="isBendahara"
                    href="/scans/create"
                    class="flex items-center gap-2.5 rounded-md px-3 min-h-[44px] text-[14px] font-medium hover:bg-[var(--bg-hover)]"
                    :class="isActiveUrl('/scans') ? 'bg-[var(--bg-active)] text-[var(--text-primary)] font-semibold' : 'text-[var(--text-secondary)]'"
                    @click="mobileMenuOpen = false"
                >
                    <AppIcon name="scan" :size="18" />
                    <span>Pindai Kuitansi</span>
                </Link>
                <Link
                    v-if="isBendahara"
                    href="/pengaturan/profil"
                    class="flex items-center gap-2.5 rounded-md px-3 min-h-[44px] text-[14px] font-medium hover:bg-[var(--bg-hover)]"
                    :class="isActiveUrl('/pengaturan') ? 'bg-[var(--bg-active)] text-[var(--text-primary)] font-semibold' : 'text-[var(--text-secondary)]'"
                    @click="mobileMenuOpen = false"
                >
                    <AppIcon name="settings" :size="18" />
                    <span>Pengaturan</span>
                </Link>
            </nav>

            <template #footer>
                <div class="w-full space-y-2.5">
                    <UiSelect
                        id="mobile-icon-pack-select"
                        label="Preferensi Ikon"
                        :model-value="iconPack"
                        :options="iconPackSelectOptions"
                        @update:model-value="handleIconChange"
                    />
                    <Button variant="secondary" block @click="logout">
                        <template #icon-left>
                            <LogOut class="w-4 h-4" aria-hidden="true" />
                        </template>
                        Keluar
                    </Button>
                </div>
            </template>
        </Drawer>

        <!-- Area Utama -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Baris 1 Header Tipis (44px) -->
            <header class="sticky top-0 z-20 h-[44px] flex items-center justify-between gap-2 px-4 border-b border-[var(--border-default)] bg-[var(--bg-canvas)] no-print">
                <div class="flex items-center gap-2 min-w-0">
                    <Button
                        size="icon"
                        variant="secondary"
                        class="min-[701px]:hidden !h-8 !w-8"
                        aria-label="Buka menu navigasi"
                        @click="mobileMenuOpen = true"
                    >
                        <Menu class="w-4 h-4" aria-hidden="true" />
                    </Button>
                    <AppIcon :name="icon" :size="16" />
                    <h1 class="truncate text-[13.5px] font-semibold">{{ title }}</h1>
                    <Badge v-if="!isBendahara" variant="brand" size="sm">
                        Hanya Lihat
                    </Badge>
                </div>

                <div class="flex items-center gap-1.5">
                    <slot name="header-actions" />
                    <Button
                        size="icon"
                        variant="ghost"
                        class="!h-8 !w-8"
                        :title="theme === 'dark' ? 'Pindah ke Mode Terang' : 'Pindah ke Mode Gelap'"
                        aria-label="Ganti tema terang atau gelap"
                        @click="toggleTheme"
                    >
                        <Sun v-if="theme === 'dark'" class="w-4 h-4" aria-hidden="true" />
                        <Moon v-else class="w-4 h-4" aria-hidden="true" />
                    </Button>
                </div>
            </header>

            <!-- Flash Messages -->
            <div v-if="flashSuccess || flashError" class="px-4 pt-3 space-y-2 no-print" aria-live="polite">
                <UiAlert v-if="flashSuccess" variant="success">
                    {{ flashSuccess }}
                </UiAlert>
                <UiAlert v-if="flashError" variant="danger">
                    {{ flashError }}
                </UiAlert>
            </div>

            <main class="flex-1 min-w-0 flex flex-col">
                <slot />
            </main>
        </div>
    </div>
</template>
