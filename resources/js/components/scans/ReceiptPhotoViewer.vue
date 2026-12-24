<script setup lang="ts">
import { Button } from '@/components/ui/kit';
import type { AttachmentItem } from '@/types';
import { formatFileSize } from '@/utils/transactionRules';
import {
    ChevronLeft,
    ChevronRight,
    ExternalLink,
    RotateCw,
    ZoomIn,
    ZoomOut,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const MIN_ZOOM = 50;
const MAX_ZOOM = 300;
const ZOOM_STEP = 25;

const props = defineProps<{
    attachments: AttachmentItem[];
}>();

const activeIndex = ref(0);
const zoom = ref(100);
const rotation = ref(0);

watch(
    () => props.attachments.length,
    (len) => {
        if (activeIndex.value >= len) {
            activeIndex.value = Math.max(0, len - 1);
        }
    },
);

const activePhoto = computed(() => props.attachments[activeIndex.value] ?? null);
const totalPhotos = computed(() => props.attachments.length);

function selectPhoto(index: number) {
    if (index < 0 || index >= totalPhotos.value) return;
    activeIndex.value = index;
    zoom.value = 100;
    rotation.value = 0;
}

function zoomOut() {
    zoom.value = Math.max(MIN_ZOOM, zoom.value - ZOOM_STEP);
}

function zoomIn() {
    zoom.value = Math.min(MAX_ZOOM, zoom.value + ZOOM_STEP);
}

function resetView() {
    zoom.value = 100;
    rotation.value = 0;
}

function rotateClockwise() {
    rotation.value = (rotation.value + 90) % 360;
}
</script>

<template>
    <div class="flex flex-col h-full min-h-[340px] rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden">
        <!-- Toolbar atas -->
        <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
            <div class="flex items-center gap-1.5 text-[12px] font-medium text-[var(--text-secondary)]">
                <span class="font-sans tabular-nums text-[var(--text-primary)] font-semibold">
                    Foto {{ totalPhotos > 0 ? activeIndex + 1 : 0 }} / {{ totalPhotos }}
                </span>
                <span v-if="activePhoto" class="hidden sm:inline truncate max-w-[180px] text-[var(--text-muted)]">
                    {{ activePhoto.original_name }}
                </span>
            </div>

            <div class="flex items-center gap-1">
                <Button
                    size="xs"
                    variant="ghost"
                    aria-label="Perkecil gambar"
                    :disabled="zoom <= MIN_ZOOM"
                    @click="zoomOut"
                >
                    <ZoomOut class="w-3.5 h-3.5" aria-hidden="true" />
                </Button>
                <Button
                    size="xs"
                    variant="ghost"
                    class="font-sans tabular-nums"
                    title="Kembalikan ke 100%"
                    aria-label="Kembalikan zoom ke 100 persen"
                    @click="resetView"
                >
                    {{ zoom }}%
                </Button>
                <Button
                    size="xs"
                    variant="ghost"
                    aria-label="Perbesar gambar"
                    :disabled="zoom >= MAX_ZOOM"
                    @click="zoomIn"
                >
                    <ZoomIn class="w-3.5 h-3.5" aria-hidden="true" />
                </Button>
                <Button
                    size="xs"
                    variant="ghost"
                    aria-label="Putar gambar 90 derajat"
                    @click="rotateClockwise"
                >
                    <RotateCw class="w-3.5 h-3.5" aria-hidden="true" />
                </Button>
                <a
                    v-if="activePhoto"
                    :href="activePhoto.url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center justify-center h-6 w-6 rounded text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)] transition"
                    aria-label="Buka gambar asli di tab baru"
                >
                    <ExternalLink class="w-3.5 h-3.5" aria-hidden="true" />
                </a>
            </div>
        </div>

        <!-- Area pratinjau gambar -->
        <div class="relative flex-1 min-h-[260px] max-h-[68vh] overflow-auto bg-[var(--bg-subtle)] flex p-3">
            <img
                v-if="activePhoto"
                :src="activePhoto.url"
                :alt="`Foto kuitansi ${activeIndex + 1}: ${activePhoto.original_name}`"
                class="max-w-none shrink-0 m-auto rounded-[var(--radius-sm)] shadow-attio-sm object-contain transition-[width,transform] duration-150 origin-center select-none"
                :style="{
                    width: `${zoom}%`,
                    height: 'auto',
                    transform: `rotate(${rotation}deg)`,
                }"
            />
            <p v-else class="m-auto text-[12.5px] text-[var(--text-muted)]">
                Tidak ada foto kuitansi terlampir.
            </p>

            <!-- Tombol geser prev/next -->
            <template v-if="totalPhotos > 1">
                <Button
                    size="icon"
                    variant="secondary"
                    class="!absolute left-2 top-1/2 -translate-y-1/2 !h-9 !w-9 shadow-attio-sm"
                    aria-label="Foto sebelumnya"
                    :disabled="activeIndex === 0"
                    @click="selectPhoto(activeIndex - 1)"
                >
                    <ChevronLeft class="w-4 h-4" aria-hidden="true" />
                </Button>
                <Button
                    size="icon"
                    variant="secondary"
                    class="!absolute right-2 top-1/2 -translate-y-1/2 !h-9 !w-9 shadow-attio-sm"
                    aria-label="Foto berikutnya"
                    :disabled="activeIndex >= totalPhotos - 1"
                    @click="selectPhoto(activeIndex + 1)"
                >
                    <ChevronRight class="w-4 h-4" aria-hidden="true" />
                </Button>
            </template>
        </div>

        <!-- Strip thumbnail untuk multi-foto -->
        <div v-if="totalPhotos > 1" class="flex items-center gap-2 px-3 py-2 border-t border-[var(--border-default)] bg-[var(--bg-surface)] overflow-x-auto">
            <button
                v-for="(photo, index) in attachments"
                :key="photo.id"
                type="button"
                class="shrink-0 relative w-14 h-14 rounded-[var(--radius-sm)] overflow-hidden border-2 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)]"
                :class="index === activeIndex
                    ? 'border-[var(--brand-accent)] shadow-attio-xs'
                    : 'border-[var(--border-default)] opacity-75 hover:opacity-100'"
                :aria-label="`Tampilkan foto ${index + 1}`"
                @click="selectPhoto(index)"
            >
                <img :src="photo.url" :alt="photo.original_name" class="w-full h-full object-cover" />
                <span class="absolute bottom-0.5 right-0.5 px-1 rounded bg-black/70 text-white text-[10px] font-sans font-semibold tabular-nums">
                    {{ index + 1 }}
                </span>
            </button>
        </div>

        <!-- Info ukuran ringkas -->
        <div v-if="activePhoto" class="px-3 py-1.5 border-t border-[var(--border-subtle)] bg-[var(--bg-sidebar)] text-[11px] text-[var(--text-muted)] font-sans tabular-nums flex items-center justify-between gap-2">
            <span class="truncate">{{ activePhoto.original_name }}</span>
            <span class="shrink-0">{{ formatFileSize(activePhoto.size) }}</span>
        </div>
    </div>
</template>
