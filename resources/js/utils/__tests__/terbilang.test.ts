import { describe, expect, it } from 'vitest';
import { terbilang, terbilangRupiah } from '../terbilang';

describe('terbilang utils', () => {
    it('mengubah angka bulat menjadi kata bahasa Indonesia yang akurat', () => {
        expect(terbilang(0)).toBe('nol');
        expect(terbilang(11)).toBe('sebelas');
        expect(terbilang(100)).toBe('seratus');
        expect(terbilang(1000)).toBe('seribu');
        expect(terbilang(150000)).toBe('seratus lima puluh ribu');
        expect(terbilang(1250000)).toBe('satu juta dua ratus lima puluh ribu');
        expect(terbilang(2500000000)).toBe('dua miliar lima ratus juta');
        expect(terbilang(-75000)).toBe('minus tujuh puluh lima ribu');
    });

    it('memformat terbilang rupiah dengan huruf kapital awal', () => {
        expect(terbilangRupiah(0)).toBe('Nol rupiah');
        expect(terbilangRupiah(1500000)).toBe('Satu juta lima ratus ribu rupiah');
    });
});
