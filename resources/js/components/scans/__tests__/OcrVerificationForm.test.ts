import OcrVerificationForm from '@/components/scans/OcrVerificationForm.vue';
import type { CategorySuggestion, OcrScanPayload } from '@/types';
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { nextTick } from 'vue';

function buildScan(overrides: Partial<OcrScanPayload> = {}): OcrScanPayload {
    return {
        id: 1,
        status: 'needs_review',
        status_label: 'Perlu Diperiksa',
        engine: 'gemini',
        engine_version: 'gemini-2.5-flash',
        receipt_type: 'struk',
        is_handwritten: false,
        raw_text: 'TOKO ATK HARAPAN TOTAL 150000',
        result_json: {
            date: '2026-12-20',
            total: 150000,
            vendor: 'Toko ATK Harapan',
            receipt_type: 'struk',
            is_handwritten: false,
            has_receipt_keywords: true,
            low_confidence_fields: ['total'],
            keyword_warning: false,
            suggest_manual: false,
            notes: null,
        },
        confidence_json: {
            date: 0.94,
            total: 0.62,
            vendor: 0.91,
        },
        processing_ms: 1200,
        error: null,
        confirmed_transaction_id: null,
        created_at: '2026-12-20T10:00:00+07:00',
        attachments: [],
        ...overrides,
    };
}

const baseProps = {
    accounts: [{ id: 1, name: 'Kas Tunai', type: 'cash' as const, is_active: true }],
    categories: [{ id: 1, name: 'ATK & Perlengkapan', type: 'out' as const, is_active: true }],
    fundSources: [{ id: 1, name: 'BOS', is_active: true }],
    receiptTypes: [
        { value: 'struk' as const, label: 'Struk' },
        { value: 'tulis_tangan' as const, label: 'Tulis Tangan' },
    ],
    confidenceThreshold: 0.75,
    initialHashDuplicates: [],
    defaultDate: '2026-12-20',
};

describe('OcrVerificationForm (FR-OCR-05, FR-OCR-08, FR-OCR-10)', () => {
    it('menonaktifkan tombol simpan sebelum centang aktif dan mereset centang saat field diubah (FR-OCR-08)', async () => {
        const wrapper = mount(OcrVerificationForm, {
            props: {
                scan: buildScan(),
                ...baseProps,
            },
            attachTo: document.body,
        });

        const submitBtn = () => wrapper.find('button[type="submit"]');
        const checkbox = () => wrapper.find('input#ocr-verified-checkbox');

        // Awalnya tombol simpan nonaktif
        expect(submitBtn().attributes('disabled')).toBeDefined();

        // Centang konfirmasi mengaktifkan tombol simpan
        await checkbox().setValue(true);
        await nextTick();
        expect(submitBtn().attributes('disabled')).toBeUndefined();

        // Mengubah nama toko mereset centang konfirmasi & menonaktifkan kembali tombol simpan
        await wrapper.find('#ocr-vendor').setValue('Toko ATK Baru');
        await nextTick();
        expect((checkbox().element as HTMLInputElement).checked).toBe(false);
        expect(submitBtn().attributes('disabled')).toBeDefined();
        expect(wrapper.text()).toContain('centang konfirmasi telah direset');

        // Centang ulang lalu ubah tanggal lewat DatePicker → reset lagi
        await checkbox().setValue(true);
        await nextTick();
        expect(submitBtn().attributes('disabled')).toBeUndefined();

        await wrapper.find('#ocr-date').trigger('click');
        await nextTick();
        const dateCell = document.body.querySelector('button[data-date="2026-12-21"]') as HTMLButtonElement;
        expect(dateCell).not.toBeNull();
        dateCell.click();
        await nextTick();
        expect((checkbox().element as HTMLInputElement).checked).toBe(false);
        expect(submitBtn().attributes('disabled')).toBeDefined();

        // Centang ulang lalu ubah keterangan → reset lagi
        await checkbox().setValue(true);
        await nextTick();
        await wrapper.find('#ocr-description').setValue('Uraian diperbarui');
        await nextTick();
        expect((checkbox().element as HTMLInputElement).checked).toBe(false);
        expect(submitBtn().attributes('disabled')).toBeDefined();
        wrapper.unmount();
    });

    it('menyoroti field dengan keyakinan rendah (FR-OCR-05)', () => {
        const wrapper = mount(OcrVerificationForm, {
            props: {
                scan: buildScan(),
                ...baseProps,
            },
        });

        expect(wrapper.text()).toContain('Perlu cek 62%');
        expect(wrapper.text()).toContain('Yakin 94%');
    });

    it('menampilkan pesan error OCR dan tetap menyediakan form manual saat status failed (FR-OCR-10)', () => {
        const wrapper = mount(OcrVerificationForm, {
            props: {
                scan: buildScan({
                    status: 'failed',
                    status_label: 'Gagal Diproses',
                    error: 'Koneksi ke layanan Gemini OCR terputus.',
                    result_json: null,
                    confidence_json: null,
                }),
                ...baseProps,
            },
        });

        expect(wrapper.text()).toContain('OCR gagal membaca kuitansi');
        expect(wrapper.text()).toContain('Koneksi ke layanan Gemini OCR terputus.');
        expect(wrapper.find('#ocr-amount').exists()).toBe(true);
        expect(wrapper.find('#ocr-description').exists()).toBe(true);
    });

    it('menampilkan tabel item/diskon/pajak, lencana selisih, dan tombol isi keterangan yang mereset centang (FR-OCR-12 & FR-OCR-08)', async () => {
        const wrapper = mount(OcrVerificationForm, {
            props: {
                scan: buildScan({
                    result_json: {
                        date: '2026-12-20',
                        total: 155000, // sengaja beda dari 160000 - 10000 + 0 = 150000
                        vendor: 'Toko ATK Harapan',
                        subtotal: 160000,
                        discount: 10000,
                        tax: 5000,
                        receipt_type: 'struk',
                        is_handwritten: false,
                        has_receipt_keywords: true,
                        low_confidence_fields: [],
                        keyword_warning: false,
                        suggest_manual: false,
                        notes: null,
                        items: [
                            { name: 'Kertas HVS A4 70gr', qty: 2, unit_price: 55000, subtotal: 110000 },
                            { name: 'Spidol Papan Tulis', qty: 4, unit_price: 12500, subtotal: 50000 },
                        ],
                    },
                }),
                ...baseProps,
            },
        });

        // Ubah amount agar memicu selisih
        const amountInput = wrapper.find('#ocr-amount');
        await amountInput.setValue('Rp 170.000');
        await nextTick();

        expect(wrapper.find('[data-testid="ocr-breakdown"]').exists()).toBe(true);
        expect(wrapper.text()).toContain('Kertas HVS A4 70gr');
        expect(wrapper.text()).toContain('Spidol Papan Tulis');
        expect(wrapper.text()).toContain('Diskon');
        expect(wrapper.text()).toContain('Pajak / PPN');
        expect(wrapper.text()).toContain('Selisih dengan total form');

        // Centang konfirmasi lalu klik "Isi Keterangan dari Item" → isi uraian & reset centang
        const checkbox = wrapper.find('input#ocr-verified-checkbox');
        await checkbox.setValue(true);
        await nextTick();
        expect((checkbox.element as HTMLInputElement).checked).toBe(true);

        const fillBtn = wrapper.findAll('button').find((b) => b.text().includes('Isi Keterangan dari Item'));
        expect(fillBtn).toBeDefined();
        await fillBtn!.trigger('click');
        await nextTick();

        expect((wrapper.find('#ocr-description').element as HTMLInputElement).value).toContain('Kertas HVS A4 70gr (2)');
        expect((checkbox.element as HTMLInputElement).checked).toBe(false);
    });

    it('menampilkan saran kategori dan klik saran alternatif mengganti kategori sambil mereset centang (FR-OCR-13 & FR-OCR-08)', async () => {
        const suggestions: CategorySuggestion[] = [
            { category_id: 2, category_name: 'Konsumsi Rapat', score: 5, matched_keywords: ['snack', 'warung'], confidence: 'high' },
            { category_id: 1, category_name: 'ATK & Perlengkapan', score: 2, matched_keywords: ['kertas'], confidence: 'medium' },
        ];

        const wrapper = mount(OcrVerificationForm, {
            props: {
                scan: buildScan(),
                ...baseProps,
                categories: [
                    { id: 1, name: 'ATK & Perlengkapan', type: 'out' as const, keywords: 'atk, kertas', is_active: true },
                    { id: 2, name: 'Konsumsi Rapat', type: 'out' as const, keywords: 'snack, warung', is_active: true },
                ],
                categorySuggestions: suggestions,
            },
        });

        const strip = wrapper.find('[data-testid="category-suggestions"]');
        expect(strip.exists()).toBe(true);
        expect(strip.text()).toContain('Konsumsi Rapat');
        expect(strip.text()).toContain('snack');
        expect(strip.text()).toContain('Sudah dipilih');

        const checkbox = wrapper.find('input#ocr-verified-checkbox');
        await checkbox.setValue(true);
        await nextTick();
        expect((checkbox.element as HTMLInputElement).checked).toBe(true);

        const altBtn = strip.findAll('button').find((b) => b.text().includes('ATK & Perlengkapan'));
        expect(altBtn).toBeDefined();
        await altBtn!.trigger('click');
        await nextTick();

        expect((checkbox.element as HTMLInputElement).checked).toBe(false);
        expect(wrapper.text()).toContain('centang konfirmasi telah direset');
    });
});
