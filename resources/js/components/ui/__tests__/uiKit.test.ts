import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import {
    Accordion,
    Avatar,
    AvatarGroup,
    Button,
    Checkbox,
    Input,
    PinInput,
    RadioGroup,
    Slider,
    Switch,
    Tag,
    Textarea,
    UiAlert,
    UiTabs,
} from '../kit';

describe('UI-Kit Primitives & DataDisplay', () => {
    it('Button mendukung varian outline, loading SVG spinner, dan disabled', () => {
        const wrapper = mount(Button, {
            props: { variant: 'outline', loading: true },
            slots: { default: 'Simpan' },
        });
        expect(wrapper.attributes('disabled')).toBeDefined();
        expect(wrapper.attributes('aria-busy')).toBe('true');
        expect(wrapper.find('svg.animate-spin').exists()).toBe(true);
    });

    it('Tag removable memancarkan event remove saat tombol hapus diklik', async () => {
        const wrapper = mount(Tag, {
            props: { variant: 'brand', removable: true },
            slots: { default: 'Dana BOS' },
        });
        await wrapper.find('button').trigger('click');
        expect(wrapper.emitted('remove')).toHaveLength(1);
    });

    it('Avatar menampilkan fallback inisial dan AvatarGroup menampilkan overflow +N', () => {
        const av = mount(Avatar, { props: { name: 'Siti Rahmawati', status: 'online' } });
        expect(av.text()).toContain('SR');

        const group = mount(AvatarGroup, {
            props: {
                max: 2,
                items: [{ name: 'Satu' }, { name: 'Dua' }, { name: 'Tiga' }, { name: 'Empat' }],
            },
        });
        expect(group.text()).toContain('+2');
    });

    it('Accordion bekerja dalam mode single dan multiple', async () => {
        const items = [
            { key: 'a', title: 'Panel A', content: 'Isi A' },
            { key: 'b', title: 'Panel B', content: 'Isi B' },
        ];
        const single = mount(Accordion, { props: { items, modelValue: 'a' } });
        await single.findAll('button')[1].trigger('click');
        expect(single.emitted('update:modelValue')?.[0]).toEqual(['b']);

        const multi = mount(Accordion, { props: { items, modelValue: ['a'], multiple: true } });
        await multi.findAll('button')[1].trigger('click');
        expect(multi.emitted('update:modelValue')?.[0]).toEqual([['a', 'b']]);
    });
});

describe('UI-Kit Standard & Enhanced Forms', () => {
    it('Input mendukung clearable, toggle password, showCount, dan error', async () => {
        const wrapper = mount(Input, {
            props: {
                id: 'pwd',
                modelValue: 'secret',
                type: 'password',
                clearable: true,
                maxlength: 20,
                showCount: true,
                error: 'Password lemah',
            },
        });

        expect(wrapper.find('input').attributes('type')).toBe('password');
        expect(wrapper.find('input').attributes('aria-invalid')).toBe('true');
        expect(wrapper.text()).toContain('6 / 20');
        expect(wrapper.text()).toContain('Password lemah');

        await wrapper.find('button[aria-label="Tampilkan kata sandi"]').trigger('click');
        expect(wrapper.find('input').attributes('type')).toBe('text');

        await wrapper.find('button[aria-label="Hapus isi input"]').trigger('click');
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual(['']);
        expect(wrapper.emitted('clear')).toHaveLength(1);
    });

    it('Textarea memancarkan v-model saat diketik dengan mode autoResize', async () => {
        const wrapper = mount(Textarea, {
            props: { modelValue: 'Halo', autoResize: true, showCount: true },
        });
        await wrapper.find('textarea').setValue('Halo\nDunia');
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual(['Halo\nDunia']);
    });

    it('Checkbox mendukung state indeterminate dengan aria-checked="mixed"', () => {
        const wrapper = mount(Checkbox, {
            props: { modelValue: false, indeterminate: true, label: 'Pilih semua' },
        });
        expect(wrapper.find('input').attributes('aria-checked')).toBe('mixed');
    });

    it('RadioGroup dan Switch memancarkan update:modelValue', async () => {
        const rg = mount(RadioGroup, {
            props: {
                name: 'policy',
                modelValue: 'warn',
                options: [
                    { value: 'warn', label: 'Warn' },
                    { value: 'block', label: 'Block' },
                ],
            },
        });
        await rg.findAll('input')[1].trigger('change');
        expect(rg.emitted('update:modelValue')?.[0]).toEqual(['block']);

        const sw = mount(Switch, { props: { modelValue: false, label: 'OCR', error: 'Wajib izin' } });
        expect(sw.text()).toContain('Wajib izin');
        await sw.find('button').trigger('click');
        expect(sw.emitted('update:modelValue')?.[0]).toEqual([true]);
    });

    it('Slider single dan dual-thumb merespons navigasi keyboard ArrowRight', async () => {
        const single = mount(Slider, { props: { modelValue: 50, min: 0, max: 100, step: 5 } });
        await single.find('[role="slider"]').trigger('keydown', { key: 'ArrowRight' });
        expect(single.emitted('update:modelValue')?.[0]).toEqual([55]);

        const range = mount(Slider, { props: { modelValue: [20, 80], min: 0, max: 100, step: 5 } });
        const thumbs = range.findAll('[role="slider"]');
        await thumbs[0].trigger('keydown', { key: 'ArrowRight' });
        expect(range.emitted('update:modelValue')?.[0]).toEqual([[25, 80]]);
    });

    it('PinInput mendukung paste 6 digit sekaligus dan memancarkan complete', async () => {
        const wrapper = mount(PinInput, { props: { modelValue: '', length: 6 } });
        const firstInput = wrapper.findAll('input')[0];
        await firstInput.trigger('paste', {
            clipboardData: { getData: () => '482910' },
        });
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual(['482910']);
        expect(wrapper.emitted('complete')?.[0]).toEqual(['482910']);
    });
});

describe('UI-Kit Navigation & Feedback', () => {
    it('UiTabs dan UiAlert bekerja sesuai kontrak', async () => {
        const tabs = mount(UiTabs, {
            props: { modelValue: 'all', items: [{ key: 'all', label: 'Semua' }, { key: 'in', label: 'Masuk' }] },
        });
        await tabs.findAll('button')[1].trigger('click');
        expect(tabs.emitted('update:modelValue')?.[0]).toEqual(['in']);

        const alert = mount(UiAlert, {
            props: { variant: 'warning', title: 'Peringatan', dismissible: true },
            slots: { default: 'Isi pesan' },
        });
        await alert.find('button').trigger('click');
        expect(alert.emitted('dismiss')).toHaveLength(1);
    });
});
