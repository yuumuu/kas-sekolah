import { describe, expect, it } from 'vitest';
import { formatFileSize, isReceiptRequired, isSppRelated, shiftPeriod } from '../transactionRules';

describe('transactionRules (BR-13 & utilitas)', () => {
    it('menentukan bukti wajib untuk pengeluaran >= ambang dan nonaktif saat ambang 0', () => {
        expect(isReceiptRequired('out', 99999, 100000)).toBe(false);
        expect(isReceiptRequired('out', 100000, 100000)).toBe(true);
        expect(isReceiptRequired('out', 250000, 100000)).toBe(true);
        expect(isReceiptRequired('in', 500000, 100000)).toBe(false);
        expect(isReceiptRequired('out', 500000, 0)).toBe(false);
    });

    it('memformat ukuran berkas dengan rapi', () => {
        expect(formatFileSize(0)).toBe('0 B');
        expect(formatFileSize(512)).toBe('512 B');
        expect(formatFileSize(2048)).toBe('2.0 KB');
        expect(formatFileSize(2 * 1024 * 1024)).toBe('2.00 MB');
    });

    it('menggeser periode bulan lintas tahun dengan benar', () => {
        expect(shiftPeriod('2026-12', 1)).toBe('2027-01');
        expect(shiftPeriod('2026-01', -1)).toBe('2025-12');
    });

    it('mendeteksi konteks SPP untuk pengingat BR-14', () => {
        expect(isSppRelated('SPP', 'Lainnya')).toBe(true);
        expect(isSppRelated('Donasi', 'SPP')).toBe(true);
        expect(isSppRelated('ATK', 'BOS')).toBe(false);
    });
});
