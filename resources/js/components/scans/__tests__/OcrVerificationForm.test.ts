import OcrVerificationForm from '@/components/scans/OcrVerificationForm.vue';
import type { OcrScanPayload } from '@/types';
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
});
