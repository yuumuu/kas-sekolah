import { useToast } from '@/composables/useToast';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it } from 'vitest';
import {
    Accordion,
    AlertDialog,
    Avatar,
    AvatarGroup,
    Breadcrumb,
    Button,
    Checkbox,
    ContextMenu,
    Drawer,
    DropdownMenu,
    Input,
    Modal,
    PinInput,
    Popover,
    RadioGroup,
    Slider,
    Switch,
    Tabs,
    Tag,
    Textarea,
    Toast,
    Tooltip,
    UiAlert,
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
    beforeEach(() => {
        document.body.innerHTML = '';
        useToast().clear();
    });

    it('Tabs dan UiAlert bekerja sesuai kontrak', async () => {
        const tabs = mount(Tabs, {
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

    it('Breadcrumb meringkas item tengah ke tombol titik tiga dan membuka daftar tersembunyi', async () => {
        const wrapper = mount(Breadcrumb, {
            props: {
                maxItems: 3,
                items: [
                    { label: 'Beranda' },
                    { label: 'Buku Kas' },
                    { label: '2026' },
                    { label: 'Desember' },
                    { label: 'Detail' },
                ],
            },
            attachTo: document.body,
        });

        const expandBtn = wrapper.find('button[aria-label="Tampilkan jalur tersembunyi"]');
        expect(expandBtn.exists()).toBe(true);
        await expandBtn.trigger('click');
        expect(document.body.textContent).toContain('Buku Kas');
        expect(document.body.textContent).toContain('2026');
        wrapper.unmount();
    });

    it('useToast + Toast mendukung antrean notifikasi dan tombol aksi Undo', async () => {
        const wrapper = mount(Toast, { attachTo: document.body });
        const toast = useToast();
        let undone = false;

        toast.success('Berhasil', 'Data tersimpan');
        toast.warning('Dihapus', 'Klik urungkan', {
            action: {
                label: 'Urungkan',
                onClick: () => {
                    undone = true;
                },
            },
        });
        await wrapper.vm.$nextTick();

        expect(document.body.textContent).toContain('Berhasil');
        expect(document.body.textContent).toContain('Urungkan');

        const undoBtn = Array.from(document.body.querySelectorAll('button')).find((b) => b.textContent?.trim() === 'Urungkan');
        undoBtn?.click();
        await wrapper.vm.$nextTick();

        expect(undone).toBe(true);
        wrapper.unmount();
    });
});

describe('UI-Kit Advanced Overlays (Teleport)', () => {
    beforeEach(() => {
        document.body.innerHTML = '';
    });

    it('Modal menutup saat tombol close diklik, sedangkan AlertDialog tidak menutup saat backdrop diklik', async () => {
        const modal = mount(Modal, {
            props: { open: true, title: 'Dialog Biasa' },
            attachTo: document.body,
        });
        const closeBtn = document.body.querySelector('button[aria-label="Tutup dialog"]') as HTMLButtonElement;
        expect(closeBtn).not.toBeNull();
        closeBtn.click();
        expect(modal.emitted('close')).toHaveLength(1);
        modal.unmount();

        const alertDialog = mount(AlertDialog, {
            props: { open: true, title: 'Hapus Permanen', description: 'Yakin?' },
            attachTo: document.body,
        });
        const backdrop = document.body.querySelector('[role="alertdialog"]')?.parentElement;
        backdrop?.dispatchEvent(new MouseEvent('mousedown', { bubbles: true }));
        expect(alertDialog.emitted('cancel')).toBeUndefined();

        const confirmBtn = Array.from(document.body.querySelectorAll('button')).find((b) => b.textContent?.includes('Ya, Lanjutkan'));
        confirmBtn?.click();
        expect(alertDialog.emitted('confirm')).toHaveLength(1);
        alertDialog.unmount();
    });

    it('Drawer merender panel di body dengan sisi bottom', () => {
        const drawer = mount(Drawer, {
            props: { open: true, title: 'Form Cepat', side: 'bottom' },
            attachTo: document.body,
        });
        expect(document.body.textContent).toContain('Form Cepat');
        drawer.unmount();
    });

    it('DropdownMenu memilih item dan ContextMenu terbuka saat klik kanan', async () => {
        const items = [
            { key: 'edit', label: 'Ubah Item' },
            { key: 'delete', label: 'Hapus Item', danger: true },
        ];

        const dd = mount(DropdownMenu, {
            props: { items },
            slots: { trigger: '<button type="button">Buka</button>' },
            attachTo: document.body,
        });
        await dd.find('button').trigger('click');
        const menuBtn = Array.from(document.body.querySelectorAll('[role="menuitem"]'))[0] as HTMLButtonElement;
        expect(menuBtn).toBeDefined();
        menuBtn.click();
        expect(dd.emitted('select')?.[0]).toEqual([items[0]]);
        dd.unmount();

        const ctx = mount(ContextMenu, {
            props: { items },
            slots: { default: '<div class="target">Area Klik Kanan</div>' },
            attachTo: document.body,
        });
        await ctx.find('.target').trigger('contextmenu', { clientX: 100, clientY: 120 });
        expect(document.body.textContent).toContain('Ubah Item');
        ctx.unmount();
    });

    it('Popover dan Tooltip mendukung trigger click dan hover', async () => {
        const pop = mount(Popover, {
            props: { trigger: 'click' },
            slots: {
                trigger: '<button type="button">Pemicu Popover</button>',
                default: '<div>Isi Popover</div>',
            },
            attachTo: document.body,
        });
        await pop.find('button').trigger('click');
        expect(document.body.textContent).toContain('Isi Popover');
        pop.unmount();

        const tip = mount(Tooltip, {
            props: { text: 'Info Singkat', trigger: 'hover' },
            slots: { default: '<button type="button">Hover</button>' },
            attachTo: document.body,
        });
        await tip.trigger('mouseenter');
        expect(document.body.textContent).toContain('Info Singkat');
        tip.unmount();
    });
});
