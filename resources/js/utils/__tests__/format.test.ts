import { formatDateId, formatPeriodLabel, formatRupiah } from '@/utils/format';
import { describe, expect, it } from 'vitest';

describe('NFR-14: format id-ID & Rupiah bulat', () => {
    it('memformat nominal Rupiah bulat tanpa desimal', () => {
        expect(formatRupiah(12500000)).toBe('Rp12.500.000');
        expect(formatRupiah(0)).toBe('Rp0');
        expect(formatRupiah(-50000)).toBe('-Rp50.000');
        expect(formatRupiah(100000.9)).toBe('Rp100.000');
    });

    it('memformat tanggal ISO dan label periode dalam Bahasa Indonesia', () => {
        expect(formatDateId('2026-11-04')).toContain('Nov');
        expect(formatDateId('2026-11-04', 'long')).toBe('4 November 2026');
        expect(formatDateId(null)).toBe('—');
        expect(formatPeriodLabel('2026-11')).toBe('November 2026');
    });
});
