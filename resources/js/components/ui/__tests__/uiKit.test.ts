import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { UiAlert, UiButton, UiInput, UiSwitch, UiTabs } from '../kit';

describe('UI-Kit components', () => {
    it('UiButton menonaktifkan tombol dan menampilkan aria-busy saat loading', () => {
        const wrapper = mount(UiButton, {
            props: { loading: true },
            slots: { default: 'Simpan' },
        });
        expect(wrapper.attributes('disabled')).toBeDefined();
        expect(wrapper.attributes('aria-busy')).toBe('true');
    });

    it('UiInput menandai aria-invalid dan menampilkan pesan error', () => {
        const wrapper = mount(UiInput, {
            props: {
                id: 'amount',
                modelValue: '0',
                label: 'Nominal',
                error: 'Nominal harus > 0',
            },
        });
        expect(wrapper.find('input').attributes('aria-invalid')).toBe('true');
        expect(wrapper.text()).toContain('Nominal harus > 0');
    });

    it('UiSwitch memancarkan update:modelValue saat diklik', async () => {
        const wrapper = mount(UiSwitch, {
            props: { modelValue: false, label: 'OCR Aktif' },
        });
        expect(wrapper.find('button').attributes('aria-checked')).toBe('false');
        await wrapper.find('button').trigger('click');
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([true]);
    });

    it('UiTabs memancarkan key tab yang dipilih', async () => {
        const wrapper = mount(UiTabs, {
            props: {
                modelValue: 'all',
                items: [
                    { key: 'all', label: 'Semua' },
                    { key: 'in', label: 'Masuk' },
                ],
            },
        });
        await wrapper.findAll('button')[1].trigger('click');
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual(['in']);
    });

    it('UiAlert memancarkan dismiss saat tombol tutup diklik', async () => {
        const wrapper = mount(UiAlert, {
            props: { variant: 'warning', title: 'Peringatan', dismissible: true },
            slots: { default: 'Isi pesan' },
        });
        await wrapper.find('button').trigger('click');
        expect(wrapper.emitted('dismiss')).toHaveLength(1);
    });
});
