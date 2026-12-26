<script setup lang="ts">
import { Button } from '@/components/ui/kit';
import { Link } from '@inertiajs/vue3';
import { CheckCircle2, FileSpreadsheet, X } from 'lucide-vue-next';

defineProps<{
    periodLabel: string;
    periodCode: string;
}>();

const emit = defineEmits<{
    (e: 'dismiss'): void;
}>();

const confettiDots = [
    { left: '6%', color: '#10b981', delay: '0s', tx: '-14px', ty: '-22px' },
    { left: '14%', color: '#266df0', delay: '0.06s', tx: '10px', ty: '-28px' },
    { left: '24%', color: '#f59e0b', delay: '0.1s', tx: '-8px', ty: '-18px' },
    { left: '34%', color: '#34d399', delay: '0.04s', tx: '14px', ty: '-26px' },
    { left: '46%', color: '#60a5fa', delay: '0.12s', tx: '-12px', ty: '-24px' },
    { left: '56%', color: '#f43f5e', delay: '0.08s', tx: '8px', ty: '-20px' },
    { left: '66%', color: '#10b981', delay: '0.02s', tx: '-10px', ty: '-28px' },
    { left: '74%', color: '#fbbf24', delay: '0.14s', tx: '12px', ty: '-22px' },
    { left: '82%', color: '#266df0', delay: '0.05s', tx: '-16px', ty: '-24px' },
    { left: '90%', color: '#34d399', delay: '0.09s', tx: '10px', ty: '-18px' },
    { left: '19%', color: '#8b5cf6', delay: '0.11s', tx: '6px', ty: '-25px' },
    { left: '61%', color: '#3b82f6', delay: '0.03s', tx: '-6px', ty: '-23px' },
];
</script>

<template>
    <div
        role="status"
        class="relative overflow-hidden rounded-[var(--radius-lg)] border border-[var(--success-border)] bg-[var(--success-bg)] p-4 flex flex-wrap items-center justify-between gap-3"
    >
        <!-- Partikel Konfeti Halus (CSS murni, otomatis nonaktif jika prefers-reduced-motion) -->
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <span
                v-for="(dot, idx) in confettiDots"
                :key="idx"
                class="confetti-dot absolute bottom-2 w-2 h-2 rounded-full"
                :style="{
                    left: dot.left,
                    backgroundColor: dot.color,
                    animationDelay: dot.delay,
                    '--tx': dot.tx,
                    '--ty': dot.ty,
                }"
            />
        </div>

        <div class="relative z-10 flex items-start gap-3 min-w-0">
            <div class="w-9 h-9 rounded-full bg-emerald-500 text-white grid place-items-center shrink-0 shadow-sm">
                <CheckCircle2 class="w-5 h-5" aria-hidden="true" />
            </div>
            <div class="min-w-0">
                <div class="text-[13.5px] font-semibold text-[var(--success-fg)]">
                    Periode {{ periodLabel }} berhasil ditutup!
                </div>
                <p class="text-[12px] text-[var(--text-secondary)] mt-0.5">
                    Seluruh catatan pada bulan ini kini terkunci aman dan siap dicetak sebagai laporan resmi sekolah.
                </p>
            </div>
        </div>

        <div class="relative z-10 flex items-center gap-2 shrink-0">
            <Link :href="`/laporan/bulanan?period=${periodCode}`">
                <Button variant="primary" size="sm">
                    <template #icon-left>
                        <FileSpreadsheet class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    Lihat Laporan Bulanan
                </Button>
            </Link>
            <Button
                variant="ghost"
                size="icon"
                class="!h-8 !w-8"
                aria-label="Tutup pesan"
                @click="emit('dismiss')"
            >
                <X class="w-4 h-4" aria-hidden="true" />
            </Button>
        </div>
    </div>
</template>

<style scoped>
@keyframes confetti-burst {
    0% {
        opacity: 0;
        transform: translate(0, 0) scale(0.5);
    }
    20% {
        opacity: 0.95;
    }
    100% {
        opacity: 0;
        transform: translate(var(--tx, 0px), var(--ty, -24px)) scale(1.1);
    }
}

.confetti-dot {
    opacity: 0;
    animation: confetti-burst 2.1s ease-out 1 forwards;
}

@media (prefers-reduced-motion: reduce) {
    .confetti-dot {
        display: none;
    }
}
</style>
