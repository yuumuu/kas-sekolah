<script setup lang="ts">
import AppIcon from '@/components/AppIcon.vue';
import type { AppIconName } from '@/components/iconRegistry';
import OnboardingTourModal from '@/components/layout/OnboardingTourModal.vue';
import SidebarHelpfulBanner from '@/components/layout/SidebarHelpfulBanner.vue';
import {
    Avatar,
    Badge,
    Breadcrumb,
    Button,
    CommandPalette,
    Drawer,
    Popover,
    Toast,
    Tooltip,
    UiCommandTrigger,
    type BreadcrumbEntry,
    type CommandItem,
} from '@/components/ui/kit';
import { useSidebarState } from '@/composables/useSidebarState';
import { useTheme } from '@/composables/useTheme';
import { useToast } from '@/composables/useToast';
import type { AppNotificationItem, SharedData } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeftRight,
    Bell,
    BookOpen,
    Building2,
    CalendarCheck2,
    CheckCheck,
    ChevronDown,
    FileSpreadsheet,
    FolderKanban,
    LayoutDashboard,
    LogOut,
    Menu,
    Moon,
    PanelLeftClose,
    PanelLeftOpen,
    PiggyBank,
    PlusCircle,
    Presentation,
    ScanLine,
    Search,
    Settings,
    ShieldCheck,
    SlidersHorizontal,
    Sun,
    User as UserIcon,
    Users,
    Wallet,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

interface LegacyBreadcrumbItem {
    title?: string;
    label?: string;
    href?: string;
}

const props = withDefaults(
    defineProps<{
        title?: string;
        icon?: AppIconName;
        breadcrumbs?: LegacyBreadcrumbItem[];
    }>(),
    {
        title: 'Buku Kas Sekolah',
        icon: 'dashboard',
        breadcrumbs: () => [],
    },
);

const page = usePage<SharedData>();
const user = computed(() => page.props.auth?.user);
const schoolName = computed(() => page.props.schoolProfile?.name ?? page.props.appSettings?.system_name ?? 'Buku Kas Sekolah');
const systemName = computed(() => page.props.appSettings?.system_name ?? page.props.name ?? 'Buku Kas Sekolah');
const sidebarBrandMode = computed(() => page.props.appSettings?.sidebar_brand_mode ?? 'school');
const systemShortCode = computed(() => (page.props.appSettings?.system_short_code || 'KS').slice(0, 3).toUpperCase());
const schoolLogoUrl = computed(() =>
    page.props.schoolProfile?.logo_path ? `/storage/${page.props.schoolProfile.logo_path}` : null,
);
const sidebarTitle = computed(() => (sidebarBrandMode.value === 'system' ? systemName.value : schoolName.value));
const sidebarSubtitle = computed(() => (sidebarBrandMode.value === 'both' ? systemName.value : ''));
const maintenanceNotice = computed(() => page.props.appSettings?.maintenance_notice ?? '');
const isAdmin = computed(() => user.value?.role === 'admin');
const isBendahara = computed(() => user.value?.role === 'bendahara' || user.value?.role === 'admin');

watch(
    () => page.props.appSettings?.table_striped,
    (striped) => {
        if (typeof document !== 'undefined') {
            document.documentElement.classList.toggle('table-striped', striped !== false);
        }
    },
    { immediate: true },
);
const ocrEnabled = computed(() => Boolean(page.props.appSettings?.ocr_enabled));
const notificationSummary = computed(() => page.props.notifications ?? { unread_count: 0, recent: [] });
const unreadNotificationCount = computed(() => notificationSummary.value.unread_count ?? 0);
const recentNotifications = computed<AppNotificationItem[]>(() => notificationSummary.value.recent ?? []);
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

const { theme, toggleTheme } = useTheme();
const { isCollapsed, toggleSidebar } = useSidebarState();
const toast = useToast();

const mobileMenuOpen = ref(false);
const commandOpen = ref(false);
const onboardingOpen = ref(false);
const pendingGKey = ref(false);
let gKeyTimer: ReturnType<typeof setTimeout> | null = null;

function onboardingStorageKey(): string | null {
    const id = user.value?.id;
    return id ? `kas_onboarding_done_v1_${id}` : null;
}

function finishOnboarding() {
    onboardingOpen.value = false;
    const key = onboardingStorageKey();
    if (!key) return;
    try {
        window.localStorage.setItem(key, '1');
    } catch {
        // Abaikan jika localStorage dibatasi.
    }
}

function openOnboardingTour() {
    onboardingOpen.value = true;
}

watch(
    flashSuccess,
    (msg) => {
        if (msg) toast.success('Berhasil', msg);
    },
    { immediate: true },
);

watch(
    flashError,
    (msg) => {
        if (msg) toast.error('Terjadi Kesalahan', msg);
    },
    { immediate: true },
);

const resolvedBreadcrumbs = computed<BreadcrumbEntry[]>(() => {
    if (props.breadcrumbs && props.breadcrumbs.length > 0) {
        return props.breadcrumbs.map((item) => ({
            label: item.label ?? item.title ?? '',
            href: item.href,
        }));
    }
    return [{ label: props.title }];
});

interface NavEntry {
    label: string;
    href: string;
    prefix: string;
    icon: AppIconName;
    shortcut?: string;
}

const mainNavItems = computed<NavEntry[]>(() => {
    const base: NavEntry[] = [
        { label: 'Dashboard', href: '/dashboard', prefix: '/dashboard', icon: 'dashboard', shortcut: 'D' },
        { label: 'Kas Masuk', href: '/kas-masuk', prefix: '/kas-masuk', icon: 'cash-in', shortcut: 'I' },
        { label: 'Kas Keluar', href: '/kas-keluar', prefix: '/kas-keluar', icon: 'cash-out', shortcut: 'O' },
        { label: 'Buku Kas', href: '/buku-kas', prefix: '/buku-kas', icon: 'ledger', shortcut: 'B' },
        { label: 'Anggaran', href: '/anggaran', prefix: '/anggaran', icon: 'safe', shortcut: 'N' },
        { label: 'Galeri Bukti', href: '/galeri-bukti', prefix: '/galeri-bukti', icon: 'empty-folder', shortcut: 'G' },
        { label: 'Laporan Bulanan', href: '/laporan/bulanan', prefix: '/laporan', icon: 'report', shortcut: 'L' },
        { label: 'Riwayat Aktivitas', href: '/audit-log', prefix: '/audit-log', icon: 'audit', shortcut: 'A' },
        { label: 'Presentasi', href: '/presentasi', prefix: '/presentasi', icon: 'report', shortcut: 'V' },
    ];
    if (isBendahara.value) {
        base.push({ label: 'Pindai Kuitansi', href: '/scans/create', prefix: '/scans', icon: 'scan', shortcut: 'P' });
    }
    return base;
});

const masterNavItems: NavEntry[] = [
    { label: 'Akun Kas', href: '/pengaturan/akun', prefix: '/pengaturan/akun', icon: 'wallet' },
    { label: 'Kategori', href: '/pengaturan/kategori', prefix: '/pengaturan/kategori', icon: 'empty-folder' },
    { label: 'Sumber Dana', href: '/pengaturan/sumber-dana', prefix: '/pengaturan/sumber-dana', icon: 'safe' },
];

const settingsNavItems = computed<NavEntry[]>(() => {
    const base: NavEntry[] = [
        { label: 'Profil Sekolah', href: '/pengaturan/profil', prefix: '/pengaturan/profil', icon: 'settings', shortcut: 'S' },
        { label: 'Aturan Pembukuan', href: '/pengaturan/umum', prefix: '/pengaturan/umum', icon: 'lock' },
        { label: 'Pengguna', href: '/pengaturan/pengguna', prefix: '/pengaturan/pengguna', icon: 'audit' },
        { label: 'Template Laporan', href: '/pengaturan/template', prefix: '/pengaturan/template', icon: 'report' },
        { label: 'Tutup Periode', href: '/pengaturan/periode', prefix: '/pengaturan/periode', icon: 'lock' },
    ];
    if (isAdmin.value) {
        base.push({ label: 'Pengaturan Sistem', href: '/pengaturan/sistem', prefix: '/pengaturan/sistem', icon: 'settings' });
    }
    return base;
});

const commandItems = computed<CommandItem[]>(() => {
    const items: CommandItem[] = [
        { id: 'nav-dashboard', label: 'Dashboard', group: 'Navigasi', icon: LayoutDashboard, shortcut: ['G', 'D'], href: '/dashboard' },
        { id: 'nav-income', label: 'Kas Masuk', group: 'Navigasi', icon: BookOpen, shortcut: ['G', 'I'], href: '/kas-masuk' },
        { id: 'nav-expense', label: 'Kas Keluar', group: 'Navigasi', icon: BookOpen, shortcut: ['G', 'O'], href: '/kas-keluar' },
        { id: 'nav-ledger', label: 'Buku Kas', group: 'Navigasi', icon: BookOpen, shortcut: ['G', 'B'], href: '/buku-kas' },
        { id: 'nav-budgets', label: 'Anggaran & Realisasi', group: 'Navigasi', icon: PiggyBank, shortcut: ['G', 'N'], href: '/anggaran', keywords: ['budget', 'pagu', 'realisasi'] },
        { id: 'nav-gallery', label: 'Galeri Bukti Transaksi', group: 'Navigasi', icon: FolderKanban, shortcut: ['G', 'G'], href: '/galeri-bukti', keywords: ['foto', 'lampiran', 'kuitansi', 'struk'] },
        { id: 'nav-report', label: 'Laporan Bulanan', group: 'Navigasi', icon: FileSpreadsheet, shortcut: ['G', 'L'], href: '/laporan/bulanan' },
        { id: 'nav-notifications', label: 'Notifikasi', group: 'Navigasi', icon: Bell, href: '/notifikasi' },
        { id: 'nav-audit', label: 'Riwayat Aktivitas', group: 'Navigasi', icon: ShieldCheck, shortcut: ['G', 'A'], href: '/audit-log' },
        { id: 'nav-presentation', label: 'Slide Presentasi Sistem', group: 'Navigasi', icon: Presentation, shortcut: ['G', 'V'], href: '/presentasi', keywords: ['slide', 'deck', 'paparan', 'komite'] },
        { id: 'nav-profile', label: 'Profil & Preferensi Saya', group: 'Akun Saya', icon: UserIcon, href: '/profil' },
        { id: 'nav-prefs', label: 'Preferensi Tema & Ikon', group: 'Akun Saya', icon: SlidersHorizontal, href: '/profil?tab=preferences' },
    ];

    if (isBendahara.value) {
        items.push(
            { id: 'act-add-out', label: 'Catat Kas Keluar', group: 'Aksi Cepat', icon: PlusCircle, href: '/transactions/create?type=out' },
            { id: 'act-add-in', label: 'Catat Kas Masuk', group: 'Aksi Cepat', icon: PlusCircle, href: '/transactions/create?type=in' },
            { id: 'act-transfer', label: 'Transfer Antar Akun', group: 'Aksi Cepat', icon: ArrowLeftRight, href: '/transfers/create' },
            { id: 'act-scan', label: 'Pindai Kuitansi (OCR)', group: 'Aksi Cepat', icon: ScanLine, shortcut: ['G', 'P'], href: '/scans/create' },
            { id: 'mst-accounts', label: 'Data Master · Akun Kas', group: 'Data Master', icon: Wallet, href: '/pengaturan/akun' },
            { id: 'mst-categories', label: 'Data Master · Kategori', group: 'Data Master', icon: FolderKanban, href: '/pengaturan/kategori' },
            { id: 'mst-funds', label: 'Data Master · Sumber Dana', group: 'Data Master', icon: Wallet, href: '/pengaturan/sumber-dana' },
            { id: 'set-school', label: 'Pengaturan · Profil Sekolah', group: 'Pengaturan Sekolah', icon: Building2, shortcut: ['G', 'S'], href: '/pengaturan/profil' },
            { id: 'set-general', label: 'Pengaturan · Aturan Pembukuan', group: 'Pengaturan Sekolah', icon: Settings, href: '/pengaturan/umum' },
            ...(isAdmin.value
                ? [{ id: 'set-system', label: 'Pengaturan Sistem (Admin)', group: 'Pengaturan Sekolah', icon: SlidersHorizontal, href: '/pengaturan/sistem' }]
                : []),
            { id: 'set-users', label: 'Pengaturan · Pengguna', group: 'Pengaturan Sekolah', icon: Users, href: '/pengaturan/pengguna' },
            { id: 'set-templates', label: 'Pengaturan · Template Laporan', group: 'Pengaturan Sekolah', icon: FileSpreadsheet, href: '/pengaturan/template' },
            { id: 'set-periods', label: 'Tutup / Buka Periode Buku Kas', group: 'Pengaturan Sekolah', icon: CalendarCheck2, href: '/pengaturan/periode', keywords: ['tutup buku', 'lock', 'periode'] },
        );
    }

    items.push(
        {
            id: 'util-tour',
            label: 'Panduan Tur Singkat (4 Langkah)',
            group: 'Tampilan',
            icon: BookOpen,
            keywords: ['onboarding', 'bantuan', 'panduan', 'tur'],
            action: openOnboardingTour,
        },
        {
            id: 'util-theme',
            label: theme.value === 'dark' ? 'Pindah ke Mode Terang' : 'Pindah ke Mode Gelap',
            group: 'Tampilan',
            icon: theme.value === 'dark' ? Sun : Moon,
            action: toggleTheme,
        },
        {
            id: 'util-sidebar',
            label: isCollapsed.value ? 'Perluas Sidebar' : 'Lipat Sidebar',
            group: 'Tampilan',
            icon: isCollapsed.value ? PanelLeftOpen : PanelLeftClose,
            shortcut: ['Ctrl', 'B'],
            action: toggleSidebar,
        },
    );

    return items;
});

function isActiveUrl(prefix: string): boolean {
    const clean = page.url.split('?')[0];
    if (prefix === '/pengaturan/pengguna' && clean === '/pengaturan/pembaca') {
        return true;
    }
    return clean === prefix || clean.startsWith(`${prefix}/`);
}

function logout() {
    try {
        window.sessionStorage.removeItem('kas_sidebar_banner_dismissed');
        window.sessionStorage.removeItem('kas_sidebar_banner_dismissed_nonce');
    } catch {
        // Abaikan error sessionStorage.
    }
    router.post(route('logout'));
}

function severityDotClass(severity: AppNotificationItem['severity']): string {
    if (severity === 'danger') return 'bg-rose-500';
    if (severity === 'warning') return 'bg-amber-500';
    if (severity === 'success') return 'bg-emerald-500';
    return 'bg-blue-500';
}

function openNotificationItem(item: AppNotificationItem, close: () => void) {
    close();
    if (!item.is_read) {
        router.post(
            `/notifikasi/${item.id}/read`,
            { redirect_to: item.link_url ?? undefined },
            { preserveScroll: true },
        );
        return;
    }
    if (item.link_url) {
        router.visit(item.link_url);
    }
}

function markAllNotificationsRead() {
    router.post('/notifikasi/read-all', {}, { preserveScroll: true });
}

function formatNotifTime(iso: string | null): string {
    if (!iso) return '';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return '';
    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
        timeZone: 'Asia/Jakarta',
    }).format(d);
}

function onKeydown(event: KeyboardEvent) {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'b') {
        event.preventDefault();
        toggleSidebar();
        return;
    }

    const activeTag = document.activeElement?.tagName;
    if (activeTag === 'INPUT' || activeTag === 'TEXTAREA' || activeTag === 'SELECT') return;
    if (event.metaKey || event.ctrlKey || event.altKey) return;

    const key = event.key.toLowerCase();
    if (pendingGKey.value) {
        pendingGKey.value = false;
        if (gKeyTimer) clearTimeout(gKeyTimer);
        if (key === 'd') router.visit('/dashboard');
        else if (key === 'i') router.visit('/kas-masuk');
        else if (key === 'o') router.visit('/kas-keluar');
        else if (key === 'b') router.visit('/buku-kas');
        else if (key === 'n') router.visit('/anggaran');
        else if (key === 'l') router.visit('/laporan/bulanan');
        else if (key === 'a') router.visit('/audit-log');
        else if (key === 'v') router.visit('/presentasi');
        else if (key === 'p' && isBendahara.value) router.visit('/scans/create');
        else if (key === 's' && isBendahara.value) router.visit('/pengaturan/profil');
        return;
    }

    if (key === 'g') {
        pendingGKey.value = true;
        gKeyTimer = setTimeout(() => {
            pendingGKey.value = false;
        }, 1200);
    }
}

onMounted(() => {
    window.addEventListener('keydown', onKeydown);
    window.addEventListener('kas:open-onboarding-tour', openOnboardingTour);
    const key = onboardingStorageKey();
    if (key) {
        try {
            if (window.localStorage.getItem(key) !== '1') {
                onboardingOpen.value = true;
            }
        } catch {
            // Abaikan error storage.
        }
    }
});
onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    window.removeEventListener('kas:open-onboarding-tour', openOnboardingTour);
    if (gKeyTimer) clearTimeout(gKeyTimer);
});
</script>

<template>
    <div class="min-h-screen flex bg-[var(--bg-canvas)] text-[var(--text-primary)]">
        <!-- Sidebar Desktop (> 700px) — Sticky full-height dengan scroll independen khusus area menu -->
        <aside
            class="hidden min-[701px]:flex sticky top-0 h-screen shrink-0 flex-col overflow-hidden border-r border-[var(--border-default)] bg-[var(--bg-sidebar)] select-none transition-[width] duration-200 no-print"
            :class="isCollapsed ? 'w-[60px]' : 'w-[236px]'"
        >
            <!-- Zona Atas (Tetap) -->
            <div class="shrink-0 p-2.5 space-y-2 border-b border-[var(--border-subtle)]">
                <div class="flex items-center gap-2" :class="isCollapsed ? 'justify-center' : 'justify-between px-1'">
                    <Link
                        href="/dashboard"
                        class="flex items-center gap-2 min-w-0"
                        :title="sidebarTitle"
                    >
                        <img
                            v-if="schoolLogoUrl"
                            :src="schoolLogoUrl"
                            alt="Logo"
                            class="w-6 h-6 rounded object-contain bg-white shrink-0"
                        />
                        <div
                            v-else
                            class="w-6 h-6 rounded-md bg-[#266df0] text-white grid place-items-center text-[10px] font-bold shrink-0"
                        >
                            {{ systemShortCode }}
                        </div>
                        <div v-if="!isCollapsed" class="min-w-0 leading-tight">
                            <div class="truncate text-[13px] font-semibold text-[var(--text-primary)]">
                                {{ sidebarTitle }}
                            </div>
                            <div v-if="sidebarSubtitle" class="truncate text-[10.5px] text-[var(--text-muted)]">
                                {{ sidebarSubtitle }}
                            </div>
                        </div>
                    </Link>

                    <Tooltip
                        v-if="!isCollapsed"
                        text="Lipat sidebar"
                        :keys="['Ctrl', 'B']"
                        placement="right"
                    >
                        <button
                            type="button"
                            aria-label="Lipat sidebar"
                            class="w-7 h-7 rounded-[var(--radius-sm)] grid place-items-center text-[var(--text-muted)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition shrink-0"
                            @click="toggleSidebar"
                        >
                            <PanelLeftClose class="w-4 h-4" aria-hidden="true" />
                        </button>
                    </Tooltip>
                </div>

                <!-- Trigger Search / Command Palette (Ctrl+K) -->
                <UiCommandTrigger
                    v-if="!isCollapsed"
                    placeholder="Cari menu / aksi..."
                    :keys="['Ctrl', 'K']"
                    @trigger="commandOpen = true"
                />
                <div v-else class="flex flex-col items-center gap-1.5">
                    <Tooltip text="Perluas sidebar" :keys="['Ctrl', 'B']" placement="right">
                        <button
                            type="button"
                            aria-label="Perluas sidebar"
                            class="w-9 h-8 rounded-[var(--radius-sm)] grid place-items-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                            @click="toggleSidebar"
                        >
                            <PanelLeftOpen class="w-4 h-4" aria-hidden="true" />
                        </button>
                    </Tooltip>
                    <Tooltip text="Cari menu atau aksi" :keys="['Ctrl', 'K']" placement="right">
                        <button
                            type="button"
                            aria-label="Cari cepat"
                            class="w-9 h-8 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] grid place-items-center text-[var(--text-muted)] hover:border-[var(--border-strong)] hover:text-[var(--text-primary)] transition"
                            @click="commandOpen = true"
                        >
                            <Search class="w-3.5 h-3.5" aria-hidden="true" />
                        </button>
                    </Tooltip>
                </div>
            </div>

            <!-- Zona Tengah (Hanya daftar menu ini yang bisa di-scroll) -->
            <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain p-2.5 space-y-3.5">
                <!-- Grup 1: Menu Utama -->
                <div>
                    <div
                        v-if="!isCollapsed"
                        class="flex items-center gap-1 px-2 py-1 text-[11px] font-medium text-[var(--text-muted)]"
                    >
                        <ChevronDown class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                        <span>Menu Utama</span>
                    </div>
                    <nav class="flex flex-col gap-0.5">
                        <template v-for="item in mainNavItems" :key="item.href">
                            <Tooltip
                                v-if="isCollapsed"
                                :text="item.label"
                                :keys="item.shortcut ? ['G', item.shortcut] : []"
                                placement="right"
                            >
                                <Link
                                    :href="item.href"
                                    :aria-label="item.label"
                                    class="w-9 h-9 mx-auto grid place-items-center rounded-md transition"
                                    :class="isActiveUrl(item.prefix)
                                        ? 'bg-[var(--bg-active)] text-[var(--text-primary)]'
                                        : 'text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]'"
                                >
                                    <AppIcon :name="item.icon" :size="18" />
                                </Link>
                            </Tooltip>
                            <Link
                                v-else
                                :href="item.href"
                                class="flex items-center gap-2 rounded-md px-2 py-1.5 text-[13px] font-medium transition"
                                :class="isActiveUrl(item.prefix)
                                    ? 'bg-[var(--bg-active)] text-[var(--text-primary)] font-semibold'
                                    : 'text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]'"
                            >
                                <AppIcon :name="item.icon" :size="17" />
                                <span class="truncate">{{ item.label }}</span>
                            </Link>
                        </template>
                    </nav>
                </div>

                <!-- Grup 2: Data Master (khusus Bendahara) -->
                <div v-if="isBendahara">
                    <div
                        v-if="!isCollapsed"
                        class="flex items-center gap-1 px-2 py-1 text-[11px] font-medium text-[var(--text-muted)]"
                    >
                        <ChevronDown class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                        <span>Data Master</span>
                    </div>
                    <div v-else class="mx-2 my-1 border-t border-[var(--border-subtle)]" />
                    <nav class="flex flex-col gap-0.5">
                        <template v-for="item in masterNavItems" :key="item.href">
                            <Tooltip v-if="isCollapsed" :text="item.label" placement="right">
                                <Link
                                    :href="item.href"
                                    :aria-label="item.label"
                                    class="w-9 h-9 mx-auto grid place-items-center rounded-md transition"
                                    :class="isActiveUrl(item.prefix)
                                        ? 'bg-[var(--bg-active)] text-[var(--text-primary)]'
                                        : 'text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]'"
                                >
                                    <AppIcon :name="item.icon" :size="18" />
                                </Link>
                            </Tooltip>
                            <Link
                                v-else
                                :href="item.href"
                                class="flex items-center gap-2 rounded-md px-2 py-1.5 text-[13px] font-medium transition"
                                :class="isActiveUrl(item.prefix)
                                    ? 'bg-[var(--bg-active)] text-[var(--text-primary)] font-semibold'
                                    : 'text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]'"
                            >
                                <AppIcon :name="item.icon" :size="17" />
                                <span class="truncate">{{ item.label }}</span>
                            </Link>
                        </template>
                    </nav>
                </div>

                <!-- Grup 3: Pengaturan Sekolah (khusus Bendahara) -->
                <div v-if="isBendahara">
                    <div
                        v-if="!isCollapsed"
                        class="flex items-center gap-1 px-2 py-1 text-[11px] font-medium text-[var(--text-muted)]"
                    >
                        <ChevronDown class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                        <span>Pengaturan Sekolah</span>
                    </div>
                    <div v-else class="mx-2 my-1 border-t border-[var(--border-subtle)]" />
                    <nav class="flex flex-col gap-0.5">
                        <template v-for="item in settingsNavItems" :key="item.href">
                            <Tooltip
                                v-if="isCollapsed"
                                :text="item.label"
                                :keys="item.shortcut ? ['G', item.shortcut] : []"
                                placement="right"
                            >
                                <Link
                                    :href="item.href"
                                    :aria-label="item.label"
                                    class="w-9 h-9 mx-auto grid place-items-center rounded-md transition"
                                    :class="isActiveUrl(item.prefix)
                                        ? 'bg-[var(--bg-active)] text-[var(--text-primary)]'
                                        : 'text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]'"
                                >
                                    <AppIcon :name="item.icon" :size="18" />
                                </Link>
                            </Tooltip>
                            <Link
                                v-else
                                :href="item.href"
                                class="flex items-center gap-2 rounded-md px-2 py-1.5 text-[13px] font-medium transition"
                                :class="isActiveUrl(item.prefix)
                                    ? 'bg-[var(--bg-active)] text-[var(--text-primary)] font-semibold'
                                    : 'text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]'"
                            >
                                <AppIcon :name="item.icon" :size="17" />
                                <span class="truncate">{{ item.label }}</span>
                            </Link>
                        </template>
                    </nav>
                </div>
            </div>

            <!-- Zona Bawah (Tetap): Banner Acak + Kartu Profil (-> /profil) + Keluar -->
            <div class="shrink-0 p-2.5 border-t border-[var(--border-default)] space-y-2">
                <SidebarHelpfulBanner
                    v-if="!isCollapsed"
                    :is-bendahara="isBendahara"
                    :ocr-enabled="ocrEnabled"
                    :login-nonce="page.props.auth?.login_nonce ?? ''"
                    @open-command="commandOpen = true"
                />

                <div v-if="!isCollapsed" class="flex items-center justify-between gap-1.5">
                    <Link
                        href="/profil"
                        class="flex-1 min-w-0 flex items-center gap-2 rounded-md px-1.5 py-1 hover:bg-[var(--bg-hover)] transition"
                        title="Profil & Preferensi Saya"
                    >
                        <Avatar :name="user?.name ?? 'KS'" size="sm" />
                        <div class="min-w-0">
                            <div class="truncate text-[12.5px] font-semibold leading-tight text-[var(--text-primary)]">
                                {{ user?.name }}
                            </div>
                            <div class="text-[11px] text-[var(--text-muted)] truncate">
                                {{ user?.position || (user?.role === 'admin' ? 'Admin Sistem' : user?.role === 'bendahara' ? 'Bendahara' : 'Pembaca') }}
                            </div>
                        </div>
                    </Link>
                    <Tooltip text="Keluar dari akun" placement="top">
                        <Button size="icon" variant="ghost" class="!h-7 !w-7 shrink-0" aria-label="Keluar" @click="logout">
                            <LogOut class="w-3.5 h-3.5" aria-hidden="true" />
                        </Button>
                    </Tooltip>
                </div>

                <div v-else class="flex flex-col items-center gap-1.5">
                    <Tooltip text="Profil & Preferensi" placement="right">
                        <Link href="/profil" aria-label="Profil & Preferensi" class="rounded-full hover:ring-2 hover:ring-[var(--brand-accent)]/30 transition">
                            <Avatar :name="user?.name ?? 'KS'" size="sm" />
                        </Link>
                    </Tooltip>
                    <Tooltip text="Keluar" placement="right">
                        <Button size="icon" variant="ghost" class="!h-7 !w-7" aria-label="Keluar" @click="logout">
                            <LogOut class="w-3.5 h-3.5" aria-hidden="true" />
                        </Button>
                    </Tooltip>
                </div>
            </div>
        </aside>

        <!-- Drawer Navigasi Mobile (<= 700px) -->
        <Drawer
            :open="mobileMenuOpen"
            side="left"
            size="sm"
            :title="schoolName"
            class="min-[701px]:hidden no-print"
            @close="mobileMenuOpen = false"
        >
            <div class="space-y-4">
                <div>
                    <div class="px-3 pb-1 text-[11px] font-semibold text-[var(--text-muted)] uppercase tracking-wide">Menu Utama</div>
                    <nav class="flex flex-col gap-0.5">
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
                    </nav>
                </div>

                <div v-if="isBendahara">
                    <div class="px-3 pb-1 text-[11px] font-semibold text-[var(--text-muted)] uppercase tracking-wide">Data Master</div>
                    <nav class="flex flex-col gap-0.5">
                        <Link
                            v-for="item in masterNavItems"
                            :key="item.href"
                            :href="item.href"
                            class="flex items-center gap-2.5 rounded-md px-3 min-h-[44px] text-[14px] font-medium hover:bg-[var(--bg-hover)]"
                            :class="isActiveUrl(item.prefix) ? 'bg-[var(--bg-active)] text-[var(--text-primary)] font-semibold' : 'text-[var(--text-secondary)]'"
                            @click="mobileMenuOpen = false"
                        >
                            <AppIcon :name="item.icon" :size="18" />
                            <span>{{ item.label }}</span>
                        </Link>
                    </nav>
                </div>

                <div v-if="isBendahara">
                    <div class="px-3 pb-1 text-[11px] font-semibold text-[var(--text-muted)] uppercase tracking-wide">Pengaturan Sekolah</div>
                    <nav class="flex flex-col gap-0.5">
                        <Link
                            v-for="item in settingsNavItems"
                            :key="item.href"
                            :href="item.href"
                            class="flex items-center gap-2.5 rounded-md px-3 min-h-[44px] text-[14px] font-medium hover:bg-[var(--bg-hover)]"
                            :class="isActiveUrl(item.prefix) ? 'bg-[var(--bg-active)] text-[var(--text-primary)] font-semibold' : 'text-[var(--text-secondary)]'"
                            @click="mobileMenuOpen = false"
                        >
                            <AppIcon :name="item.icon" :size="18" />
                            <span>{{ item.label }}</span>
                        </Link>
                    </nav>
                </div>
            </div>

            <template #footer>
                <div class="w-full space-y-2">
                    <Link href="/profil" class="block" @click="mobileMenuOpen = false">
                        <Button variant="secondary" block>
                            <template #icon-left>
                                <UserIcon class="w-4 h-4" aria-hidden="true" />
                            </template>
                            Profil &amp; Preferensi
                        </Button>
                    </Link>
                    <Button variant="ghost" block @click="logout">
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
            <!-- Top Header Tipis (44px) — Khusus Breadcrumb & Utilitas Global (Nol CTA Halaman) -->
            <header class="sticky top-0 z-20 h-[44px] flex items-center justify-between gap-2 px-4 border-b border-[var(--border-default)] bg-[var(--bg-canvas)] no-print">
                <div class="flex items-center gap-2 min-w-0">
                    <Button
                        size="icon"
                        variant="secondary"
                        class="min-[701px]:hidden !h-8 !w-8 shrink-0"
                        aria-label="Buka menu navigasi"
                        @click="mobileMenuOpen = true"
                    >
                        <Menu class="w-4 h-4" aria-hidden="true" />
                    </Button>
                    <AppIcon :name="icon" :size="16" class="shrink-0" />
                    <Breadcrumb :items="resolvedBreadcrumbs" class="min-w-0" />
                    <Badge v-if="!isBendahara" variant="brand" size="sm" class="shrink-0">
                        Hanya Lihat
                    </Badge>
                </div>

                <div class="flex items-center gap-1 shrink-0">
                    <Tooltip text="Cari menu atau aksi" :keys="['Ctrl', 'K']" placement="bottom">
                        <Button
                            size="icon"
                            variant="ghost"
                            class="!h-8 !w-8 min-[701px]:hidden"
                            aria-label="Cari menu atau aksi"
                            @click="commandOpen = true"
                        >
                            <Search class="w-4 h-4" aria-hidden="true" />
                        </Button>
                    </Tooltip>

                    <!-- Lonceng Notifikasi In-App (F2-M3 / A4) -->
                    <Popover placement="bottom" align="end" :offset="6">
                        <template #trigger>
                            <button
                                type="button"
                                aria-label="Notifikasi"
                                class="relative h-8 w-8 rounded-[var(--radius-sm)] inline-flex items-center justify-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                            >
                                <Bell class="w-4 h-4" aria-hidden="true" />
                                <span
                                    v-if="unreadNotificationCount > 0"
                                    class="absolute -top-0.5 -right-0.5 min-w-[16px] h-4 px-1 rounded-full bg-rose-600 text-white text-[10px] font-semibold font-sans tabular-nums inline-flex items-center justify-center leading-none"
                                >
                                    {{ unreadNotificationCount > 99 ? '99+' : unreadNotificationCount }}
                                </span>
                            </button>
                        </template>

                        <template #default="{ close }">
                            <div class="w-[320px] max-w-[90vw]">
                                <div class="flex items-center justify-between gap-2 px-2 py-1.5 border-b border-[var(--border-subtle)]">
                                    <span class="text-[12.5px] font-semibold text-[var(--text-primary)]">
                                        Notifikasi
                                        <span v-if="unreadNotificationCount > 0" class="text-[var(--text-muted)] font-normal font-sans tabular-nums">
                                            ({{ unreadNotificationCount }} baru)
                                        </span>
                                    </span>
                                    <button
                                        v-if="unreadNotificationCount > 0"
                                        type="button"
                                        class="inline-flex items-center gap-1 text-[11px] font-medium text-[var(--link-fg)] hover:underline"
                                        @click="markAllNotificationsRead"
                                    >
                                        <CheckCheck class="w-3 h-3" aria-hidden="true" />
                                        <span>Tandai semua</span>
                                    </button>
                                </div>

                                <div v-if="recentNotifications.length === 0" class="py-6 text-center text-[12px] text-[var(--text-muted)]">
                                    Belum ada notifikasi saat ini.
                                </div>

                                <div v-else class="max-h-[300px] overflow-y-auto divide-y divide-[var(--border-subtle)]">
                                    <button
                                        v-for="item in recentNotifications"
                                        :key="item.id"
                                        type="button"
                                        class="w-full text-left px-2 py-2.5 hover:bg-[var(--bg-hover)] transition flex items-start gap-2"
                                        :class="!item.is_read ? 'bg-[var(--brand-accent-soft)]/30' : ''"
                                        @click="openNotificationItem(item, close)"
                                    >
                                        <span
                                            class="mt-1.5 w-2 h-2 rounded-full shrink-0"
                                            :class="item.is_read ? 'bg-[var(--border-strong)]' : severityDotClass(item.severity)"
                                        />
                                        <div class="min-w-0 flex-1 space-y-0.5">
                                            <div class="text-[12px] leading-snug text-[var(--text-primary)]" :class="!item.is_read ? 'font-semibold' : 'font-medium'">
                                                {{ item.title }}
                                            </div>
                                            <div class="text-[11px] text-[var(--text-secondary)] line-clamp-2 leading-relaxed">
                                                {{ item.message }}
                                            </div>
                                            <div class="text-[10.5px] text-[var(--text-muted)] font-sans tabular-nums">
                                                {{ formatNotifTime(item.created_at) }}
                                            </div>
                                        </div>
                                    </button>
                                </div>

                                <div class="pt-1.5 mt-1 border-t border-[var(--border-subtle)] text-center">
                                    <Link
                                        href="/notifikasi"
                                        class="block py-1 text-[11.5px] font-semibold text-[var(--link-fg)] hover:underline"
                                        @click="close"
                                    >
                                        Lihat semua notifikasi
                                    </Link>
                                </div>
                            </div>
                        </template>
                    </Popover>

                    <Tooltip :text="theme === 'dark' ? 'Ganti ke Mode Terang' : 'Ganti ke Mode Gelap'" placement="bottom">
                        <Button
                            size="icon"
                            variant="ghost"
                            class="!h-8 !w-8"
                            aria-label="Ganti tema terang atau gelap"
                            @click="toggleTheme"
                        >
                            <Sun v-if="theme === 'dark'" class="w-4 h-4" aria-hidden="true" />
                            <Moon v-else class="w-4 h-4" aria-hidden="true" />
                        </Button>
                    </Tooltip>
                </div>
            </header>

            <main class="flex-1 min-w-0 flex flex-col">
                <div
                    v-if="maintenanceNotice"
                    role="status"
                    class="px-4 py-2 border-b border-[var(--warn-border)] bg-[var(--warn-bg)] text-[var(--warn-fg)] text-[12.5px] font-medium no-print"
                >
                    <strong class="mr-1">{{ systemName }}:</strong>{{ maintenanceNotice }}
                </div>
                <slot />
            </main>
        </div>

        <!-- Global Command Palette (Ctrl+K) & Toast Notification -->
        <CommandPalette
            v-model:open="commandOpen"
            :items="commandItems"
            placeholder="Ketik nama halaman, pengaturan, atau aksi cepat..."
        />
        <OnboardingTourModal
            :open="onboardingOpen"
            :is-bendahara="isBendahara"
            :school-name="schoolName"
            @close="finishOnboarding"
            @complete="finishOnboarding"
        />
        <Toast position="bottom-right" />
    </div>
</template>
