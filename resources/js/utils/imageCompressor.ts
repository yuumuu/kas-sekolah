export interface ResizeDimensions {
    width: number;
    height: number;
    resized: boolean;
}

export interface CompressedImageResult {
    file: File;
    originalSize: number;
    compressedSize: number;
    compressed: boolean;
}

export interface CompressImageOptions {
    maxDimension?: number;
    quality?: number;
}

/**
 * Hitung dimensi baru dengan menjaga rasio aspek (tidak memperbesar gambar kecil — FR-OCR-02).
 */
export function calculateResizedDimensions(
    width: number,
    height: number,
    maxDimension = 1600,
): ResizeDimensions {
    if (width <= 0 || height <= 0 || maxDimension <= 0) {
        return { width: Math.max(0, width), height: Math.max(0, height), resized: false };
    }

    const longest = Math.max(width, height);
    if (longest <= maxDimension) {
        return { width, height, resized: false };
    }

    const scale = maxDimension / longest;

    return {
        width: Math.max(1, Math.round(width * scale)),
        height: Math.max(1, Math.round(height * scale)),
        resized: true,
    };
}

function loadImageElement(file: File): Promise<HTMLImageElement> {
    return new Promise((resolve, reject) => {
        const objectUrl = URL.createObjectURL(file);
        const img = new Image();

        img.onload = () => {
            URL.revokeObjectURL(objectUrl);
            resolve(img);
        };

        img.onerror = () => {
            URL.revokeObjectURL(objectUrl);
            reject(new Error('Gagal memuat gambar untuk kompresi.'));
        };

        img.src = objectUrl;
    });
}

function canvasToJpegBlob(canvas: HTMLCanvasElement, quality: number): Promise<Blob | null> {
    return new Promise((resolve) => {
        canvas.toBlob((blob) => resolve(blob), 'image/jpeg', quality);
    });
}

function toJpegFilename(originalName: string): string {
    const stripped = originalName.replace(/\.[^.]+$/, '');
    return `${stripped || 'kuitansi'}.jpg`;
}

/**
 * FR-OCR-02: Kompres & perkecil foto kuitansi di klien (sisi terpanjang 1600 px, JPEG kualitas 0,82).
 * Aman untuk browser lama: bila gagal decode/canvas, kembali ke berkas asli.
 */
export async function compressScanImage(
    file: File,
    options: CompressImageOptions = {},
): Promise<CompressedImageResult> {
    const maxDimension = options.maxDimension ?? 1600;
    const quality = options.quality ?? 0.82;
    const originalSize = file.size;

    if (
        !file.type.startsWith('image/') ||
        typeof document === 'undefined' ||
        typeof URL === 'undefined' ||
        typeof URL.createObjectURL !== 'function'
    ) {
        return {
            file,
            originalSize,
            compressedSize: originalSize,
            compressed: false,
        };
    }

    try {
        const img = await loadImageElement(file);
        const dims = calculateResizedDimensions(img.naturalWidth || img.width, img.naturalHeight || img.height, maxDimension);

        const canvas = document.createElement('canvas');
        canvas.width = dims.width;
        canvas.height = dims.height;

        const ctx = canvas.getContext('2d');
        if (!ctx) {
            return { file, originalSize, compressedSize: originalSize, compressed: false };
        }

        // Isi latar putih agar gambar PNG transparan tetap terbaca jelas saat diubah ke JPEG.
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, dims.width, dims.height);
        ctx.drawImage(img, 0, 0, dims.width, dims.height);

        const blob = await canvasToJpegBlob(canvas, quality);
        if (!blob || blob.size <= 0) {
            return { file, originalSize, compressedSize: originalSize, compressed: false };
        }

        if (!dims.resized && blob.size >= originalSize) {
            return { file, originalSize, compressedSize: originalSize, compressed: false };
        }

        const compressedFile = new File([blob], toJpegFilename(file.name), {
            type: 'image/jpeg',
            lastModified: Date.now(),
        });

        return {
            file: compressedFile,
            originalSize,
            compressedSize: compressedFile.size,
            compressed: true,
        };
    } catch {
        return {
            file,
            originalSize,
            compressedSize: originalSize,
            compressed: false,
        };
    }
}
