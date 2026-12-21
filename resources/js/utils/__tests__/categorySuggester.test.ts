import type { CategoryOption } from '@/types';
import { suggestCategoriesFromText } from '@/utils/categorySuggester';
import { describe, expect, it } from 'vitest';

const categories: CategoryOption[] = [
    {
        id: 1,
        name: 'ATK & Perlengkapan',
        type: 'out',
        keywords: 'atk, kertas, hvs, spidol',
        is_active: true,
    },
    {
        id: 2,
        name: 'Konsumsi Rapat',
        type: 'out',
        keywords: 'snack, katering, warung',
        is_active: true,
    },
    {
        id: 3,
        name: 'Nonaktif',
        type: 'out',
        keywords: 'atk, kertas',
        is_active: false,
    },
    {
        id: 4,
        name: 'Dana BOS',
        type: 'in',
        keywords: 'bos, dana',
        is_active: true,
    },
];

describe('suggestCategoriesFromText (FR-OCR-13)', () => {
    it('memprioritaskan bobot kata kunci vendor di atas item dan raw text', () => {
        const result = suggestCategoriesFromText(categories, {
            vendor: 'Toko ATK Sejahtera',
            items: [{ name: 'Kertas HVS A4', qty: 2, unit_price: 50000, subtotal: 100000 }],
            rawText: 'Bonus snack ringan',
        });

        expect(result.length).toBe(2);
        expect(result[0].category_id).toBe(1);
        expect(result[0].confidence).toBe('high');
        expect(result[0].matched_keywords).toContain('atk');
        expect(result[0].matched_keywords).toContain('kertas');
        expect(result[0].matched_keywords).toContain('hvs');
        expect(result[1].category_id).toBe(2);
    });

    it('menghormati batas kata untuk kata kunci pendek sehingga "atk" tidak cocok dengan "catatan"', () => {
        const result = suggestCategoriesFromText(categories, {
            vendor: 'Catatan Harian',
            items: [{ name: 'Arsip umum', qty: 1, unit_price: 10000, subtotal: 10000 }],
        });

        expect(result).toEqual([]);
    });

    it('mengabaikan kategori nonaktif dan kategori kas masuk', () => {
        const result = suggestCategoriesFromText(categories, {
            vendor: 'Dana BOS ATK',
        });

        expect(result.map((r) => r.category_id)).toEqual([1]);
    });
});
