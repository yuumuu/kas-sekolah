<script setup lang="ts">
import type { AppIconName } from '@/components/iconRegistry';
import { Button, Modal, StickerIcon } from '@/components/ui/kit';
import { ArrowLeft, ArrowRight, CheckCircle2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    open: boolean;
    isBendahara: boolean;
    schoolName: string;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'complete'): void;
}>();

interface TourStep {
    sticker: AppIconName;
    badge: string;
    title: string;
    description: string;
    tip: string;
}

const currentIndex = ref(0);

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            currentIndex.value = 0;
        }
    },
);

const steps = computed<TourStep[]>(() => [
    {
        sticker: 'dashboard',
        badge: 'Langkah 1 dari 4',
        title: `Selamat Datang di ${props.schoolName}`,
        description:
            'Di halaman Dashboard, Anda langsung melihat Saldo Akhir, Kas Masuk, Kas Keluar, indikator Kesehatan Kas, serta grafik arus kas bulanan dalam satu pandangan.',
        tip: 'Arahkan kursor ke grafik mana saja untuk membaca angka detailnya.',
    },
    {
        sticker: 'scan',
        badge: 'Langkah 2 dari 4',
        title: props.isBendahara ? 'Catat Transaksi & Foto Kuitansi' : 'Pantau Bukti Transaksi Secara Langsung',
        description: props.isBendahara
            ? 'Gunakan tombol Tambah Transaksi untuk input manual, Transfer untuk pindah dana antar akun, atau Pindai Kuitansi untuk memfoto hingga 5 nota sekaligus.'
            : 'Sebagai akun Pembaca, Anda dapat melihat seluruh catatan kas, foto kuitansi, dan laporan tanpa khawatir mengubah angka secara tidak sengaja.',
        tip: props.isBendahara
            ? 'Nomor bukti dibuat otomatis jika kolomnya dibiarkan kosong.'
            : 'Gunakan pintasan Ctrl+K kapan saja untuk berpindah menu dengan cepat.',
    },
    {
        sticker: 'ledger',
        badge: 'Langkah 3 dari 4',
        title: 'Buku Kas, Anggaran & Galeri Bukti',
        description:
            'Saldo berjalan di Buku Kas dihitung otomatis. Pantau serapan belanja di menu Anggaran dengan penanda warna (Aman, Mendekati Batas, Melebihi Pagu) dan lihat semua foto nota di Galeri Bukti.',
        tip: 'Tekan Ctrl+B untuk melipat sidebar bila ingin melihat tabel Buku Kas lebih lega.',
    },
    {
        sticker: 'report',
        badge: 'Langkah 4 dari 4',
        title: 'Laporan Siap Cetak & Slide Presentasi',
        description:
            'Terbitkan Laporan Bulanan dalam format PDF (tegak atau mendatar lengkap dengan lampiran foto) maupun Excel. Untuk rapat komite, buka menu Presentasi agar data tampil dalam format slide.',
        tip: 'Anda bisa mengulangi panduan ini kapan saja melalui menu Profil > Preferensi Sistem.',
    },
]);

const activeStep = computed(() => steps.value[currentIndex.value]);
const isFirst = computed(() => currentIndex.value === 0);
const isLast = computed(() => currentIndex.value === steps.value.length - 1);

function handleSkip() {
    emit('close');
}

function handleNext() {
    if (isLast.value) {
        emit('complete');
        return;
    }
    currentIndex.value++;
}

function handlePrev() {
    if (!isFirst.value) {
        currentIndex.value--;
    }
}
</script>

<template>
    <Modal
        :open="open"
        title="Panduan Singkat Buku Kas Sekolah"
        size="md"
        @close="handleSkip"
    >
        <div class="py-2 space-y-5">
            <div class="flex flex-col items-center text-center gap-3 px-2">
                <div class="w-20 h-20 rounded-2xl bg-[var(--bg-subtle)] border border-[var(--border-default)] flex items-center justify-center">
                    <StickerIcon :name="activeStep.sticker" size="lg" />
                </div>

                <span class="inline-flex items-center rounded-full border border-[var(--brand-accent-border)] bg-[var(--brand-accent-soft)] px-2.5 py-0.5 text-[11px] font-semibold text-[var(--link-fg)]">
                    {{ activeStep.badge }}
                </span>

                <h3 class="text-lg font-semibold text-[var(--text-primary)] leading-snug">
                    {{ activeStep.title }}
                </h3>

                <p class="text-[13.5px] leading-relaxed text-[var(--text-secondary)] max-w-md">
                    {{ activeStep.description }}
                </p>

                <div class="w-full max-w-md rounded-[var(--radius-md)] border border-[var(--border-subtle)] bg-[var(--bg-subtle)] px-3.5 py-2.5 text-[12px] text-[var(--text-secondary)] flex items-start gap-2 text-left">
                    <CheckCircle2 class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5" aria-hidden="true" />
                    <span><strong>Tips:</strong> {{ activeStep.tip }}</span>
                </div>
            </div>

            <div class="flex items-center justify-center gap-2" role="tablist" aria-label="Tahap panduan">
                <button
                    v-for="(step, idx) in steps"
                    :key="step.title"
                    type="button"
                    role="tab"
                    :aria-selected="currentIndex === idx"
                    :aria-label="`Langkah ${idx + 1}`"
                    class="h-2 rounded-full transition-all duration-200"
                    :class="currentIndex === idx
                        ? 'w-7 bg-[var(--brand-accent)]'
                        : 'w-2 bg-[var(--border-strong)] hover:bg-[var(--text-muted)]'"
                    @click="currentIndex = idx"
                />
            </div>
        </div>

        <template #footer>
            <div class="w-full flex items-center justify-between gap-2">
                <Button variant="ghost" size="sm" @click="handleSkip">
                    Lewati
                </Button>

                <div class="flex items-center gap-2">
                    <Button v-if="!isFirst" variant="secondary" size="sm" @click="handlePrev">
                        <template #icon-left>
                            <ArrowLeft class="w-3.5 h-3.5" aria-hidden="true" />
                        </template>
                        Sebelumnya
                    </Button>
                    <Button variant="primary" size="sm" @click="handleNext">
                        {{ isLast ? 'Mulai Gunakan' : 'Berikutnya' }}
                        <template v-if="!isLast" #icon-right>
                            <ArrowRight class="w-3.5 h-3.5" aria-hidden="true" />
                        </template>
                    </Button>
                </div>
            </div>
        </template>
    </Modal>
</template>
