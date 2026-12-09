<script setup lang="ts">
import AppIcon from '@/components/AppIcon.vue';
import {
    UiAlert,
    UiBadge,
    UiBreadcrumb,
    UiButton,
    UiCard,
    UiCheckbox,
    UiCommandTrigger,
    UiDivider,
    UiDrawer,
    UiEmptyState,
    UiInput,
    UiKbd,
    UiModal,
    UiPagination,
    UiPopover,
    UiProgress,
    UiSelect,
    UiSkeleton,
    UiSwitch,
    UiTable,
    UiTabs,
    UiTextarea,
    UiTimeline,
    UiToast,
    UiTooltip,
} from '@/components/ui/kit';
import { useIconPack, type IconPack } from '@/composables/useIconPack';
import { useTableDensity } from '@/composables/useTableDensity';
import { useTheme } from '@/composables/useTheme';
import { Head } from '@inertiajs/vue3';
import { Moon, Plus, SlidersHorizontal, Sun } from 'lucide-vue-next';
import { ref } from 'vue';

const { theme, toggleTheme } = useTheme();
const { iconPack, setIconPack, options: iconPackOptions } = useIconPack();
const { density, setDensity } = useTableDensity();

const activeSection = ref('tokens');
const activeTabUnderline = ref('all');
const activeTabPills = ref('weekly');
const currentPage = ref(2);

const inputDefault = ref('SD Muhammadiyah Harapan');
const inputAmount = ref('150000');
const inputError = ref('0');
const selectValue = ref('bos');
const textareaValue = ref('Pembelian kertas HVS dan spidol papan tulis untuk kelas 4.');
const checkboxA = ref(true);
const checkboxB = ref(false);
const switchOcr = ref(false);
const switchFutureDate = ref(true);

const modalOpen = ref(false);
const drawerOpen = ref(false);
const toastOpen = ref(false);
const toastVariant = ref<'info' | 'success' | 'warning' | 'danger'>('success');
const alertVisible = ref(true);

const sectionTabs = [
    { key: 'tokens', label: 'Token & Aturan' },
    { key: 'primitives', label: 'Primitives' },
    { key: 'forms', label: 'Forms' },
    { key: 'overlays', label: 'Overlays' },
    { key: 'navigation', label: 'Navigation' },
    { key: 'data-display', label: 'DataDisplay' },
    { key: 'feedback', label: 'Feedback' },
];

const colorSwatches = [
    { name: 'Primary (Attio Blue)', token: '--btn-primary-bg', light: '#266DF0', dark: '#3B82F6', cls: 'bg-[var(--btn-primary-bg)]' },
    { name: 'Canvas', token: '--bg-canvas', light: '#FFFFFF', dark: '#0D0E10', cls: 'bg-[var(--bg-canvas)] border border-[var(--border-strong)]' },
    { name: 'Sidebar', token: '--bg-sidebar', light: '#FAFAFA', dark: '#111316', cls: 'bg-[var(--bg-sidebar)] border border-[var(--border-default)]' },
    { name: 'Subtle', token: '--bg-subtle', light: '#F4F5F7', dark: '#1C1F24', cls: 'bg-[var(--bg-subtle)] border border-[var(--border-default)]' },
    { name: 'Success / Kas Masuk', token: '--success-fg', light: '#047857', dark: '#34D399', cls: 'bg-[var(--success-fg)]' },
    { name: 'Warning / OCR Ragu', token: '--warn-border', light: '#F59E0B', dark: '#D97706', cls: 'bg-[var(--warn-border)]' },
    { name: 'Danger / Kas Keluar', token: '--out-fg', light: '#BE123C', dark: '#FB7185', cls: 'bg-[var(--out-fg)]' },
    { name: 'Info', token: '--info-fg', light: '#1D4ED8', dark: '#93C5FD', cls: 'bg-[var(--info-fg)]' },
];

const selectOptions = [
    { value: 'bos', label: 'Dana BOS' },
    { value: 'spp', label: 'SPP (Agregat Harian)' },
    { value: 'komite', label: 'Komite Sekolah' },
    { value: 'donasi', label: 'Donasi', disabled: true },
];

const sampleTimeline = [
    {
        id: 1,
        title: 'Transaksi dibuat',
        actor: 'Bendahara Utama',
        timestamp: '25 Des 2026, 09:15 WIB',
        description: 'Pembelian alat tulis senilai Rp420.000 dengan bukti terlampir.',
        tone: 'success' as const,
    },
    {
        id: 2,
        title: 'Nominal diperbarui',
        actor: 'Bendahara Cadangan',
        timestamp: '25 Des 2026, 10:02 WIB',
        description: 'Koreksi dari Rp400.000 menjadi Rp420.000 sesuai nota fisik.',
        tone: 'warning' as const,
    },
    {
        id: 3,
        title: 'Periode ditutup',
        actor: 'Bendahara Utama',
        timestamp: '25 Des 2026, 16:40 WIB',
        tone: 'brand' as const,
    },
];

function scrollToSection(key: string) {
    activeSection.value = key;
    document.getElementById(`section-${key}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function triggerToast(variant: 'info' | 'success' | 'warning' | 'danger') {
    toastVariant.value = variant;
    toastOpen.value = true;
}

function handleIconPackChange(event: Event) {
    setIconPack((event.target as HTMLSelectElement).value as IconPack);
}
</script>

<template>
    <Head title="UI-Kit Sandbox — Buku Kas Sekolah" />

    <div class="min-h-screen bg-[var(--bg-canvas)] text-[var(--text-primary)]">
        <!-- Sticky Topbar Kitchen Sink -->
        <header class="sticky top-0 z-30 border-b border-[var(--border-default)] bg-[var(--bg-canvas)]/95 backdrop-blur">
            <div class="max-w-6xl mx-auto px-4 md:px-6 h-14 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <AppIcon name="settings" :size="20" />
                    <div class="min-w-0">
                        <h1 class="text-[14.5px] font-semibold truncate">UI-Kit Sandbox &amp; Design System</h1>
                        <p class="text-[11px] text-[var(--text-muted)] truncate">Khusus environment local · Presisi Attio v2.2</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <select
                        :value="iconPack"
                        aria-label="Pilih paket ikon"
                        class="h-[var(--control-sm)] rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] px-2 text-[12px] font-medium text-[var(--text-primary)]"
                        @change="handleIconPackChange"
                    >
                        <option v-for="opt in iconPackOptions" :key="opt.value" :value="opt.value">
                            {{ opt.label }}
                        </option>
                    </select>

                    <UiButton
                        size="sm"
                        variant="secondary"
                        :aria-label="density === 'compact' ? 'Ubah ke nyaman' : 'Ubah ke padat'"
                        @click="setDensity(density === 'compact' ? 'comfortable' : 'compact')"
                    >
                        <template #icon-left>
                            <SlidersHorizontal class="w-3.5 h-3.5" aria-hidden="true" />
                        </template>
                        {{ density === 'compact' ? 'Padat' : 'Nyaman' }}
                    </UiButton>

                    <UiButton size="sm" variant="secondary" aria-label="Ganti tema terang atau gelap" @click="toggleTheme">
                        <template #icon-left>
                            <Sun v-if="theme === 'dark'" class="w-3.5 h-3.5" aria-hidden="true" />
                            <Moon v-else class="w-3.5 h-3.5" aria-hidden="true" />
                        </template>
                        {{ theme === 'dark' ? 'Terang' : 'Gelap' }}
                    </UiButton>
                </div>
            </div>

            <div class="max-w-6xl mx-auto px-4 md:px-6">
                <UiTabs :model-value="activeSection" :items="sectionTabs" @update:model-value="scrollToSection" />
            </div>
        </header>

        <main class="max-w-6xl mx-auto px-4 md:px-6 py-8 space-y-10">
            <!-- Bagian 0: Token & Aturan Desain -->
            <section id="section-tokens" class="space-y-4 scroll-mt-28">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight">0. Token Desain &amp; Aturan v2.2</h2>
                    <p class="text-[13px] text-[var(--text-secondary)]">
                        Hasil ekstraksi dan standarisasi token dari CSS variables, Tailwind config, dan seluruh halaman M1–M3.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <UiAlert variant="info" title="Aturan Ikon: Tanpa ASCII / Emoji">
                        Seluruh ikon UI wajib memakai kombinasi vektor: <strong>&lt;AppIcon&gt;</strong> (@icons-d2/vue) untuk fitur/navigasi/KPI/empty state, dan <strong>lucide-vue-next</strong> untuk ikon kontrol mikro.
                    </UiAlert>
                    <UiAlert variant="warning" title="Aturan Tipografi: Batasi font-mono">
                        Gunakan <strong>Inter + tabular-nums</strong> untuk nominal, tanggal, ID, dan nomor bukti. <code>font-mono</code> hanya untuk blok kode/JSON dan chip <code>&lt;UiKbd&gt;</code>.
                    </UiAlert>
                </div>

                <UiCard>
                    <template #header>
                        <h3 class="text-[13.5px] font-semibold">Palet Warna Semantik</h3>
                    </template>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div v-for="swatch in colorSwatches" :key="swatch.token" class="space-y-1.5">
                            <div class="h-12 rounded-[var(--radius-sm)]" :class="swatch.cls" />
                            <div class="text-[12px] font-semibold">{{ swatch.name }}</div>
                            <div class="text-[11px] text-[var(--text-muted)] tabular-nums">
                                {{ theme === 'dark' ? swatch.dark : swatch.light }}
                            </div>
                        </div>
                    </div>
                </UiCard>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <UiCard>
                        <template #header><h3 class="text-[13px] font-semibold">Skala Radius</h3></template>
                        <div class="space-y-2.5 text-[12px]">
                            <div class="flex items-center justify-between"><span class="px-2 py-1 bg-[var(--bg-subtle)] border rounded-[4px]">xs</span><span class="text-[var(--text-muted)] tabular-nums">4px (kbd, checkbox)</span></div>
                            <div class="flex items-center justify-between"><span class="px-2 py-1 bg-[var(--bg-subtle)] border rounded-[6px]">sm</span><span class="text-[var(--text-muted)] tabular-nums">6px (button, input)</span></div>
                            <div class="flex items-center justify-between"><span class="px-2 py-1 bg-[var(--bg-subtle)] border rounded-[8px]">md</span><span class="text-[var(--text-muted)] tabular-nums">8px (alert, popover)</span></div>
                            <div class="flex items-center justify-between"><span class="px-2 py-1 bg-[var(--bg-subtle)] border rounded-[10px]">lg</span><span class="text-[var(--text-muted)] tabular-nums">10px (card, table)</span></div>
                            <div class="flex items-center justify-between"><span class="px-2 py-1 bg-[var(--bg-subtle)] border rounded-[12px]">xl</span><span class="text-[var(--text-muted)] tabular-nums">12px (modal)</span></div>
                        </div>
                    </UiCard>

                    <UiCard>
                        <template #header><h3 class="text-[13px] font-semibold">Skala Elevasi (Shadow)</h3></template>
                        <div class="space-y-3 text-[12px]">
                            <div class="p-2.5 rounded-[var(--radius-sm)] border bg-[var(--bg-surface)] shadow-attio-xs">shadow-attio-xs</div>
                            <div class="p-2.5 rounded-[var(--radius-sm)] border bg-[var(--bg-surface)] shadow-attio-sm">shadow-attio-sm</div>
                            <div class="p-2.5 rounded-[var(--radius-md)] border bg-[var(--bg-surface)] shadow-attio-popover">shadow-attio-popover</div>
                            <div class="p-2.5 rounded-[var(--radius-md)] border bg-[var(--bg-surface)] shadow-attio-modal">shadow-attio-modal</div>
                        </div>
                    </UiCard>

                    <UiCard>
                        <template #header><h3 class="text-[13px] font-semibold">Kombinasi Ikon Fitur (&lt;AppIcon&gt;)</h3></template>
                        <div class="grid grid-cols-4 gap-3 place-items-center py-2">
                            <AppIcon name="dashboard" :size="24" />
                            <AppIcon name="cash-in" :size="24" />
                            <AppIcon name="cash-out" :size="24" />
                            <AppIcon name="ledger" :size="24" />
                            <AppIcon name="scan" :size="24" />
                            <AppIcon name="report" :size="24" />
                            <AppIcon name="audit" :size="24" />
                            <AppIcon name="lock" :size="24" />
                        </div>
                    </UiCard>
                </div>
            </section>

            <UiDivider />

            <!-- Bagian 1: Primitives -->
            <section id="section-primitives" class="space-y-4 scroll-mt-28">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight">1. Primitives</h2>
                    <p class="text-[13px] text-[var(--text-secondary)]"><code>UiButton</code>, <code>UiCard</code>, <code>UiDivider</code>, dan <code>UiKbd</code> beserta state interaktif.</p>
                </div>

                <UiCard>
                    <template #header><h3 class="text-[13.5px] font-semibold">UiButton — Varian, Ukuran, &amp; State</h3></template>
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <UiButton variant="primary">
                                <template #icon-left><Plus class="w-3.5 h-3.5" aria-hidden="true" /></template>
                                Primary Default
                            </UiButton>
                            <UiButton variant="secondary">Secondary</UiButton>
                            <UiButton variant="ghost">Ghost</UiButton>
                            <UiButton variant="danger">Danger</UiButton>
                            <UiButton variant="primary" loading>Loading</UiButton>
                            <UiButton variant="secondary" disabled>Disabled</UiButton>
                            <UiButton variant="primary" class="ring-focus">Focus Ring</UiButton>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <UiButton size="sm" variant="secondary">Small (28px)</UiButton>
                            <UiButton size="md" variant="secondary">Medium (36px)</UiButton>
                            <UiButton size="lg" variant="secondary">Large (44px Mobile)</UiButton>
                        </div>
                    </div>
                </UiCard>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <UiCard variant="interactive">
                        <template #header><h3 class="text-[13px] font-semibold">UiCard (Interactive Hover)</h3></template>
                        <p class="text-[13px] text-[var(--text-secondary)]">Arahkan kursor untuk menguji state hover halus tanpa bayangan berat.</p>
                        <template #footer>
                            <span class="text-[12px] text-[var(--text-muted)]">Footer card opsional</span>
                        </template>
                    </UiCard>

                    <UiCard variant="subtle">
                        <template #header><h3 class="text-[13px] font-semibold">UiKbd &amp; UiDivider</h3></template>
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center gap-2 text-[12.5px]">
                                <span>Surface:</span>
                                <UiKbd>G</UiKbd>
                                <span class="text-[var(--text-muted)]">lalu</span>
                                <UiKbd>B</UiKbd>
                                <UiDivider orientation="vertical" />
                                <span>Tooltip:</span>
                                <span class="inline-flex items-center gap-1 rounded-[var(--radius-sm)] bg-[var(--tooltip-bg)] px-2 py-1">
                                    <UiKbd variant="tooltip">Ctrl</UiKbd>
                                    <UiKbd variant="tooltip">K</UiKbd>
                                </span>
                            </div>
                            <UiDivider label="atau lanjutkan manual" />
                        </div>
                    </UiCard>
                </div>
            </section>

            <UiDivider />

            <!-- Bagian 2: Forms -->
            <section id="section-forms" class="space-y-4 scroll-mt-28">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight">2. Forms</h2>
                    <p class="text-[13px] text-[var(--text-secondary)]">Kontrol input lengkap dalam state default, locked, disabled, dan error.</p>
                </div>

                <UiCard>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <UiInput
                            id="kit-input-default"
                            v-model="inputDefault"
                            label="Nama Sekolah (Default)"
                            required
                            hint="Tampil di kop laporan bulanan dan PDF."
                        />
                        <UiInput
                            id="kit-input-amount"
                            v-model="inputAmount"
                            type="number"
                            label="Nominal Rupiah (tabular-nums)"
                            tabular-nums
                            hint="Rp bulat tanpa desimal."
                        />
                        <UiInput
                            id="kit-input-locked"
                            model-value="15000000"
                            label="Saldo Awal Terkunci (BR-12)"
                            locked
                            tabular-nums
                            hint="Terkunci otomatis setelah ada transaksi."
                        />
                        <UiInput
                            id="kit-input-error"
                            v-model="inputError"
                            label="Contoh State Error (BR-01)"
                            tabular-nums
                            error="Nominal transaksi harus lebih dari 0 Rupiah."
                        />
                        <UiSelect
                            id="kit-select"
                            v-model="selectValue"
                            label="Sumber Dana (UiSelect)"
                            :options="selectOptions"
                            required
                        />
                        <UiSelect
                            id="kit-select-disabled"
                            v-model="selectValue"
                            label="Select Disabled"
                            :options="selectOptions"
                            disabled
                        />
                        <div class="md:col-span-2">
                            <UiTextarea
                                id="kit-textarea"
                                v-model="textareaValue"
                                label="Uraian Transaksi (UiTextarea)"
                                :rows="2"
                                hint="Maksimal 500 karakter."
                            />
                        </div>
                        <div class="space-y-3">
                            <UiCheckbox id="kit-cb-a" v-model="checkboxA" label="Saya sudah mencocokkan draf dengan bukti" description="Wajib dicentang sebelum menyimpan hasil OCR (FR-OCR-08)." />
                            <UiCheckbox id="kit-cb-b" v-model="checkboxB" label="Checkbox Disabled" disabled />
                        </div>
                        <div class="space-y-3">
                            <UiSwitch id="kit-sw-ocr" v-model="switchOcr" label="Aktifkan Pindai OCR" description="Saat nonaktif, unggah foto tetap jalan secara manual." />
                            <UiSwitch id="kit-sw-future" v-model="switchFutureDate" label="Izinkan tanggal masa depan" />
                        </div>
                    </div>
                </UiCard>
            </section>

            <UiDivider />

            <!-- Bagian 3: Overlays -->
            <section id="section-overlays" class="space-y-4 scroll-mt-28">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight">3. Overlays</h2>
                    <p class="text-[13px] text-[var(--text-secondary)]"><code>UiModal</code>, <code>UiDrawer</code>, <code>UiPopover</code>, dan <code>UiTooltip</code> kapsul gelap Attio.</p>
                </div>

                <UiCard>
                    <div class="flex flex-wrap items-center gap-3">
                        <UiButton variant="primary" @click="modalOpen = true">Buka UiModal</UiButton>
                        <UiButton variant="secondary" @click="drawerOpen = true">Buka UiDrawer</UiButton>

                        <UiPopover>
                            <template #trigger>
                                <UiButton variant="secondary">Buka UiPopover</UiButton>
                            </template>
                            <div class="space-y-1 text-[12.5px]">
                                <div class="px-2 py-1 font-semibold text-[var(--text-muted)] text-[11px]">Aksi Cepat</div>
                                <button type="button" class="w-full text-left px-2 py-1.5 rounded hover:bg-[var(--bg-hover)]">Catat Kas Masuk</button>
                                <button type="button" class="w-full text-left px-2 py-1.5 rounded hover:bg-[var(--bg-hover)]">Catat Kas Keluar</button>
                                <button type="button" class="w-full text-left px-2 py-1.5 rounded hover:bg-[var(--bg-hover)]">Ekspor Laporan PDF</button>
                            </div>
                        </UiPopover>

                        <UiTooltip text="Buka halaman Buku Kas" :keys="['G', 'B']" position="top">
                            <UiButton variant="ghost">Hover untuk UiTooltip</UiButton>
                        </UiTooltip>
                    </div>
                </UiCard>
            </section>

            <UiDivider />

            <!-- Bagian 4: Navigation -->
            <section id="section-navigation" class="space-y-4 scroll-mt-28">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight">4. Navigation</h2>
                    <p class="text-[13px] text-[var(--text-secondary)]"><code>UiTabs</code>, <code>UiBreadcrumb</code>, <code>UiPagination</code>, dan <code>UiCommandTrigger</code>.</p>
                </div>

                <UiCard class="space-y-5">
                    <UiBreadcrumb
                        :items="[
                            { label: 'Buku Kas', href: '/buku-kas' },
                            { label: 'Desember 2026' },
                            { label: 'Detail BKK-2612-001' },
                        ]"
                    />

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-center">
                        <UiTabs
                            v-model="activeTabUnderline"
                            :items="[
                                { key: 'all', label: 'Semua', badge: 16 },
                                { key: 'in', label: 'Kas Masuk', badge: 6 },
                                { key: 'out', label: 'Kas Keluar', badge: 10 },
                                { key: 'locked', label: 'Terkunci', disabled: true },
                            ]"
                        />
                        <div class="flex md:justify-end">
                            <UiTabs
                                v-model="activeTabPills"
                                variant="pills"
                                :items="[
                                    { key: 'weekly', label: 'Mingguan' },
                                    { key: 'monthly', label: '6 Bulan' },
                                ]"
                            />
                        </div>
                    </div>

                    <div class="max-w-xs">
                        <UiCommandTrigger @trigger="triggerToast('info')" />
                    </div>

                    <UiPagination v-model:current-page="currentPage" :total-pages="5" :total-items="118" />
                </UiCard>
            </section>

            <UiDivider />

            <!-- Bagian 5: DataDisplay -->
            <section id="section-data-display" class="space-y-4 scroll-mt-28">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight">5. DataDisplay</h2>
                    <p class="text-[13px] text-[var(--text-secondary)]"><code>UiBadge</code>, <code>UiTable</code>, <code>UiEmptyState</code>, dan <code>UiTimeline</code>.</p>
                </div>

                <UiCard>
                    <div class="flex flex-wrap items-center gap-2">
                        <UiBadge variant="neutral" dot>Netral</UiBadge>
                        <UiBadge variant="brand" dot>Dana BOS</UiBadge>
                        <UiBadge variant="success" dot>Kas Masuk</UiBadge>
                        <UiBadge variant="warning" dot>Perlu Diperiksa</UiBadge>
                        <UiBadge variant="danger" dot>Kas Keluar</UiBadge>
                        <UiBadge variant="success" size="md">Ukuran Sedang</UiBadge>
                    </div>
                </UiCard>

                <UiTable :density="density">
                    <template #head>
                        <tr>
                            <th>Tanggal</th>
                            <th>No. Bukti</th>
                            <th>Uraian</th>
                            <th>Sumber Dana</th>
                            <th class="text-right">Nominal</th>
                        </tr>
                    </template>
                    <tr>
                        <td class="tabular-nums">25 Des 2026</td>
                        <td class="tabular-nums font-medium text-[var(--link-fg)]">BKM-2612-001</td>
                        <td>Penerimaan SPP agregat harian</td>
                        <td><UiBadge variant="success">SPP</UiBadge></td>
                        <td class="text-right tabular-nums font-semibold text-[var(--success-fg)]">+Rp2.400.000</td>
                    </tr>
                    <tr>
                        <td class="tabular-nums">25 Des 2026</td>
                        <td class="tabular-nums font-medium text-[var(--link-fg)]">BKK-2612-001</td>
                        <td>Pembelian kertas HVS &amp; tinta printer</td>
                        <td><UiBadge variant="brand">BOS</UiBadge></td>
                        <td class="text-right tabular-nums font-semibold text-[var(--out-fg)]">-Rp420.000</td>
                    </tr>
                    <template #footer>
                        <span class="text-[var(--text-secondary)]">2 baris contoh (Mode: {{ density === 'compact' ? 'Padat' : 'Nyaman' }})</span>
                        <span class="font-semibold tabular-nums">Saldo Bersih: Rp1.980.000</span>
                    </template>
                </UiTable>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <UiCard>
                        <UiEmptyState
                            title="Belum ada transaksi periode ini"
                            description="Ikon ilustrasi otomatis mengikuti paket ikon yang dipilih di topbar (default Sticker)."
                        >
                            <template #action>
                                <UiButton variant="primary" size="sm">Tambah Transaksi</UiButton>
                            </template>
                        </UiEmptyState>
                    </UiCard>
                    <UiCard>
                        <template #header><h3 class="text-[13.5px] font-semibold">UiTimeline (Audit Trail)</h3></template>
                        <UiTimeline :items="sampleTimeline" />
                    </UiCard>
                </div>
            </section>

            <UiDivider />

            <!-- Bagian 6: Feedback -->
            <section id="section-feedback" class="space-y-4 scroll-mt-28">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight">6. Feedback</h2>
                    <p class="text-[13px] text-[var(--text-secondary)]"><code>UiAlert</code>, <code>UiToast</code>, <code>UiSkeleton</code>, dan <code>UiProgress</code>.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <UiAlert v-if="alertVisible" variant="info" title="Informasi" dismissible @dismiss="alertVisible = false">
                        Penerimaan SPP dicatat agregat per hari (BR-14).
                    </UiAlert>
                    <UiAlert variant="success" title="Berhasil Disimpan">Transaksi berhasil ditambahkan ke Buku Kas.</UiAlert>
                    <UiAlert variant="warning" title="Perlu Diperiksa">Keyakinan OCR di bawah ambang 0,75 pada field total.</UiAlert>
                    <UiAlert variant="danger" title="Periode Terkunci">Tidak dapat mengubah transaksi pada periode yang ditutup (BR-04).</UiAlert>
                </div>

                <UiCard>
                    <div class="flex flex-wrap items-center gap-2 mb-5">
                        <UiButton size="sm" @click="triggerToast('info')">Toast Info</UiButton>
                        <UiButton size="sm" @click="triggerToast('success')">Toast Success</UiButton>
                        <UiButton size="sm" @click="triggerToast('warning')">Toast Warning</UiButton>
                        <UiButton size="sm" @click="triggerToast('danger')">Toast Danger</UiButton>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-3">
                            <div class="text-[12px] font-semibold text-[var(--text-secondary)]">UiProgress</div>
                            <UiProgress :value="68" label="Kelengkapan bukti pengeluaran" variant="success" />
                            <UiProgress :value="42" label="Kuota scan OCR bulan ini" variant="brand" />
                            <UiProgress indeterminate label="Memproses gambar kuitansi..." variant="warning" />
                        </div>

                        <div class="space-y-3">
                            <div class="text-[12px] font-semibold text-[var(--text-secondary)]">UiSkeleton (Loading State)</div>
                            <div class="flex items-center gap-3">
                                <UiSkeleton variant="avatar" />
                                <div class="flex-1 space-y-2">
                                    <UiSkeleton variant="title" />
                                    <UiSkeleton variant="text" :lines="2" />
                                </div>
                            </div>
                            <UiSkeleton variant="row" />
                        </div>
                    </div>
                </UiCard>
            </section>
        </main>

        <!-- Overlays Interaktif -->
        <UiModal
            :open="modalOpen"
            title="Contoh UiModal"
            description="Mendukung tombol Escape dan klik area latar untuk menutup."
            @close="modalOpen = false"
        >
            <p class="text-[13px] text-[var(--text-secondary)]">
                Seluruh dialog konfirmasi Void, peringatan Kas Tunai negatif, dan form CRUD akan bermigrasi menggunakan komponen ini pada tahap hardening berikutnya.
            </p>
            <template #footer>
                <UiButton variant="secondary" @click="modalOpen = false">Tutup</UiButton>
                <UiButton variant="primary" @click="modalOpen = false; triggerToast('success')">Konfirmasi</UiButton>
            </template>
        </UiModal>

        <UiDrawer :open="drawerOpen" title="Contoh UiDrawer" @close="drawerOpen = false">
            <p class="text-[13px] text-[var(--text-secondary)]">
                Panel geser untuk detail cepat, filter lanjutan, atau menu navigasi mobile.
            </p>
            <template #footer>
                <UiButton variant="secondary" block @click="drawerOpen = false">Tutup Drawer</UiButton>
            </template>
        </UiDrawer>

        <UiToast
            :open="toastOpen"
            :variant="toastVariant"
            title="Notifikasi Sandbox"
            message="Komponen UiToast tampil dengan role='status' dan aria-live='polite'."
            @close="toastOpen = false"
        />
    </div>
</template>
