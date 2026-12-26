import { useToast } from '@/composables/useToast';
import { mount } from '@vue/test-utils';
import { CheckCircle2 } from 'lucide-vue-next';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import {
    Accordion,
    AccountingNumber,
    AlertDialog,
    ApiKeyGeneratorCard,
    ApprovalBanner,
    AreaTrendChart,
    AssigneeSelector,
    AuditDiffViewer,
    AvailabilityHeatmap,
    Avatar,
    AvatarGroup,
    Breadcrumb,
    BulkActionBar,
    Button,
    CartDrawer,
    Checkbox,
    ChecklistProgress,
    Combobox,
    CommandPalette,
    CommentThread,
    ContextMenu,
    CopyButton,
    CurrencyInput,
    DangerZoneCard,
    DataTable,
    DatePicker,
    DateRangePicker,
    DocumentStamp,
    DonutChart,
    Drawer,
    DropdownMenu,
    EditableText,
    ExpandableDataTable,
    FileUploader,
    FilterBar,
    FinancialStatementTable,
    FiscalPeriodSelector,
    GanttTimelineLite,
    GroupedBarChart,
    GuestCounterPopover,
    Input,
    JournalEntryMatrix,
    KanbanBoard,
    KeyValueEditor,
    MediaLibraryModal,
    Modal,
    MultiSelect,
    OrderTrackingStepper,
    PermissionMatrix,
    PinInput,
    Popover,
    PrintableSheet,
    PriorityBadge,
    ProductGalleryZoom,
    QuantityStepper,
    QuickPosGrid,
    RadioGroup,
    RatingSummary,
    ResizableSplitPane,
    Slider,
    SortableList,
    StarRatingInput,
    StatCard,
    StatusPill,
    Stepper,
    Switch,
    Tabs,
    Tag,
    Textarea,
    TimeSlotPicker,
    Timeline,
    Toast,
    Tooltip,
    TreeView,
    UiAlert,
    UiProgress,
    UiSelect,
    VariantMatrixSelector,
    WeeklyScheduleGrid,
    StickerIcon,
    UiEmptyState,
    UiIcon,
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

describe('UI-Kit Complex Components', () => {
    beforeEach(() => {
        document.body.innerHTML = '';
    });

    it('Combobox mendukung pencarian dan pembuatan opsi baru (creatable)', async () => {
        const wrapper = mount(Combobox, {
            props: {
                modelValue: null,
                creatable: true,
                options: [
                    { value: 'atk', label: 'Toko ATK' },
                    { value: 'pln', label: 'PLN' },
                ],
            },
            attachTo: document.body,
        });

        await wrapper.find('[role="combobox"]').trigger('click');
        const search = document.body.querySelector('input[type="text"]') as HTMLInputElement;
        search.value = 'Toko Baru';
        search.dispatchEvent(new Event('input'));
        await wrapper.vm.$nextTick();

        const createBtn = Array.from(document.body.querySelectorAll('button')).find((b) => b.textContent?.includes('Buat "Toko Baru"'));
        expect(createBtn).toBeDefined();
        createBtn?.click();
        expect(wrapper.emitted('create')?.[0]).toEqual(['Toko Baru']);
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual(['Toko Baru']);
        wrapper.unmount();
    });

    it('MultiSelect menampilkan chip terpilih dan menghapus chip lewat tombol remove', async () => {
        const wrapper = mount(MultiSelect, {
            props: {
                modelValue: ['bos', 'spp'],
                options: [
                    { value: 'bos', label: 'BOS' },
                    { value: 'spp', label: 'SPP' },
                ],
            },
        });
        expect(wrapper.text()).toContain('BOS');
        await wrapper.find('button[aria-label="Hapus tag"]').trigger('click');
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([['spp']]);
    });

    it('CommandPalette memfilter perintah dan mengeksekusi action saat dipilih', async () => {
        let called = false;
        const wrapper = mount(CommandPalette, {
            props: {
                open: true,
                items: [
                    { id: '1', label: 'Cetak Laporan', group: 'Aksi', action: () => (called = true) },
                    { id: '2', label: 'Buka Dashboard', group: 'Navigasi' },
                ],
            },
            attachTo: document.body,
        });
        const input = document.body.querySelector('input[type="text"]') as HTMLInputElement;
        input.value = 'Cetak';
        input.dispatchEvent(new Event('input'));
        await wrapper.vm.$nextTick();

        const targetBtn = Array.from(document.body.querySelectorAll('button')).find((b) => b.textContent?.includes('Cetak Laporan'));
        targetBtn?.click();
        expect(called).toBe(true);
        wrapper.unmount();
    });

    it('DatePicker memilih tanggal tanpa select bawaan dan DateRangePicker menerapkan preset 7 Hari Terakhir', async () => {
        const dp = mount(DatePicker, {
            props: { modelValue: '2026-12-10' },
            attachTo: document.body,
        });
        await dp.find('button').trigger('click');
        expect(dp.find('select').exists()).toBe(false);
        expect(document.body.querySelector('select')).toBeNull();

        // Uji grid bulan/tahun custom
        const monthYearToggle = document.body.querySelector('button[aria-label="Pilih bulan dan tahun"]') as HTMLButtonElement;
        expect(monthYearToggle).not.toBeNull();
        monthYearToggle.click();
        await dp.vm.$nextTick();
        const janBtn = document.body.querySelector('button[data-month="0"]') as HTMLButtonElement;
        expect(janBtn).not.toBeNull();
        janBtn.click();
        await dp.vm.$nextTick();
        expect(monthYearToggle.textContent).toContain('Januari');
        // Kembali ke Desember
        monthYearToggle.click();
        await dp.vm.$nextTick();
        (document.body.querySelector('button[data-month="11"]') as HTMLButtonElement)?.click();
        await dp.vm.$nextTick();

        const cell = document.body.querySelector('button[data-date="2026-12-15"]') as HTMLButtonElement;
        cell?.click();
        expect(dp.emitted('update:modelValue')?.[0]).toEqual(['2026-12-15']);
        dp.unmount();

        const drp = mount(DateRangePicker, {
            props: { modelValue: { start: null, end: null } },
            attachTo: document.body,
        });
        await drp.find('button').trigger('click');
        const presetBtn = Array.from(document.body.querySelectorAll('button')).find((b) => b.textContent?.includes('7 Hari Terakhir'));
        presetBtn?.click();
        expect(drp.emitted('update:modelValue')?.[0]).toBeDefined();
        drp.unmount();
    });

    it('UiSelect merender dropdown non-native dengan navigasi keyboard dan pencarian opsional', async () => {
        const options = [
            { value: '1', label: 'Kas Tunai' },
            { value: '2', label: 'Rekening Sekolah' },
            { value: '3', label: 'Dana Cadangan', disabled: true },
        ];
        const wrapper = mount(UiSelect, {
            props: {
                modelValue: '1',
                options,
                label: 'Akun',
                searchable: true,
                ariaLabel: 'Pilih akun',
            },
            attachTo: document.body,
        });

        expect(wrapper.find('select').exists()).toBe(false);
        const trigger = wrapper.find('button[role="combobox"]');
        expect(trigger.text()).toContain('Kas Tunai');

        // Buka dropdown dan pastikan tidak ada elemen <select> native di body
        await trigger.trigger('click');
        expect(document.body.querySelector('select')).toBeNull();
        expect(document.body.querySelector('[role="listbox"]')).not.toBeNull();

        // Navigasi keyboard: ArrowDown lalu Enter memilih "Rekening Sekolah"
        await trigger.trigger('keydown', { key: 'ArrowDown' });
        await trigger.trigger('keydown', { key: 'Enter' });
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual(['2']);

        // Buka lagi dan uji pencarian
        await trigger.trigger('click');
        const searchInput = document.body.querySelector('input[type="text"]') as HTMLInputElement;
        expect(searchInput).not.toBeNull();
        searchInput.value = 'Rekening';
        searchInput.dispatchEvent(new Event('input'));
        await wrapper.vm.$nextTick();
        const visibleOpts = Array.from(document.body.querySelectorAll('[role="option"]'));
        expect(visibleOpts).toHaveLength(1);
        expect(visibleOpts[0]?.textContent).toContain('Rekening Sekolah');
        (visibleOpts[0] as HTMLButtonElement).click();
        expect(wrapper.emitted('update:modelValue')?.[1]).toEqual(['2']);
        wrapper.unmount();
    });

    it('FileUploader memvalidasi ukuran file dan menghapus file dari daftar', async () => {
        const wrapper = mount(FileUploader, {
            props: {
                modelValue: [
                    { id: 'f1', name: 'nota.png', size: 1000, type: 'image/png', progress: 0, status: 'idle' },
                ],
                maxSizeMb: 1,
            },
        });
        expect(wrapper.text()).toContain('nota.png');
        await wrapper.find('button[aria-label="Hapus berkas"]').trigger('click');
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([[]]);
    });

    it('DataTable mendukung search client-side, sort, bulk select, loading, dan empty state', async () => {
        const columns = [
            { key: 'name', label: 'Nama', sortable: true },
            { key: 'amount', label: 'Nominal', sortable: true },
        ];
        const rows = [
            { id: 1, name: 'Beta', amount: 200 },
            { id: 2, name: 'Alfa', amount: 100 },
        ];

        const wrapper = mount(DataTable, {
            props: { columns, rows, clientSide: true, selectable: true, search: 'Alfa' },
        });
        expect(wrapper.text()).toContain('Alfa');
        expect(wrapper.text()).not.toContain('Beta');

        await wrapper.setProps({ search: '', loading: true });
        expect(wrapper.find('.animate-pulse').exists()).toBe(true);

        await wrapper.setProps({ loading: false, rows: [] });
        expect(wrapper.text()).toContain('Tidak ada data');
    });

    it('Stepper merender status completed, current, upcoming, dan error', () => {
        const wrapper = mount(Stepper, {
            props: {
                steps: [
                    { key: 's1', title: 'Satu', status: 'completed' },
                    { key: 's2', title: 'Dua', status: 'current' },
                    { key: 's3', title: 'Tiga', status: 'error' },
                    { key: 's4', title: 'Empat', status: 'upcoming' },
                ],
            },
        });
        expect(wrapper.find('[data-step-status="completed"]').exists()).toBe(true);
        expect(wrapper.find('[data-step-status="current"]').exists()).toBe(true);
        expect(wrapper.find('[data-step-status="error"]').exists()).toBe(true);
        expect(wrapper.find('[data-step-status="upcoming"]').exists()).toBe(true);
    });

    it('EditableText menyimpan saat Enter dan membatalkan saat Escape', async () => {
        const wrapper = mount(EditableText, {
            props: { modelValue: 'Awal' },
        });

        await wrapper.find('button').trigger('click');
        await wrapper.find('input').setValue('Baru');
        await wrapper.find('input').trigger('keydown', { key: 'Enter' });
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual(['Baru']);
        expect(wrapper.emitted('save')?.[0]).toEqual(['Baru']);

        await wrapper.find('button').trigger('click');
        await wrapper.find('input').setValue('Batal');
        await wrapper.find('input').trigger('keydown', { key: 'Escape' });
        expect(wrapper.emitted('cancel')).toHaveLength(1);
    });
});

describe('UI-Kit Phase 5 Specialized Components', () => {
    beforeEach(() => {
        document.body.innerHTML = '';
    });

    afterEach(() => {
        vi.useRealTimers();
        vi.restoreAllMocks();
    });

    it('CurrencyInput memformat Rp 1.500.000, meng-emit Number murni, dan mendukung stepper + hold-to-repeat', async () => {
        vi.useFakeTimers();
        const wrapper = mount(CurrencyInput, {
            props: { modelValue: 1500000, step: 50000, holdDelay: 200, holdInterval: 50 },
        });
        const input = wrapper.find('input');
        expect((input.element as HTMLInputElement).value).toBe('Rp 1.500.000');

        await input.setValue('2500000');
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([2500000]);
        expect(typeof wrapper.emitted('update:modelValue')?.[0]?.[0]).toBe('number');

        await wrapper.find('button[aria-label="Tambah nominal"]').trigger('click');
        expect(wrapper.emitted('update:modelValue')?.[1]).toEqual([1550000]);

        await wrapper.find('button[aria-label="Kurangi nominal"]').trigger('click');
        expect(wrapper.emitted('update:modelValue')?.[2]).toEqual([1450000]);

        const plusBtn = wrapper.find('button[aria-label="Tambah nominal"]');
        await plusBtn.trigger('pointerdown', { button: 0 });
        vi.advanceTimersByTime(360);
        await plusBtn.trigger('pointerup');

        const emittedValues = wrapper.emitted('update:modelValue') ?? [];
        expect(emittedValues.length).toBeGreaterThanOrEqual(5);
    });

    it('TreeView mendukung toggle expand/collapse dan checkbox bertingkat (indeterminate)', async () => {
        const nodes = [
            {
                id: 'root',
                label: 'Kas Masuk',
                children: [
                    { id: 'bos', label: 'BOS' },
                    { id: 'spp', label: 'SPP' },
                ],
            },
        ];

        const wrapper = mount(TreeView, {
            props: { nodes, modelValue: ['bos'] },
        });

        expect(wrapper.find('input[aria-checked="mixed"]').exists()).toBe(true);
        expect(wrapper.text()).not.toContain('BOS');

        await wrapper.find('button[aria-label="Buka Kas Masuk"]').trigger('click');
        expect(wrapper.text()).toContain('BOS');
        expect(wrapper.text()).toContain('SPP');

        // Centang parent dari status indeterminate -> memilih semua anak
        await wrapper.find('[aria-label="Pilih Kas Masuk"] input').trigger('change');
        expect(wrapper.emitted('update:modelValue')?.[0]?.[0]).toEqual(expect.arrayContaining(['root', 'bos', 'spp']));
    });

    it('Timeline merender ikon kustom, badge status, aktor, timestamp, dan deskripsi', () => {
        const wrapper = mount(Timeline, {
            props: {
                items: [
                    {
                        id: 1,
                        title: 'Transaksi Diverifikasi',
                        actor: 'Bendahara Utama',
                        timestamp: '25 Des 2026, 10:00',
                        description: 'Sesuai nota fisik.',
                        icon: CheckCircle2,
                        badge: 'Selesai',
                        tone: 'success',
                    },
                ],
            },
        });
        expect(wrapper.text()).toContain('Transaksi Diverifikasi');
        expect(wrapper.text()).toContain('Selesai');
        expect(wrapper.text()).toContain('Oleh Bendahara Utama');
        expect(wrapper.text()).toContain('25 Des 2026, 10:00');
        expect(wrapper.text()).toContain('Sesuai nota fisik.');
        expect(wrapper.find('svg').exists()).toBe(true);
    });

    it('BulkActionBar muncul saat selectedCount > 0 dan memancarkan clear saat Batal Pilih diklik', async () => {
        const wrapper = mount(BulkActionBar, {
            props: { selectedCount: 0, itemLabel: 'transaksi' },
            attachTo: document.body,
        });
        expect(document.body.querySelector('[role="region"]')).toBeNull();

        await wrapper.setProps({ selectedCount: 3 });
        expect(document.body.textContent).toContain('3');
        expect(document.body.textContent).toContain('transaksi dipilih');

        const clearBtn = Array.from(document.body.querySelectorAll('button')).find((b) =>
            b.textContent?.includes('Batal Pilih'),
        );
        clearBtn?.click();
        expect(wrapper.emitted('clear')).toHaveLength(1);
        wrapper.unmount();
    });

    it('CopyButton menyalin teks dan menampilkan status Tersalin! selama 2 detik', async () => {
        vi.useFakeTimers();
        const writeText = vi.fn().mockResolvedValue(undefined);
        Object.defineProperty(navigator, 'clipboard', {
            value: { writeText },
            configurable: true,
        });

        const wrapper = mount(CopyButton, {
            props: { text: 'BKK-2612-001', label: 'Salin', duration: 2000 },
            attachTo: document.body,
        });

        await wrapper.find('button').trigger('click');
        await Promise.resolve();
        await wrapper.vm.$nextTick();

        expect(writeText).toHaveBeenCalledWith('BKK-2612-001');
        expect(wrapper.text()).toContain('Tersalin!');
        expect(document.body.querySelector('[role="tooltip"]')?.textContent).toContain('Tersalin!');

        vi.advanceTimersByTime(2000);
        await wrapper.vm.$nextTick();
        expect(wrapper.text()).toContain('Salin');
        wrapper.unmount();
    });

    it('ResizableSplitPane memperbarui rasio dengan keyboard ArrowRight dan membatasi min/max', async () => {
        const wrapper = mount(ResizableSplitPane, {
            props: { modelValue: 50, minFirst: 30, maxFirst: 70 },
        });
        const separator = wrapper.find('[role="separator"]');
        await separator.trigger('keydown', { key: 'ArrowRight' });
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([52]);

        await separator.trigger('keydown', { key: 'End' });
        expect(wrapper.emitted('update:modelValue')?.[1]).toEqual([70]);

        await separator.trigger('keydown', { key: 'Home' });
        expect(wrapper.emitted('update:modelValue')?.[2]).toEqual([30]);
    });

    it('StatCard merender nilai, indikator tren, invertTrend, dan sparkline SVG', () => {
        const wrapper = mount(StatCard, {
            props: {
                title: 'Kas Keluar',
                value: 'Rp 6.280.000',
                trend: 4.8,
                invertTrend: true,
                sparkline: [10, 20, 15, 30],
                tone: 'danger',
            },
        });
        expect(wrapper.text()).toContain('Kas Keluar');
        expect(wrapper.text()).toContain('Rp 6.280.000');
        expect(wrapper.text()).toContain('+4,8%');
        expect(wrapper.html()).toContain('var(--danger-fg)');
        expect(wrapper.find('svg[role="img"] path').exists()).toBe(true);
    });

    it('SortableList mengurutkan ulang array melalui HTML5 Drag-and-Drop', async () => {
        const items = [
            { id: 'a', label: 'Pertama' },
            { id: 'b', label: 'Kedua' },
            { id: 'c', label: 'Ketiga' },
        ];
        const wrapper = mount(SortableList, {
            props: { modelValue: items },
        });
        const rows = wrapper.findAll('li');
        await rows[0].trigger('dragstart');
        await rows[2].trigger('dragover');
        await rows[2].trigger('drop');

        const updated = wrapper.emitted('update:modelValue')?.[0]?.[0] as Array<{ id: string }>;
        expect(updated.map((i) => i.id)).toEqual(['b', 'a', 'c']);
        expect(wrapper.emitted('reorder')).toHaveLength(1);
    });
});

describe('UI-Kit Phase 6 Domain Pack (Finance & Admin)', () => {
    beforeEach(() => {
        document.body.innerHTML = '';
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('AccountingNumber memformat negatif dalam kurung, mode minus, dan warna otomatis', () => {
        const paren = mount(AccountingNumber, {
            props: { value: -1000000, showCurrency: false, colorMode: 'auto' },
        });
        expect(paren.text()).toBe('(1.000.000)');
        expect(paren.classes()).toContain('text-right');
        expect(paren.html()).toContain('var(--out-fg)');

        const minus = mount(AccountingNumber, {
            props: { value: -1000000, negativeFormat: 'minus', colorMode: 'none' },
        });
        expect(minus.text()).toBe('-Rp 1.000.000');

        const pos = mount(AccountingNumber, {
            props: { value: 500000, colorMode: 'auto', showSign: true },
        });
        expect(pos.text()).toBe('+Rp 500.000');
        expect(pos.html()).toContain('var(--in-fg)');
    });

    it('FinancialStatementTable merender hierarki, subtotal, dan grand total border-double', () => {
        const wrapper = mount(FinancialStatementTable, {
            props: {
                title: 'Laporan Arus Kas',
                rows: [
                    {
                        id: 'g1',
                        label: 'Penerimaan',
                        type: 'group',
                        children: [
                            { id: 'i1', label: 'Dana BOS', type: 'item', amount: 10000000 },
                            { id: 's1', label: 'Subtotal', type: 'subtotal', amount: 10000000 },
                        ],
                    },
                    { id: 't1', label: 'Total Akhir', type: 'total', amount: 10000000 },
                ],
            },
        });
        expect(wrapper.text()).toContain('Dana BOS');
        expect(wrapper.find('tr[data-row-type="subtotal"]').exists()).toBe(true);
        expect(wrapper.find('tr[data-row-type="total"]').classes()).toContain('border-double');
    });

    it('JournalEntryMatrix menghitung total, indikator Balanced vs Selisih, dan tambah baris', async () => {
        const accounts = [
            { value: 'kas', label: 'Kas Tunai' },
            { value: 'atk', label: 'Beban ATK' },
        ];
        const wrapper = mount(JournalEntryMatrix, {
            props: {
                accounts,
                modelValue: [
                    { id: 1, accountId: 'atk', description: 'ATK', debit: 500000, credit: 0 },
                    { id: 2, accountId: 'kas', description: 'Kas', debit: 0, credit: 500000 },
                ],
            },
        });
        expect(wrapper.text()).toContain('Seimbang / Balanced');

        await wrapper.setProps({
            modelValue: [
                { id: 1, accountId: 'atk', description: 'ATK', debit: 500000, credit: 0 },
                { id: 2, accountId: 'kas', description: 'Kas', debit: 0, credit: 300000 },
            ],
        });
        expect(wrapper.text()).toContain('Selisih: Rp 200.000');

        const addBtn = wrapper.findAll('button').find((b) => b.text().includes('Tambah Baris'));
        await addBtn?.trigger('click');
        expect((wrapper.emitted('update:modelValue')?.[0]?.[0] as unknown[]).length).toBe(3);
    });

    it('FiscalPeriodSelector menavigasi Desember ke Januari tahun berikutnya dan menampilkan status', async () => {
        const wrapper = mount(FiscalPeriodSelector, {
            props: {
                modelValue: { year: 2026, month: 12 },
                status: 'locked',
            },
            attachTo: document.body,
        });
        expect(wrapper.text()).toContain('Desember 2026');
        expect(wrapper.text()).toContain('Terkunci');

        await wrapper.find('button[aria-label="Periode berikutnya"]').trigger('click');
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([{ year: 2027, month: 1 }]);
        wrapper.unmount();
    });

    it('DocumentStamp dan PrintableSheet merender stempel status dan konten siap cetak', () => {
        const stamp = mount(DocumentStamp, { props: { status: 'void' } });
        expect(stamp.text()).toContain('BATAL');

        const sheet = mount(PrintableSheet, {
            props: { title: 'Kwitansi', documentNumber: 'BKK-001', stamp: 'paid' },
            slots: { default: '<p>Isi dokumen</p>' },
        });
        expect(sheet.find('.printable-sheet').exists()).toBe(true);
        expect(sheet.text()).toContain('LUNAS');
        expect(sheet.text()).toContain('BKK-001');
        expect(sheet.text()).toContain('Isi dokumen');
    });

    it('FilterBar men-debounce pencarian, menampilkan chip filter aktif, dan mendukung reset', async () => {
        vi.useFakeTimers();
        const wrapper = mount(FilterBar, {
            props: {
                search: '',
                debounceMs: 200,
                modelValue: { source: ['bos'] },
                filters: [
                    {
                        key: 'source',
                        label: 'Sumber',
                        multiple: true,
                        options: [
                            { value: 'bos', label: 'BOS' },
                            { value: 'spp', label: 'SPP' },
                        ],
                    },
                ],
            },
        });
        expect(wrapper.text()).toContain('Sumber: BOS');

        await wrapper.find('input[type="search"]').setValue('Kertas');
        vi.advanceTimersByTime(200);
        expect(wrapper.emitted('update:search')?.[0]).toEqual(['Kertas']);

        const resetBtn = wrapper.findAll('button').find((b) => b.text().includes('Reset Filter'));
        await resetBtn?.trigger('click');
        expect(wrapper.emitted('reset')).toHaveLength(1);
    });

    it('ExpandableDataTable membuka baris detail saat diklik dan aksi sticky tidak memicu toggle', async () => {
        let actionClicked = false;
        const wrapper = mount(ExpandableDataTable, {
            props: {
                columns: [{ key: 'ref', label: 'No. Bukti' }],
                rows: [{ id: 1, ref: 'BKK-001', note: 'Detail rahasia' }],
            },
            slots: {
                expanded: '<span>Detail rahasia</span>',
                actions: `<button type="button" class="act-btn">Edit</button>`,
            },
        });
        expect(wrapper.find('[data-expanded-row="1"]').exists()).toBe(false);

        const actBtn = wrapper.find('.act-btn');
        actBtn.element.addEventListener('click', () => {
            actionClicked = true;
        });
        await actBtn.trigger('click');
        expect(actionClicked).toBe(true);
        expect(wrapper.find('[data-expanded-row="1"]').exists()).toBe(false);

        await wrapper.find('tbody tr').trigger('click');
        expect(wrapper.find('[data-expanded-row="1"]').exists()).toBe(true);
        expect(wrapper.text()).toContain('Detail rahasia');
    });

    it('AuditDiffViewer menyorot perbedaan before/after dan mendukung mode split & stacked', async () => {
        const wrapper = mount(AuditDiffViewer, {
            props: {
                before: { amount: 100, note: 'Lama', same: 'Tetap' },
                after: { amount: 200, note: 'Baru', same: 'Tetap' },
            },
        });
        expect(wrapper.text()).toContain('2 perubahan');
        expect(wrapper.find('[data-diff-layout="split"]').exists()).toBe(true);
        expect(wrapper.text()).toContain('100');
        expect(wrapper.text()).toContain('200');
        expect(wrapper.text()).not.toContain('Tetap');

        await wrapper.find('button[aria-label="Tampilan bertumpuk"]').trigger('click');
        expect(wrapper.find('[data-diff-layout="stacked"]').exists()).toBe(true);
    });

    it('ApprovalBanner menampilkan status Pending/Approved/Rejected dan catatan pemeriksa', async () => {
        const wrapper = mount(ApprovalBanner, {
            props: { status: 'pending', note: 'Cek lampiran', reviewer: 'Kepsek' },
            slots: { actions: '<button type="button">Setujui</button>' },
        });
        expect(wrapper.text()).toContain('Pending');
        expect(wrapper.text()).toContain('Cek lampiran');
        expect(wrapper.text()).toContain('Setujui');

        await wrapper.setProps({ status: 'approved' });
        expect(wrapper.text()).toContain('Approved');

        await wrapper.setProps({ status: 'rejected' });
        expect(wrapper.text()).toContain('Rejected');
    });
});

describe('UI-Kit Phase 7 Domain Pack (E-Commerce & POS)', () => {
    beforeEach(() => {
        document.body.innerHTML = '';
    });

    it('VariantMatrixSelector menonaktifkan kombinasi stok habis dan memancarkan varian aktif', async () => {
        const wrapper = mount(VariantMatrixSelector, {
            props: {
                modelValue: { color: 'navy', size: 'M' },
                attributes: [
                    {
                        key: 'color',
                        label: 'Warna',
                        type: 'swatch',
                        options: [
                            { value: 'navy', label: 'Navy', swatchColor: '#1e3a5f' },
                            { value: 'maroon', label: 'Maroon', swatchColor: '#7f1d1d' },
                        ],
                    },
                    {
                        key: 'size',
                        label: 'Ukuran',
                        type: 'pill',
                        options: [
                            { value: 'M', label: 'M' },
                            { value: 'L', label: 'L' },
                        ],
                    },
                ],
                combinations: [
                    { sku: 'NV-M', attributes: { color: 'navy', size: 'M' }, stock: 5, price: 100000 },
                    { sku: 'NV-L', attributes: { color: 'navy', size: 'L' }, stock: 0, price: 105000 },
                    { sku: 'MR-M', attributes: { color: 'maroon', size: 'M' }, stock: 3, price: 100000 },
                ],
            },
        });

        expect(wrapper.text()).toContain('NV-M');
        expect(wrapper.find('button[data-variant-value="L"]').attributes('disabled')).toBeDefined();

        await wrapper.find('button[data-variant-value="maroon"]').trigger('click');
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([{ color: 'maroon', size: 'M' }]);
        expect(wrapper.emitted('select-variant')?.[0]?.[0]).toMatchObject({ sku: 'MR-M' });
    });

    it('ProductGalleryZoom mengganti foto via thumbnail dan membuka lightbox layar penuh', async () => {
        const wrapper = mount(ProductGalleryZoom, {
            props: {
                modelValue: 0,
                images: [
                    { id: 1, src: 'data:image/svg+xml,<svg/>', alt: 'Foto 1', caption: 'Caption 1' },
                    { id: 2, src: 'data:image/svg+xml,<svg/>', alt: 'Foto 2', caption: 'Caption 2' },
                ],
            },
            attachTo: document.body,
        });

        await wrapper.find('button[data-thumb-index="1"]').trigger('click');
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([1]);

        await wrapper.find('[role="button"]').trigger('click');
        expect(document.body.querySelector('[role="dialog"]')).not.toBeNull();
        expect(document.body.textContent).toContain('Caption 1');

        const closeBtn = document.body.querySelector('button[aria-label="Tutup lightbox"]') as HTMLButtonElement;
        closeBtn.click();
        await wrapper.vm.$nextTick();
        expect(document.body.querySelector('[role="dialog"]')).toBeNull();
        wrapper.unmount();
    });

    it('QuantityStepper membatasi input minimum dan maksimum stok serta memancarkan limit-reached', async () => {
        const wrapper = mount(QuantityStepper, {
            props: { modelValue: 2, min: 1, max: 3 },
        });

        await wrapper.find('button[aria-label="Tambah jumlah"]').trigger('click');
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([3]);

        await wrapper.find('input').setValue('99');
        expect(wrapper.emitted('update:modelValue')?.[1]).toEqual([3]);
        expect(wrapper.emitted('limit-reached')?.[0]).toEqual(['max']);

        await wrapper.find('input').setValue('0');
        expect(wrapper.emitted('update:modelValue')?.[2]).toEqual([1]);
        expect(wrapper.emitted('limit-reached')?.[1]).toEqual(['min']);
    });

    it('CartDrawer menghitung subtotal/diskon/total, menerapkan promo, dan menangani keranjang kosong', async () => {
        const wrapper = mount(CartDrawer, {
            props: {
                open: true,
                items: [{ id: 1, name: 'Buku Tulis', price: 50000, quantity: 2, stock: 5 }],
                appliedPromo: { code: 'DISKON10', discountAmount: 10000 },
            },
            attachTo: document.body,
        });

        expect(document.body.textContent).toContain('Rp 100.000');
        expect(document.body.textContent).toContain('Rp 90.000');

        const promoInput = document.body.querySelector('input[placeholder*="KOPERASI10"]') as HTMLInputElement;
        promoInput.value = 'gratis5k';
        promoInput.dispatchEvent(new Event('input'));
        await wrapper.vm.$nextTick();

        const applyBtn = Array.from(document.body.querySelectorAll('button')).find((b) =>
            b.textContent?.includes('Terapkan'),
        );
        applyBtn?.click();
        expect(wrapper.emitted('apply-promo')?.[0]).toEqual(['GRATIS5K']);

        await wrapper.setProps({ items: [] });
        expect(document.body.textContent).toContain('Keranjang masih kosong');
        wrapper.unmount();
    });

    it('OrderTrackingStepper merender status tahapan, nomor resi, dan toggle log kurir', async () => {
        const wrapper = mount(OrderTrackingStepper, {
            props: {
                currentStage: 2,
                courier: 'JNE Reguler',
                trackingNumber: 'JNE-12345',
                logs: [{ id: 1, timestamp: '25 Des', location: 'Jakarta', description: 'Dalam perjalanan' }],
            },
        });
        expect(wrapper.findAll('[data-stage-status="completed"]')).toHaveLength(2);
        expect(wrapper.findAll('[data-stage-status="current"]')).toHaveLength(1);
        expect(wrapper.text()).toContain('JNE-12345');
        expect(wrapper.text()).toContain('Dalam perjalanan');

        await wrapper.find('button[aria-expanded="true"]').trigger('click');
        expect(wrapper.text()).not.toContain('Dalam perjalanan');
    });

    it('StarRatingInput dan RatingSummary mendukung setengah bintang keyboard dan filter klik', async () => {
        const rating = mount(StarRatingInput, {
            props: { modelValue: 3.5, allowHalf: true },
        });
        expect(rating.text()).toContain('3,5 / 5');
        await rating.find('[role="slider"]').trigger('keydown', { key: 'ArrowRight' });
        expect(rating.emitted('update:modelValue')?.[0]).toEqual([4]);

        const summary = mount(RatingSummary, {
            props: {
                interactive: true,
                distribution: [
                    { stars: 5, count: 8 },
                    { stars: 4, count: 2 },
                    { stars: 3, count: 0 },
                    { stars: 2, count: 0 },
                    { stars: 1, count: 0 },
                ],
            },
        });
        expect(summary.text()).toContain('4,8');
        expect(summary.text()).toContain('80%');
        expect(summary.text()).toContain('10 ulasan');

        await summary.findAll('button')[0].trigger('click');
        expect(summary.emitted('select-star')?.[0]).toEqual([5]);
    });

    it('QuickPosGrid menampilkan badge stok menipis, badge keranjang, menonaktifkan stok habis, dan shortcut keyboard', async () => {
        const wrapper = mount(QuickPosGrid, {
            props: {
                products: [
                    { id: 'a', name: 'Buku', price: 10000, stock: 3, shortcut: '1' },
                    { id: 'b', name: 'Almamater', price: 150000, stock: 0, shortcut: '2' },
                ],
                cartQuantities: { a: 2 },
            },
            attachTo: document.body,
        });

        expect(wrapper.find('[data-cart-badge]').text()).toBe('2');
        expect(wrapper.text()).toContain('Stok: 3');
        expect(wrapper.text()).toContain('Habis');
        expect(wrapper.find('button[data-pos-product="b"]').attributes('disabled')).toBeDefined();

        window.dispatchEvent(new KeyboardEvent('keydown', { key: '1' }));
        expect(wrapper.emitted('add')?.[0]?.[0]).toMatchObject({ id: 'a' });

        window.dispatchEvent(new KeyboardEvent('keydown', { key: '2' }));
        expect(wrapper.emitted('add')).toHaveLength(1);
        wrapper.unmount();
    });
});

describe('UI-Kit Phase 8 Domain Pack (Project Management & Collaboration)', () => {
    beforeEach(() => {
        document.body.innerHTML = '';
    });

    it('PriorityBadge dan StatusPill membuka inline dropdown dan memancarkan pilihan baru', async () => {
        const pb = mount(PriorityBadge, {
            props: { modelValue: 'low' },
            attachTo: document.body,
        });
        await pb.find('button').trigger('click');
        const urgentBtn = Array.from(document.body.querySelectorAll('[role="option"]')).find((el) =>
            el.textContent?.includes('Urgent'),
        ) as HTMLButtonElement;
        urgentBtn.click();
        expect(pb.emitted('update:modelValue')?.[0]).toEqual(['urgent']);
        pb.unmount();

        const sp = mount(StatusPill, {
            props: { modelValue: 'todo' },
            attachTo: document.body,
        });
        await sp.find('button').trigger('click');
        const doneBtn = Array.from(document.body.querySelectorAll('[role="option"]')).find((el) =>
            el.textContent?.includes('Done'),
        ) as HTMLButtonElement;
        doneBtn.click();
        expect(sp.emitted('update:modelValue')?.[0]).toEqual(['done']);
        sp.unmount();
    });

    it('AssigneeSelector memfilter anggota tim di popover dan memilih multi-anggota', async () => {
        const members = [
            { id: 'u1', name: 'Siti Rahmawati', role: 'Bendahara' },
            { id: 'u2', name: 'Ahmad Fauzi', role: 'Cadangan' },
        ];
        const wrapper = mount(AssigneeSelector, {
            props: { members, modelValue: ['u1'] },
            attachTo: document.body,
        });
        expect(wrapper.text()).toContain('Siti Rahmawati');

        await wrapper.find('button').trigger('click');
        const search = document.body.querySelector('input[type="text"]') as HTMLInputElement;
        search.value = 'Ahmad';
        search.dispatchEvent(new Event('input'));
        await wrapper.vm.$nextTick();

        const opt = document.body.querySelector('[role="option"]') as HTMLButtonElement;
        expect(opt.textContent).toContain('Ahmad Fauzi');
        opt.click();
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([['u1', 'u2']]);
        wrapper.unmount();
    });

    it('KanbanBoard memindahkan kartu antar kolom via drag-and-drop dan mendukung quick-add Enter', async () => {
        const wrapper = mount(KanbanBoard, {
            props: {
                modelValue: [
                    { id: 'todo', title: 'To Do', cards: [{ id: 'c1', title: 'Tugas Satu' }] },
                    { id: 'done', title: 'Done', cards: [] },
                ],
            },
        });

        const card = wrapper.find('[data-kanban-card="c1"]');
        const doneCol = wrapper.find('[data-kanban-column="done"]');
        await card.trigger('dragstart');
        await doneCol.trigger('dragover');
        await doneCol.trigger('drop');

        expect(wrapper.emitted('card-move')?.[0]?.[0]).toMatchObject({
            cardId: 'c1',
            fromColumnId: 'todo',
            toColumnId: 'done',
        });

        await wrapper.find('button[aria-label="Tambah kartu di To Do"]').trigger('click');
        const quickInput = wrapper.find('input[placeholder="Judul tugas baru..."]');
        await quickInput.setValue('Tugas Baru');
        await quickInput.trigger('keydown', { key: 'Enter' });
        expect(wrapper.emitted('card-add')?.[0]?.[0]).toMatchObject({
            columnId: 'todo',
            card: { title: 'Tugas Baru' },
        });
    });

    it('GanttTimelineLite merender batang durasi, progres persen, marker Hari Ini, dan toggle skala', async () => {
        const wrapper = mount(GanttTimelineLite, {
            props: {
                today: '2026-12-25',
                tasks: [
                    { id: 't1', title: 'Tahap 1', startDate: '2026-12-20', endDate: '2026-12-24', progress: 100 },
                    { id: 't2', title: 'Tahap 2', startDate: '2026-12-24', endDate: '2026-12-28', progress: 50, dependsOn: ['t1'] },
                ],
            },
        });
        expect(wrapper.find('[data-today-marker]').exists()).toBe(true);
        expect(wrapper.find('[data-gantt-bar="t2"]').text()).toContain('50%');

        const weekBtn = wrapper.findAll('button').find((b) => b.text().trim() === 'Minggu');
        await weekBtn?.trigger('click');
        expect(wrapper.text()).toContain('–');
    });

    it('ChecklistProgress menampilkan progres 3/5 Selesai – 60%, sembunyikan selesai, dan tambah item Enter', async () => {
        const wrapper = mount(ChecklistProgress, {
            props: {
                modelValue: [
                    { id: 1, title: 'Satu', completed: true },
                    { id: 2, title: 'Dua', completed: true },
                    { id: 3, title: 'Tiga', completed: true },
                    { id: 4, title: 'Empat', completed: false },
                    { id: 5, title: 'Lima', completed: false },
                ],
            },
        });
        expect(wrapper.text()).toContain('3/5 Selesai – 60%');

        const hideBtn = wrapper.findAll('button').find((b) => b.text().includes('Sembunyikan selesai'));
        await hideBtn?.trigger('click');
        expect(wrapper.text()).not.toContain('Satu');
        expect(wrapper.text()).toContain('Empat');

        const input = wrapper.find('input[type="text"]');
        await input.setValue('Enam');
        await input.trigger('keydown', { key: 'Enter' });
        expect(wrapper.emitted('add')?.[0]?.[0]).toMatchObject({ title: 'Enam', completed: false });
    });

    it('CommentThread merender balasan bersarang, label (diedit), toggle reaksi, dan kirim balasan', async () => {
        const wrapper = mount(CommentThread, {
            props: {
                comments: [
                    {
                        id: 'c1',
                        author: { name: 'Siti' },
                        content: 'Komentar utama',
                        createdAt: '2 jam lalu',
                        edited: true,
                        reactions: [{ key: 'like', count: 2, reacted: false }],
                        replies: [
                            { id: 'r1', author: { name: 'Ahmad' }, content: 'Balasan bersarang', createdAt: '10 menit lalu' },
                        ],
                    },
                ],
            },
        });
        expect(wrapper.text()).toContain('2 jam lalu');
        expect(wrapper.text()).toContain('(diedit)');
        expect(wrapper.text()).toContain('Balasan bersarang');

        await wrapper.find('button[aria-pressed="false"]').trigger('click');
        expect(wrapper.emitted('toggle-reaction')?.[0]).toEqual([{ commentId: 'c1', reactionKey: 'like' }]);

        const replyBtn = wrapper.findAll('button').find((b) => b.text().trim() === 'Balas');
        await replyBtn?.trigger('click');
        const replyInput = wrapper.find('input[placeholder="Tulis balasan..."]');
        await replyInput.setValue('Siap dicek');
        await replyInput.trigger('keydown', { key: 'Enter' });
        expect(wrapper.emitted('add-comment')?.[0]).toEqual([{ content: 'Siap dicek', parentId: 'c1' }]);
    });
});

describe('UI-Kit Phase 9 Domain Pack (Booking & Calendar)', () => {
    beforeEach(() => {
        document.body.innerHTML = '';
    });

    it('TimeSlotPicker mengelompokkan sesi Pagi/Siang/Sore dan menonaktifkan slot penuh/terlewat', async () => {
        const wrapper = mount(TimeSlotPicker, {
            props: {
                modelValue: null,
                slots: [
                    { id: 's1', time: '08:00', status: 'past' },
                    { id: 's2', time: '10:00', status: 'available' },
                    { id: 's3', time: '13:00', status: 'full' },
                    { id: 's4', time: '16:00', status: 'available' },
                ],
            },
        });
        expect(wrapper.find('[data-slot-session="pagi"]').exists()).toBe(true);
        expect(wrapper.find('[data-slot-session="siang"]').exists()).toBe(true);
        expect(wrapper.find('[data-slot-session="sore"]').exists()).toBe(true);
        expect(wrapper.find('[data-slot-id="s1"]').attributes('disabled')).toBeDefined();
        expect(wrapper.find('[data-slot-id="s3"]').attributes('disabled')).toBeDefined();

        await wrapper.find('[data-slot-id="s2"]').trigger('click');
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual(['s2']);
    });

    it('WeeklyScheduleGrid merender blok agenda dan membuka popover detail saat diklik', async () => {
        const wrapper = mount(WeeklyScheduleGrid, {
            props: {
                events: [
                    {
                        id: 'e1',
                        title: 'Rapat BOS',
                        dayIndex: 1,
                        startHour: 9,
                        endHour: 11,
                        location: 'Ruang Rapat',
                        organizer: 'Bendahara',
                        status: 'Terkonfirmasi',
                    },
                ],
            },
            attachTo: document.body,
        });

        await wrapper.find('[data-schedule-event="e1"]').trigger('click');
        expect(document.body.querySelector('[role="dialog"]')).not.toBeNull();
        expect(document.body.textContent).toContain('Ruang Rapat');
        expect(document.body.textContent).toContain('Terkonfirmasi');
        wrapper.unmount();
    });

    it('AvailabilityHeatmap menampilkan level kapasitas, menonaktifkan tanggal penuh, dan memancarkan tanggal terpilih', async () => {
        const wrapper = mount(AvailabilityHeatmap, {
            props: {
                year: 2026,
                month: 11,
                modelValue: null,
                availability: [
                    { date: '2026-12-10', availableSlots: 6, totalSlots: 8, level: 'high' },
                    { date: '2026-12-11', availableSlots: 2, totalSlots: 8, level: 'limited' },
                    { date: '2026-12-12', availableSlots: 0, totalSlots: 8, level: 'full' },
                ],
            },
        });
        expect(wrapper.find('[data-heatmap-date="2026-12-10"]').attributes('data-heatmap-level')).toBe('high');
        expect(wrapper.find('[data-heatmap-date="2026-12-11"]').attributes('data-heatmap-level')).toBe('limited');
        expect(wrapper.find('[data-heatmap-date="2026-12-12"]').attributes('disabled')).toBeDefined();

        await wrapper.find('[data-heatmap-date="2026-12-10"]').trigger('click');
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual(['2026-12-10']);
    });

    it('GuestCounterPopover menegakkan batas min/max kategori dan kapasitas total maxTotal', async () => {
        const wrapper = mount(GuestCounterPopover, {
            props: {
                maxTotal: 3,
                minTotal: 1,
                modelValue: { adult: 2, child: 0 },
                categories: [
                    { key: 'adult', label: 'Dewasa', min: 1, max: 3 },
                    { key: 'child', label: 'Anak', min: 0, max: 3 },
                ],
            },
            attachTo: document.body,
        });

        await wrapper.find('button').trigger('click');
        const addChild = document.body.querySelector('button[aria-label="Tambah Anak"]') as HTMLButtonElement;
        addChild.click();
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([{ adult: 2, child: 1 }]);

        await wrapper.setProps({ modelValue: { adult: 2, child: 1 } });
        const addAdult = document.body.querySelector('button[aria-label="Tambah Dewasa"]') as HTMLButtonElement;
        expect(addAdult.disabled).toBe(true);
        wrapper.unmount();
    });
});

describe('UI-Kit Phase 10 Domain Pack (CMS, Media & SaaS Settings)', () => {
    beforeEach(() => {
        document.body.innerHTML = '';
    });

    it('MediaLibraryModal memfilter tipe dokumen, beralih mode List, dan mengonfirmasi aset terpilih', async () => {
        const assets = [
            { id: '1', name: 'foto.png', type: 'image' as const, url: 'https://example.test/foto.png', sizeBytes: 10240 },
            { id: '2', name: 'laporan.pdf', type: 'document' as const, url: 'https://example.test/laporan.pdf', sizeBytes: 51200 },
        ];
        const wrapper = mount(MediaLibraryModal, {
            props: { open: true, assets, multiple: false },
            attachTo: document.body,
        });

        const docFilter = document.body.querySelector('button[data-media-filter="document"]') as HTMLButtonElement;
        docFilter.click();
        await wrapper.vm.$nextTick();

        expect(document.body.querySelector('[data-media-id="1"]')).toBeNull();
        expect(document.body.querySelector('[data-media-id="2"]')).not.toBeNull();

        const listBtn = document.body.querySelector('button[aria-label="Tampilan daftar"]') as HTMLButtonElement;
        listBtn.click();
        await wrapper.vm.$nextTick();
        expect(document.body.querySelector('[data-media-view="list"]')).not.toBeNull();

        const docItem = document.body.querySelector('[data-media-id="2"]') as HTMLButtonElement;
        docItem.click();
        await wrapper.vm.$nextTick();

        const confirmBtn = Array.from(document.body.querySelectorAll('button')).find((b) =>
            b.textContent?.includes('Pilih Aset'),
        );
        confirmBtn?.click();
        expect(wrapper.emitted('confirm')?.[0]?.[0]).toMatchObject([{ id: '2', name: 'laporan.pdf' }]);
        wrapper.unmount();
    });

    it('PermissionMatrix menampilkan checkbox indeterminate dan mendukung Pilih Semua Baris & Kolom', async () => {
        const wrapper = mount(PermissionMatrix, {
            props: {
                modules: [
                    { key: 'm1', label: 'Modul Satu' },
                    { key: 'm2', label: 'Modul Dua' },
                ],
                modelValue: { m1: ['view'], m2: [] },
            },
        });

        expect(wrapper.find('[data-matrix-row="m1"] input').attributes('aria-checked')).toBe('mixed');
        expect(wrapper.find('[data-matrix-col="view"] input').attributes('aria-checked')).toBe('mixed');

        await wrapper.find('[data-matrix-row="m1"] input').trigger('change');
        const afterRow = wrapper.emitted('update:modelValue')?.[0]?.[0] as Record<string, string[]>;
        expect(afterRow.m1).toEqual(['view', 'create', 'edit', 'delete']);

        await wrapper.find('[data-matrix-col="view"] input').trigger('change');
        const afterCol = wrapper.emitted('update:modelValue')?.[1]?.[0] as Record<string, string[]>;
        expect(afterCol.m2).toContain('view');
    });

    it('KeyValueEditor mendukung toggle sensor teks rahasia, tambah baris, dan hapus baris', async () => {
        const wrapper = mount(KeyValueEditor, {
            props: {
                modelValue: [{ id: '1', key: 'API_KEY', value: 'secret', secret: true }],
            },
        });
        expect(wrapper.find('input[data-kv-value="1"]').attributes('type')).toBe('password');

        await wrapper.find('button[aria-label="Tampilkan nilai"]').trigger('click');
        const updated = wrapper.emitted('update:modelValue')?.[0]?.[0] as Array<{ secret: boolean }>;
        expect(updated[0].secret).toBe(false);

        const addBtn = wrapper.findAll('button').find((b) => b.text().includes('Tambah Baris'));
        await addBtn?.trigger('click');
        expect((wrapper.emitted('update:modelValue')?.[1]?.[0] as unknown[]).length).toBe(2);

        await wrapper.find('button[aria-label="Hapus baris"]').trigger('click');
        expect((wrapper.emitted('update:modelValue')?.[2]?.[0] as unknown[]).length).toBe(0);
    });

    it('ApiKeyGeneratorCard menyensor token, membuka sementara, dan meminta konfirmasi sebelum revoke', async () => {
        const wrapper = mount(ApiKeyGeneratorCard, {
            props: {
                apiKey: { id: 'k1', name: 'Prod Key', token: 'sk_live_123456784x9a', prefix: 'sk_live_' },
            },
            attachTo: document.body,
        });

        expect(wrapper.find('[data-api-token]').text()).toBe('sk_live_••••••••4x9a');
        await wrapper.find('button[aria-label="Tampilkan token"]').trigger('click');
        expect(wrapper.find('[data-api-token]').text()).toBe('sk_live_123456784x9a');

        const revokeBtn = wrapper.findAll('button').find((b) => b.text().includes('Cabut Token'));
        await revokeBtn?.trigger('click');
        expect(document.body.querySelector('[role="alertdialog"]')).not.toBeNull();

        const confirmRevoke = Array.from(document.body.querySelectorAll('button')).find((b) =>
            b.textContent?.includes('Ya, Cabut Token'),
        );
        confirmRevoke?.click();
        expect(wrapper.emitted('revoke')?.[0]).toEqual(['k1']);
        wrapper.unmount();
    });

    it('DangerZoneCard mengunci tombol eksekusi sampai teks konfirmasi sesuai', async () => {
        const wrapper = mount(DangerZoneCard, {
            props: { confirmText: 'HAPUS-SEMUA', actionLabel: 'Reset' },
        });
        const execBtn = wrapper.findAll('button').find((b) => b.text().includes('Reset'))!;
        expect(execBtn.attributes('disabled')).toBeDefined();

        await wrapper.find('input').setValue('HAPUS');
        expect(execBtn.attributes('disabled')).toBeDefined();

        await wrapper.find('input').setValue('HAPUS-SEMUA');
        expect(execBtn.attributes('disabled')).toBeUndefined();

        await execBtn.trigger('click');
        expect(wrapper.emitted('confirm')).toHaveLength(1);
    });
});

describe('UI-Kit Dual-Icon Architecture (UiIcon vs StickerIcon)', () => {
    it('UiIcon memakai currentColor, ukuran standar, shrink-0, dan mendukung slot SVG', () => {
        const byName = mount(UiIcon, { props: { name: 'search', size: 'lg' } });
        const svg = byName.find('svg');
        expect(svg.attributes('stroke')).toBe('currentColor');
        expect(svg.classes()).toEqual(expect.arrayContaining(['shrink-0', 'w-6', 'h-6']));
        expect(svg.find('circle').exists()).toBe(true);

        const bySlot = mount(UiIcon, {
            props: { size: 'xs' },
            slots: { default: '<path d="M0 0h24" />' },
        });
        expect(bySlot.classes()).toEqual(expect.arrayContaining(['w-3.5', 'h-3.5']));
        expect(bySlot.find('path').exists()).toBe(true);
    });

    it('StickerIcon memakai skala ilustrasi, drop-shadow, dan efek interaktif opsional', () => {
        const plain = mount(StickerIcon, { props: { name: 'wallet', size: 'xl' } });
        expect(plain.classes()).toEqual(expect.arrayContaining(['w-24', 'h-24', 'drop-shadow-sm']));
        expect(plain.classes()).not.toContain('hover:scale-105');

        const interactive = mount(StickerIcon, { props: { name: 'wallet', size: 'sm', interactive: true } });
        expect(interactive.classes()).toEqual(expect.arrayContaining(['w-8', 'h-8', 'hover:scale-105', 'transition-transform']));
    });

    it('UiEmptyState, StatCard, FileUploader, dan ApprovalBanner menerima prop sticker', () => {
        const empty = mount(UiEmptyState, { props: { title: 'Kosong', sticker: 'scan' } });
        expect(empty.find('[data-sticker-icon]').exists()).toBe(true);

        const stat = mount(StatCard, { props: { title: 'Kas', value: 'Rp 1', sticker: 'cash-in' } });
        expect(stat.find('[data-sticker-icon]').exists()).toBe(true);

        const uploader = mount(FileUploader, { props: { modelValue: [], sticker: 'report' } });
        expect(uploader.find('[data-sticker-icon]').exists()).toBe(true);

        const banner = mount(ApprovalBanner, { props: { status: 'pending', sticker: 'audit' } });
        expect(banner.find('[data-sticker-icon]').exists()).toBe(true);
    });
});

describe('UI-Kit Progress & Charts', () => {
    it('UiProgress menampilkan angka aktual >100% saat showActualValue aktif sambil membatasi lebar bar 100%', () => {
        const wrapper = mount(UiProgress, {
            props: { value: 125.4, variant: 'danger', showActualValue: true, maxDecimals: 1 },
        });
        expect(wrapper.text()).toContain('125,4%');
        const bar = wrapper.find('[role="progressbar"] > div');
        expect(bar.attributes('style')).toContain('width: 100%');
    });

    it('DonutChart merender segmen dan legenda serta empty state', async () => {
        const empty = mount(DonutChart, { props: { items: [], emptyText: 'Data kosong' } });
        expect(empty.text()).toContain('Data kosong');

        const chart = mount(DonutChart, {
            props: {
                items: [
                    { label: 'ATK', value: 300 },
                    { label: 'Listrik', value: 700 },
                ],
                centerLabel: 'Total',
            },
        });
        expect(chart.text()).toContain('ATK');
        expect(chart.text()).toContain('30%');
        expect(chart.text()).toContain('70%');

        await chart.findAll('button')[0].trigger('mouseenter');
        expect(chart.text()).toContain('30% dari total');
    });

    it('AreaTrendChart merender garis tren dan empty state', () => {
        const empty = mount(AreaTrendChart, { props: { labels: [], series: [], emptyText: 'Belum ada tren' } });
        expect(empty.text()).toContain('Belum ada tren');

        const chart = mount(AreaTrendChart, {
            props: {
                labels: ['01 Des', '02 Des', '03 Des'],
                series: [{ name: 'Saldo', data: [1000, 1500, 1200] }],
            },
        });
        expect(chart.find('svg').exists()).toBe(true);
        expect(chart.text()).toContain('01 Des');
    });

    it('GroupedBarChart merender batang perbandingan dan empty state', () => {
        const empty = mount(GroupedBarChart, { props: { categories: [], series: [], emptyText: 'Tidak ada batang' } });
        expect(empty.text()).toContain('Tidak ada batang');

        const chart = mount(GroupedBarChart, {
            props: {
                categories: ['Okt', 'Nov'],
                series: [
                    { name: 'Masuk', data: [500, 700] },
                    { name: 'Keluar', data: [300, 400] },
                ],
                showNetDiff: true,
            },
        });
        expect(chart.text()).toContain('Okt');
        expect(chart.text()).toContain('Masuk');
        expect(chart.text()).toContain('Keluar');
    });

    it('StatCard mendukung numericValue dan formatNumeric', async () => {
        const card = mount(StatCard, {
            props: {
                title: 'Saldo Akhir',
                value: 'Rp0',
                numericValue: 1500000,
                formatNumeric: (val: number) => `Rp${Math.round(val).toLocaleString('id-ID')}`,
            },
        });
        expect(card.text()).toContain('Rp1.500.000');
    });
});
