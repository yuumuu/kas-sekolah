import { calculateResizedDimensions } from '@/utils/imageCompressor';
import { describe, expect, it } from 'vitest';

describe('calculateResizedDimensions (FR-OCR-02)', () => {
    it('memperkecil gambar landscape agar sisi terpanjang 1600 px dengan menjaga rasio', () => {
        const result = calculateResizedDimensions(3200, 1600, 1600);
        expect(result).toEqual({ width: 1600, height: 800, resized: true });
    });

    it('memperkecil gambar portrait agar tinggi maksimal 1600 px dengan menjaga rasio', () => {
        const result = calculateResizedDimensions(1200, 2400, 1600);
        expect(result).toEqual({ width: 800, height: 1600, resized: true });
    });

    it('memperkecil gambar persegi besar ke 1600x1600', () => {
        const result = calculateResizedDimensions(2000, 2000, 1600);
        expect(result).toEqual({ width: 1600, height: 1600, resized: true });
    });

    it('tidak memperbesar gambar yang sudah lebih kecil dari batas', () => {
        const result = calculateResizedDimensions(800, 600, 1600);
        expect(result).toEqual({ width: 800, height: 600, resized: false });
    });
});
