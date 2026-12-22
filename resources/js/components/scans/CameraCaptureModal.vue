<script setup lang="ts">
import { Badge, Button, Modal, UiAlert } from '@/components/ui/kit';
import { Camera, SwitchCamera, Upload } from 'lucide-vue-next';
import { onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps<{
    open: boolean;
    capturedCount: number;
    maxPhotos: number;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'captured', file: File): void;
    (e: 'fallback'): void;
}>();

const videoRef = ref<HTMLVideoElement | null>(null);
const facingMode = ref<'environment' | 'user'>('environment');
const stream = ref<MediaStream | null>(null);
const loading = ref(false);
const errorMessage = ref<string | null>(null);
const capturing = ref(false);

function stopStream() {
    if (stream.value) {
        stream.value.getTracks().forEach((track) => track.stop());
        stream.value = null;
    }
    if (videoRef.value) {
        videoRef.value.srcObject = null;
    }
}

async function startCamera() {
    stopStream();
    errorMessage.value = null;

    if (typeof navigator === 'undefined' || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        errorMessage.value = 'Browser atau koneksi saat ini belum mendukung akses kamera langsung. Gunakan tombol di bawah untuk memilih file atau kamera bawaan perangkat.';
        return;
    }

    loading.value = true;
    try {
        const mediaStream = await navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: { ideal: facingMode.value },
                width: { ideal: 1600 },
                height: { ideal: 1200 },
            },
            audio: false,
        });

        // Jika modal sudah keburu ditutup saat izin diminta, langsung hentikan track.
        if (!props.open) {
            mediaStream.getTracks().forEach((track) => track.stop());
            return;
        }

        stream.value = mediaStream;
        if (videoRef.value) {
            videoRef.value.srcObject = mediaStream;
            await videoRef.value.play().catch(() => {});
        }
    } catch (err) {
        const name = err instanceof Error ? err.name : '';
        if (name === 'NotAllowedError' || name === 'PermissionDeniedError') {
            errorMessage.value = 'Izin akses kamera ditolak. Izinkan kamera di pengaturan browser atau gunakan pilihan file di bawah.';
        } else if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
            errorMessage.value = 'Tidak ditemukan perangkat kamera yang aktif pada perangkat ini.';
        } else {
            errorMessage.value = 'Gagal membuka kamera perangkat. Anda tetap dapat memilih foto kuitansi dari galeri/berkas.';
        }
    } finally {
        loading.value = false;
    }
}

async function switchCamera() {
    facingMode.value = facingMode.value === 'environment' ? 'user' : 'environment';
    await startCamera();
}

function captureFrame() {
    const video = videoRef.value;
    if (!video || !stream.value || video.videoWidth === 0 || video.videoHeight === 0) return;
    if (props.capturedCount >= props.maxPhotos) return;

    capturing.value = true;
    const canvas = document.createElement('canvas');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    const ctx = canvas.getContext('2d');
    if (!ctx) {
        capturing.value = false;
        return;
    }

    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
    canvas.toBlob(
        (blob) => {
            capturing.value = false;
            if (!blob) return;
            const file = new File([blob], `kamera-${Date.now()}.jpg`, { type: 'image/jpeg' });
            emit('captured', file);
            if (props.capturedCount + 1 >= props.maxPhotos) {
                emit('close');
            }
        },
        'image/jpeg',
        0.92,
    );
}

function useFallbackPicker() {
    stopStream();
    emit('fallback');
    emit('close');
}

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            startCamera();
        } else {
            stopStream();
        }
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    stopStream();
});
</script>

<template>
    <Modal
        :open="open"
        title="Ambil Foto Kuitansi"
        description="Posisikan kuitansi di dalam bingkai agar angka terbaca jelas. Anda dapat memotret hingga 5 lembar berurutan."
        size="lg"
        @close="emit('close')"
    >
        <div class="space-y-3">
            <UiAlert v-if="errorMessage" variant="warning" title="Kamera Langsung Tidak Tersedia">
                <div class="space-y-2.5">
                    <p>{{ errorMessage }}</p>
                    <Button size="sm" variant="secondary" @click="useFallbackPicker">
                        <template #icon-left>
                            <Upload class="w-3.5 h-3.5" aria-hidden="true" />
                        </template>
                        Pilih File / Kamera Bawaan
                    </Button>
                </div>
            </UiAlert>

            <div
                v-else
                class="relative aspect-[4/3] w-full overflow-hidden rounded-[var(--radius-md)] bg-slate-950 border border-[var(--border-default)]"
            >
                <video
                    ref="videoRef"
                    autoplay
                    playsinline
                    muted
                    class="w-full h-full object-cover"
                />

                <!-- Bingkai pemandu sudut kuitansi -->
                <div class="pointer-events-none absolute inset-6 border-2 border-dashed border-white/60 rounded-[var(--radius-md)]" />

                <div class="absolute top-3 left-3 right-3 flex items-center justify-between gap-2">
                    <Badge variant="brand" size="sm" class="font-sans tabular-nums">
                        Foto {{ capturedCount }} / {{ maxPhotos }}
                    </Badge>
                    <Badge v-if="loading" variant="neutral" size="sm">
                        Membuka kamera...
                    </Badge>
                </div>
            </div>
        </div>

        <template #footer>
            <div class="w-full flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <Button
                        v-if="!errorMessage"
                        variant="secondary"
                        size="sm"
                        :disabled="loading"
                        @click="switchCamera"
                    >
                        <template #icon-left>
                            <SwitchCamera class="w-4 h-4" aria-hidden="true" />
                        </template>
                        Ganti Kamera
                    </Button>
                    <Button variant="ghost" size="sm" @click="useFallbackPicker">
                        Pilih dari File
                    </Button>
                </div>

                <div class="flex items-center gap-2">
                    <Button variant="secondary" @click="emit('close')">Selesai</Button>
                    <Button
                        v-if="!errorMessage"
                        variant="primary"
                        class="min-h-[40px]"
                        :disabled="loading || !stream || capturedCount >= maxPhotos"
                        :loading="capturing"
                        @click="captureFrame"
                    >
                        <template #icon-left>
                            <Camera class="w-4 h-4" aria-hidden="true" />
                        </template>
                        Jepret Foto
                    </Button>
                </div>
            </div>
        </template>
    </Modal>
</template>
