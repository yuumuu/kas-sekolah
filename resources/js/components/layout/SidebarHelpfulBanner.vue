<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Keyboard, Presentation, Quote, RefreshCw, ScanLine, ShieldCheck, Sparkles, X } from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        isBendahara: boolean;
        ocrEnabled: boolean;
        loginNonce?: string;
    }>(),
    {
        loginNonce: '',
    },
);

const emit = defineEmits<{
    (e: 'open-command'): void;
}>();

const DISMISS_KEY = 'kas_sidebar_banner_dismissed_nonce';
const LEGACY_DISMISS_KEY = 'kas_sidebar_banner_dismissed';

interface BannerItem {
    id: string;
    badge: string;
    text: string;
    icon: 'ocr' | 'command' | 'quote' | 'shortcut' | 'reader' | 'presentation';
    actionLabel?: string;
    href?: string;
    actionType?: 'command';
}

const items = computed<BannerItem[]>(() => {
    if (!props.isBendahara) {
        return [
            {
                id: 'reader-mode',
                badge: 'Info Akses',
                text: 'Mode Hanya Lihat aktif. Laporan dan Buku Kas selalu tersaji langsung sesuai catatan terbaru.',
                icon: 'reader',
            },
            {
                id: 'reader-presentation',
                badge: 'Presentasi',
                text: 'Mau paparkan kondisi kas ke kepala sekolah atau komite? Buka mode slide presentasi interaktif.',
                icon: 'presentation',
                actionLabel: 'Buka Presentasi',
                href: '/presentasi',
            },
            {
                id: 'reader-cmd',
                badge: 'Tips Cepat',
                text: 'Tekan Ctrl+K untuk langsung menuju Laporan Bulanan atau Riwayat Aktivitas.',
                icon: 'command',
                actionLabel: 'Buka Pencarian',
                actionType: 'command',
            },
            {
                id: 'reader-quote',
                badge: 'Catatan',
                text: 'Transparansi dimulai dari angka yang jelas dan bukti yang terawat.',
                icon: 'quote',
            },
        ];
    }

    return [
        {
            id: 'ocr-status',
            badge: props.ocrEnabled ? 'OCR Aktif' : 'Mode Manual',
            text: props.ocrEnabled
                ? 'Foto kuitansi siap dipindai otomatis hingga 5 lembar sekaligus.'
                : 'OCR cloud nonaktif. Foto bukti tetap dapat diunggah untuk input manual.',
            icon: 'ocr',
            actionLabel: 'Pindai Kuitansi',
            href: '/scans/create',
        },
        {
            id: 'presentation-deck',
            badge: 'Presentasi',
            text: 'Mau paparkan kondisi kas ke kepala sekolah atau komite? Buka mode slide presentasi interaktif.',
            icon: 'presentation',
            actionLabel: 'Buka Presentasi',
            href: '/presentasi',
        },
        {
            id: 'tip-command',
            badge: 'Tips Cepat',
            text: 'Tekan Ctrl+K untuk mencari menu atau mencatat transaksi lebih cepat.',
            icon: 'command',
            actionLabel: 'Coba Sekarang',
            actionType: 'command',
        },
        {
            id: 'quote-audit',
            badge: 'Quote Kas',
            text: 'Catatan kas yang rapi hari ini adalah ketenangan audit esok hari.',
            icon: 'quote',
        },
        {
            id: 'quote-trust',
            badge: 'Quote Kas',
            text: 'Satu bukti kuitansi menjaga kepercayaan seluruh warga sekolah.',
            icon: 'quote',
        },
        {
            id: 'tip-sidebar',
            badge: 'Pintasan',
            text: 'Tekan Ctrl+B untuk melipat sidebar saat membaca tabel Buku Kas lebar.',
            icon: 'shortcut',
        },
    ];
});

const dismissed = ref(false);
const activeIndex = ref(0);

const currentBanner = computed<BannerItem | null>(() => {
    const list = items.value;
    if (list.length === 0) return null;
    return list[activeIndex.value % list.length];
});

function currentNonceValue(): string {
    return props.loginNonce || '1';
}

function randomizeBanner() {
    if (items.value.length > 1) {
        activeIndex.value = Math.floor(Math.random() * items.value.length);
    }
}

function syncBannerVisibility() {
    try {
        window.sessionStorage.removeItem(LEGACY_DISMISS_KEY);
        if (window.sessionStorage.getItem(DISMISS_KEY) === currentNonceValue()) {
            dismissed.value = true;
            return;
        }
    } catch {
        // Abaikan error storage.
    }

    dismissed.value = false;
    randomizeBanner();
}

function shuffleBanner() {
    const list = items.value;
    if (list.length <= 1) return;
    let next = activeIndex.value;
    while (next === activeIndex.value) {
        next = Math.floor(Math.random() * list.length);
    }
    activeIndex.value = next;
}

function dismissBanner() {
    dismissed.value = true;
    try {
        window.sessionStorage.setItem(DISMISS_KEY, currentNonceValue());
    } catch {
        // Abaikan jika sessionStorage dibatasi.
    }
}

function iconFor(type: BannerItem['icon']) {
    if (type === 'ocr') return ScanLine;
    if (type === 'command') return Sparkles;
    if (type === 'shortcut') return Keyboard;
    if (type === 'reader') return ShieldCheck;
    if (type === 'presentation') return Presentation;
    return Quote;
}

onMounted(syncBannerVisibility);
watch(() => props.loginNonce, syncBannerVisibility);
</script>

<template>
    <div
        v-if="!dismissed && currentBanner"
        class="rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-2.5 text-[11.5px] space-y-1.5"
    >
        <div class="flex items-center justify-between gap-1.5">
            <span class="inline-flex items-center gap-1.5 font-semibold text-[var(--text-primary)]">
                <component
                    :is="iconFor(currentBanner.icon)"
                    class="w-3.5 h-3.5 text-[var(--brand-accent)] shrink-0"
                    aria-hidden="true"
                />
                <span>{{ currentBanner.badge }}</span>
            </span>

            <div class="inline-flex items-center gap-0.5 shrink-0">
                <button
                    type="button"
                    aria-label="Ganti info banner"
                    title="Tampilkan info lain"
                    class="p-1 rounded-[var(--radius-xs)] text-[var(--text-muted)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                    @click="shuffleBanner"
                >
                    <RefreshCw class="w-3 h-3" aria-hidden="true" />
                </button>
                <button
                    type="button"
                    aria-label="Tutup banner"
                    title="Tutup sementara"
                    class="p-1 rounded-[var(--radius-xs)] text-[var(--text-muted)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                    @click="dismissBanner"
                >
                    <X class="w-3 h-3" aria-hidden="true" />
                </button>
            </div>
        </div>

        <p class="text-[11px] leading-relaxed text-[var(--text-secondary)]">
            {{ currentBanner.text }}
        </p>

        <Link
            v-if="currentBanner.href && currentBanner.actionLabel"
            :href="currentBanner.href"
            class="inline-flex items-center text-[11px] font-semibold text-[var(--link-fg)] hover:underline"
        >
            {{ currentBanner.actionLabel }}
        </Link>
        <button
            v-else-if="currentBanner.actionType === 'command' && currentBanner.actionLabel"
            type="button"
            class="inline-flex items-center text-[11px] font-semibold text-[var(--link-fg)] hover:underline"
            @click="emit('open-command')"
        >
            {{ currentBanner.actionLabel }}
        </button>
    </div>
</template>
