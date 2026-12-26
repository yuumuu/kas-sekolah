<script setup lang="ts">
import AppIcon from '@/components/AppIcon.vue';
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
    Badge,
    Breadcrumb,
    BulkActionBar,
    Button,
    Card,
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
    Separator,
    Slider,
    SortableList,
    StarRatingInput,
    StatCard,
    StatusPill,
    Stepper,
    StickerIcon,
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
    UiCommandTrigger,
    UiEmptyState,
    UiIcon,
    UiKbd,
    UiPagination,
    UiProgress,
    UiSelect,
    UiSkeleton,
    UiTable,
    VariantMatrixSelector,
    WeeklyScheduleGrid,
    type ApiKeyInfo,
    type AppliedPromo,
    type ApprovalStatus,
    type CartItem,
    type ChecklistItem,
    type ComboboxOption,
    type CommandItem,
    type CommentItem,
    type DataTableColumn,
    type DateRangeValue,
    type DayAvailability,
    type DocumentStampStatus,
    type ExpandableColumn,
    type FilterDefinition,
    type FilterValues,
    type FinancialStatementRow,
    type FiscalPeriodMode,
    type FiscalPeriodStatus,
    type FiscalPeriodValue,
    type GalleryImage,
    type GanttTask,
    type GuestCategory,
    type JournalAccountOption,
    type JournalEntryLine,
    type KanbanColumn,
    type KeyValuePair,
    type MediaAsset,
    type MenuItem,
    type OrderTrackingStage,
    type PermissionModule,
    type PermissionState,
    type PosProduct,
    type RatingDistributionItem,
    type ScheduleEvent,
    type SortableListItem,
    type StepItem,
    type TaskPriority,
    type TeamMember,
    type TimelineItem,
    type TimeSlotItem,
    type TrackingLogEntry,
    type TreeNode,
    type UploadFileItem,
    type VariantAttribute,
    type VariantCombination,
} from '@/components/ui/kit';
import { useIconPack, type IconPack } from '@/composables/useIconPack';
import { useTableDensity } from '@/composables/useTableDensity';
import { useTheme } from '@/composables/useTheme';
import { useToast } from '@/composables/useToast';
import { formatRupiah } from '@/utils/format';
import { Head } from '@inertiajs/vue3';
import {
    CheckCircle2,
    Copy,
    Download,
    Eye,
    FileSpreadsheet,
    FileText,
    Lock,
    Moon,
    Pencil,
    Plus,
    Receipt,
    Search,
    ShoppingCart,
    SlidersHorizontal,
    Sun,
    Trash2,
    TriangleAlert,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

const { theme, toggleTheme } = useTheme();
const { iconPack, setIconPack, options: iconPackOptions } = useIconPack();
const { density, setDensity } = useTableDensity();

const activeSection = ref('tokens');
const activeTabUnderline = ref('all');
const activeTabPills = ref('weekly');
const currentPage = ref(2);

// Accordion state
const accordionSingle = ref('q1');
const accordionMultiple = ref<string[]>(['m1', 'm2']);
const accordionItems = [
    {
        key: 'q1',
        title: 'Bagaimana cara kerja kunci saldo awal akun?',
        subtitle: 'Aturan Bisnis BR-12',
        content: 'Saldo awal dan tanggal saldo awal akun otomatis terkunci begitu ada transaksi apa pun pada akun tersebut, termasuk transaksi berstatus void.',
    },
    {
        key: 'q2',
        title: 'Kapan lampiran bukti transaksi wajib diunggah?',
        subtitle: 'Aturan Bisnis BR-13',
        content: 'Untuk setiap pengeluaran dengan nominal lebih besar atau sama dengan ambang pengaturan (bawaan Rp100.000). Isi 0 untuk menonaktifkan kewajiban.',
    },
    {
        key: 'q3',
        title: 'Item Nonaktif (Disabled)',
        content: 'Tidak dapat dibuka.',
        disabled: true,
    },
];
const accordionMultiItems = [
    { key: 'm1', title: 'Mode Multiple — Panel 1', content: 'Beberapa panel dapat terbuka secara bersamaan.' },
    { key: 'm2', title: 'Mode Multiple — Panel 2', content: 'Animasi tinggi menggunakan CSS grid-rows tanpa JavaScript berat.' },
];

// Form states
const inputSearch = ref('Toko ATK Harapan');
const inputAmount = ref('150000');
const inputPassword = ref('rahasia123');
const inputError = ref('0');
const selectValue = ref('bos');
const textareaAuto = ref('Baris pertama uraian transaksi.\nKetik beberapa baris tambahan untuk melihat tinggi textarea menyesuaikan otomatis.');

// Checkbox indeterminate ("Pilih Semua")
const subChecks = ref({ bos: true, spp: false, komite: true });
const allChecked = computed(() => Object.values(subChecks.value).every(Boolean));
const someChecked = computed(() => Object.values(subChecks.value).some(Boolean));
const isIndeterminate = computed(() => someChecked.value && !allChecked.value);
function toggleAll(next: boolean) {
    subChecks.value = { bos: next, spp: next, komite: next };
}

// RadioGroup, Switch, Slider, PinInput
const radioPolicy = ref<string | number>('warn');
const radioOrientation = ref<string | number>('all');
const switchOcr = ref(false);
const switchFutureDate = ref(true);
const sliderConfidence = ref<number | [number, number]>(75);
const sliderRange = ref<number | [number, number]>([1000000, 6500000]);
const pinOtp = ref('');
const pinMasked = ref('48');
const pinCompletedMsg = ref('');

// Removable tags demo
const initialTags = [
    { key: 'bos', label: 'Dana BOS', variant: 'brand' as const },
    { key: 'spp', label: 'SPP Harian', variant: 'success' as const },
    { key: 'komite', label: 'Komite Sekolah', variant: 'info' as const },
    { key: 'ocr', label: 'Perlu Diperiksa', variant: 'warning' as const },
    { key: 'void', label: 'Dibatalkan', variant: 'danger' as const },
];
const activeTags = ref([...initialTags]);
function removeTag(key: string) {
    activeTags.value = activeTags.value.filter((t) => t.key !== key);
}
function resetTags() {
    activeTags.value = [...initialTags];
}

// AvatarGroup demo
const teamAvatars = [
    { name: 'Bendahara Utama', status: 'online' as const },
    { name: 'Bendahara Cadangan', status: 'away' as const },
    { name: 'Kepala Sekolah', status: 'online' as const },
    { name: 'Pengawas Yayasan', status: 'offline' as const },
    { name: 'Staf Tata Usaha', status: 'busy' as const },
    { name: 'Auditor Internal', status: 'offline' as const },
];

// Overlays & Feedback
const toast = useToast();
const modalOpen = ref(false);
const modalSize = ref<'sm' | 'md' | 'lg' | 'xl' | '2xl' | 'full'>('md');
const modalInput = ref('');
const alertDialogOpen = ref(false);
const alertDialogLoading = ref(false);
const drawerOpen = ref(false);
const drawerSide = ref<'right' | 'left' | 'top' | 'bottom'>('right');
const lastMenuAction = ref('Belum ada aksi dipilih');
const alertVisible = ref(true);

const advancedMenuItems: MenuItem[] = [
    { key: 'label-main', type: 'label', label: 'Aksi Transaksi' },
    { key: 'view', label: 'Lihat Detail', icon: Eye, shortcut: ['Enter'] },
    { key: 'edit', label: 'Ubah Transaksi', icon: Pencil, shortcut: ['E'] },
    { key: 'copy', label: 'Salin Nomor Bukti', icon: Copy, shortcut: ['Ctrl', 'C'] },
    {
        key: 'export',
        label: 'Ekspor Sebagai',
        icon: Download,
        children: [
            { key: 'export-pdf', label: 'Dokumen PDF (A4)', icon: FileText },
            { key: 'export-xlsx', label: 'Spreadsheet Excel (.xlsx)', icon: FileSpreadsheet },
        ],
    },
    { key: 'sep-1', type: 'separator' },
    { key: 'void', label: 'Batalkan (Void)', icon: Trash2, danger: true, shortcut: ['Del'] },
];

const longBreadcrumbs = [
    { label: 'Beranda', href: '/dashboard' },
    { label: 'Buku Kas', href: '/buku-kas' },
    { label: '2026' },
    { label: 'Desember' },
    { label: 'Rekening Sekolah' },
    { label: 'Detail BKK-2612-001' },
];

// Komponen Kompleks Demo
const commandOpen = ref(false);
const commandItems: CommandItem[] = [
    { id: 'nav-dashboard', label: 'Buka Dashboard', group: 'Navigasi', href: '/dashboard', shortcut: ['G', 'D'] },
    { id: 'nav-ledger', label: 'Buka Buku Kas', group: 'Navigasi', href: '/buku-kas', shortcut: ['G', 'B'] },
    { id: 'nav-report', label: 'Buka Laporan Bulanan', group: 'Navigasi', href: '/laporan/bulanan', shortcut: ['G', 'L'] },
    { id: 'act-toast', label: 'Tampilkan Toast Sukses', group: 'Aksi Cepat', action: () => triggerToast('success') },
    { id: 'act-theme', label: 'Ganti Tema Terang / Gelap', group: 'Aksi Cepat', action: () => toggleTheme() },
];

const vendorOptions = ref<ComboboxOption[]>([
    { value: 'atk', label: 'Toko ATK Harapan', description: 'Alat tulis kantor' },
    { value: 'pln', label: 'PLN & Telkom', description: 'Listrik & internet' },
    { value: 'media', label: 'CV Media Belajar', description: 'Buku & bahan ujian' },
    { value: 'pos', label: 'Kantor Pos', description: 'Materai & kirim' },
]);
const comboboxValue = ref<string | number | null>('atk');
const comboboxAsyncValue = ref<string | number | null>(null);
const multiSelectOptions = ref<ComboboxOption[]>([
    { value: 'bos', label: 'BOS' },
    { value: 'spp', label: 'SPP' },
    { value: 'komite', label: 'Komite' },
    { value: 'donasi', label: 'Donasi' },
]);
const multiSelectValue = ref<Array<string | number>>(['bos', 'spp']);

async function fakeAsyncVendorSearch(q: string): Promise<ComboboxOption[]> {
    await new Promise((r) => setTimeout(r, 320));
    const lower = q.trim().toLowerCase();
    return vendorOptions.value.filter((opt) => opt.label.toLowerCase().includes(lower));
}

function addCreatedOption(label: string) {
    if (!vendorOptions.value.some((o) => o.label.toLowerCase() === label.toLowerCase())) {
        vendorOptions.value = [...vendorOptions.value, { value: label, label }];
    }
}

function addCreatedTagOption(label: string) {
    if (!multiSelectOptions.value.some((o) => o.label.toLowerCase() === label.toLowerCase())) {
        multiSelectOptions.value = [...multiSelectOptions.value, { value: label, label }];
    }
}

const pickedDate = ref<string | null>('2026-12-25');
const pickedRange = ref<DateRangeValue>({ start: '2026-12-19', end: '2026-12-25' });
function disableWeekends(iso: string): boolean {
    const day = new Date(`${iso}T00:00:00`).getDay();
    return day === 0 || day === 6;
}

const uploadFiles = ref<UploadFileItem[]>([
    { id: 'demo-1', name: 'kuitansi-atk.png', size: 245760, type: 'image/png', progress: 100, status: 'done' },
    { id: 'demo-2', name: 'nota-buram.jpg', size: 512000, type: 'image/jpeg', progress: 35, status: 'error', error: 'Koneksi terputus saat mengunggah.' },
]);
function retryUploadItem(item: UploadFileItem) {
    uploadFiles.value = uploadFiles.value.map((f) => (f.id === item.id ? { ...f, status: 'uploading', progress: 40, error: undefined } : f));
    setTimeout(() => {
        uploadFiles.value = uploadFiles.value.map((f) => (f.id === item.id ? { ...f, status: 'done', progress: 100 } : f));
    }, 600);
}

const editableTitle = ref('Pembelian Kertas HVS A4 (10 Rim)');
const editableAmount = ref('420000');

const wizardStep = ref(1);
const wizardSteps: StepItem[] = [
    { key: 'upload', title: 'Unggah Foto', description: '1–5 lembar kuitansi' },
    { key: 'verify', title: 'Verifikasi OCR', description: 'Cocokkan nominal & tanggal' },
    { key: 'confirm', title: 'Konfirmasi', description: 'Simpan ke Buku Kas' },
];
const verticalSteps: StepItem[] = [
    { key: 'v1', title: 'Selesai', description: 'Foto tersimpan privat.', status: 'completed' },
    { key: 'v2', title: 'Perlu Diperiksa', description: 'Angka total gagal dibaca.', status: 'error' },
    { key: 'v3', title: 'Simpan Transaksi', description: 'Menunggu konfirmasi bendahara.', status: 'upcoming' },
];

const dtColumns: DataTableColumn[] = [
    { key: 'date', label: 'Tanggal', sortable: true, width: '120px' },
    { key: 'ref', label: 'No. Bukti', sortable: true, width: '130px' },
    { key: 'description', label: 'Uraian', sortable: true },
    { key: 'source', label: 'Sumber', sortable: true, width: '110px' },
    { key: 'amount', label: 'Nominal', sortable: true, align: 'right', width: '140px' },
];
const dtRows = [
    { id: 1, date: '2026-12-02', ref: 'BKM-2612-001', description: 'Penerimaan SPP agregat harian', source: 'SPP', amount: 2400000 },
    { id: 2, date: '2026-12-04', ref: 'BKM-2612-002', description: 'Donasi alumni perpustakaan', source: 'Donasi', amount: 2000000 },
    { id: 3, date: '2026-12-05', ref: 'BKK-2612-001', description: 'Pembelian buku tulis & spidol', source: 'BOS', amount: 420000 },
    { id: 4, date: '2026-12-10', ref: 'BKK-2612-003', description: 'Tagihan listrik & internet', source: 'BOS', amount: 1750000 },
    { id: 5, date: '2026-12-15', ref: 'BKM-2612-003', description: 'Iuran komite kegiatan siswa', source: 'Komite', amount: 1800000 },
];
const dtSearch = ref('');
const dtSortBy = ref<string | null>('date');
const dtSortDir = ref<'asc' | 'desc'>('desc');
const dtSelected = ref<Array<string | number>>([1]);
const dtLoading = ref(false);
const dtEmpty = ref(false);

const sectionTabs = [
    { key: 'tokens', label: 'Token' },
    { key: 'iconography', label: 'Iconography' },
    { key: 'primitives', label: 'Primitives' },
    { key: 'forms', label: 'Forms' },
    { key: 'overlays', label: 'Overlays' },
    { key: 'navigation', label: 'Navigation' },
    { key: 'data-display', label: 'DataDisplay' },
    { key: 'feedback', label: 'Feedback' },
    { key: 'domain-pack', label: 'Domain Pack' },
    { key: 'ecommerce-pos', label: 'E-Commerce & POS' },
    { key: 'project-mgmt', label: 'Project & Collab' },
    { key: 'booking-cal', label: 'Booking & Kalender' },
    { key: 'cms-saas', label: 'CMS & SaaS' },
];

const colorSwatches = [
    { name: 'Primary (Attio Blue)', token: '--btn-primary-bg', light: '#266DF0', dark: '#3B82F6', cls: 'bg-[var(--btn-primary-bg)]' },
    { name: 'Canvas', token: '--bg-canvas', light: '#FFFFFF', dark: '#0D0E10', cls: 'bg-[var(--bg-canvas)] border border-[var(--border-strong)]' },
    { name: 'Sidebar', token: '--bg-sidebar', light: '#FAFAFA', dark: '#111316', cls: 'bg-[var(--bg-sidebar)] border border-[var(--border-default)]' },
    { name: 'Subtle', token: '--bg-subtle', light: '#F4F5F7', dark: '#1C1F24', cls: 'bg-[var(--bg-subtle)] border border-[var(--border-default)]' },
    { name: 'Success / Kas Masuk', token: '--success-fg', light: '#047857', dark: '#34D399', cls: 'bg-[var(--success-fg)]' },
    { name: 'Warning / OCR Ragu', token: '--warn-border', light: '#F59E0B', dark: '#D97706', cls: 'bg-[var(--warn-border)]' },
    { name: 'Danger / Kas Keluar', token: '--out-fg', light: '#BE123C', dark: '#FB7185', cls: 'bg-[var(--out-fg)]' },
    { name: 'Info', token: '--info-fg', light: '#1D4ED8', dark: '#93C5FD', cls: 'bg-[var(--info-fg)]' },
];

const selectOptions = [
    { value: 'bos', label: 'Dana BOS' },
    { value: 'spp', label: 'SPP (Agregat Harian)' },
    { value: 'komite', label: 'Komite Sekolah' },
    { value: 'donasi', label: 'Donasi', disabled: true },
];

const policyOptions = [
    { value: 'warn', label: 'Peringatan + Konfirmasi', description: 'Tampilkan dialog peringatan saat saldo Kas Tunai menjadi negatif.' },
    { value: 'block', label: 'Blokir Transaksi', description: 'Tolak penyimpanan apabila saldo Kas Tunai akan menjadi negatif.' },
];

const sampleTimeline: TimelineItem[] = [
    {
        id: 1,
        title: 'Kuitansi dipindai OCR',
        actor: 'Bendahara Utama',
        timestamp: '25 Des 2026, 09:12 WIB',
        description: 'Total terbaca Rp420.000 dari 2 foto nota toko alat tulis.',
        tone: 'info',
        icon: Receipt,
        badge: 'OCR',
    },
    {
        id: 2,
        title: 'Nominal diverifikasi manual',
        actor: 'Bendahara Cadangan',
        timestamp: '25 Des 2026, 09:18 WIB',
        description: 'Koreksi dari Rp400.000 menjadi Rp420.000 sesuai nota fisik.',
        tone: 'warning',
        icon: TriangleAlert,
        badge: 'Koreksi',
    },
    {
        id: 3,
        title: 'Transaksi disimpan ke Buku Kas',
        actor: 'Bendahara Utama',
        timestamp: '25 Des 2026, 09:20 WIB',
        description: 'Nomor bukti BKK-2612-001 dibuat otomatis dan bukti terlampir.',
        tone: 'success',
        icon: CheckCircle2,
        badge: 'Selesai',
    },
    {
        id: 4,
        title: 'Periode Desember ditutup',
        actor: 'Bendahara Utama',
        timestamp: '25 Des 2026, 16:40 WIB',
        tone: 'brand',
        icon: Lock,
        badge: 'Terkunci',
    },
];

// Fase 5 Demo States
const currencyValue = ref(1500000);
const currencyLimited = ref(250000);
const splitRatio = ref(44);

const bulkDemoItems = [
    { id: 'b1', ref: 'BKM-2612-001', label: 'SPP Agregat Harian' },
    { id: 'b2', ref: 'BKK-2612-001', label: 'Kertas HVS & Tinta' },
    { id: 'b3', ref: 'BKK-2612-002', label: 'Listrik & Internet' },
    { id: 'b4', ref: 'BKM-2612-002', label: 'Donasi Perpustakaan' },
];
const bulkDemoSelected = ref<string[]>([]);
function toggleBulkDemoItem(id: string, checked: boolean) {
    if (checked) {
        if (!bulkDemoSelected.value.includes(id)) {
            bulkDemoSelected.value = [...bulkDemoSelected.value, id];
        }
    } else {
        bulkDemoSelected.value = bulkDemoSelected.value.filter((item) => item !== id);
    }
}

const statLoading = ref(false);

// Iconography: Dual-Icon System
const uiIconSizes = ['xs', 'sm', 'md', 'lg'] as const;
const stickerIconSizes = ['sm', 'md', 'lg', 'xl'] as const;
const uiIconNames = ['search', 'check', 'x', 'plus', 'minus', 'trash', 'chevron-down', 'chevron-right', 'upload', 'file', 'folder', 'alert', 'info', 'copy', 'eye', 'lock', 'settings'] as const;
const stickerIconNames = ['dashboard', 'cash-in', 'cash-out', 'ledger', 'scan', 'report', 'audit', 'wallet', 'safe', 'warning', 'lock', 'empty-folder'] as const;

const accountTreeNodes: TreeNode[] = [
    {
        id: 'masuk',
        label: 'Kas Masuk',
        badge: 3,
        children: [
            { id: 'masuk-bos', label: 'Dana BOS', meta: 'Rp45.000.000' },
            { id: 'masuk-spp', label: 'SPP Agregat Harian', meta: 'Rp12.400.000' },
            { id: 'masuk-komite', label: 'Komite Sekolah', meta: 'Rp5.800.000' },
        ],
    },
    {
        id: 'keluar',
        label: 'Kas Keluar',
        badge: 2,
        children: [
            { id: 'keluar-atk', label: 'Alat Tulis Kantor', meta: 'Rp1.420.000' },
            {
                id: 'keluar-ops',
                label: 'Operasional',
                badge: 2,
                children: [
                    { id: 'keluar-listrik', label: 'Listrik Sekolah', meta: 'Rp1.250.000' },
                    { id: 'keluar-internet', label: 'Internet Fiber', meta: 'Rp500.000' },
                ],
            },
        ],
    },
];
const treeChecked = ref<Array<string | number>>(['masuk-bos', 'keluar-listrik']);
const treeSelected = ref<string | number | null>('masuk-bos');

const initialSortableSources: SortableListItem[] = [
    { id: 'bos', label: 'Dana BOS', description: 'Bantuan Operasional Sekolah', badge: 'Utama' },
    { id: 'spp', label: 'SPP Harian', description: 'Dicatat agregat per tanggal setor', badge: 'Rutin' },
    { id: 'komite', label: 'Komite Sekolah', description: 'Iuran kegiatan siswa & ekstrakurikuler', badge: 'Opsional' },
    { id: 'donasi', label: 'Donasi Alumni', description: 'Sumbangan tidak mengikat', badge: 'Insidentil' },
];
const sortableSources = ref<SortableListItem[]>([...initialSortableSources]);
function resetSortableSources() {
    sortableSources.value = [...initialSortableSources];
}

// Fase 6 Demo States: Domain Pack (Keuangan/Akuntansi & Admin Dashboard)
const showComparisonCol = ref(true);
const financialRows: FinancialStatementRow[] = [
    {
        id: 'grp-in',
        code: '4-000',
        label: 'ARUS KAS MASUK (PENERIMAAN)',
        type: 'group',
        children: [
            { id: 'in-bos', code: '4-101', label: 'Bantuan Operasional Sekolah (BOS)', type: 'item', amount: 45000000, previousAmount: 42000000, colorMode: 'income' },
            { id: 'in-spp', code: '4-102', label: 'SPP Agregat Harian', type: 'item', amount: 18450000, previousAmount: 17200000, colorMode: 'income' },
            { id: 'in-komite', code: '4-103', label: 'Sumbangan Komite Sekolah', type: 'item', amount: 6500000, previousAmount: 5000000, colorMode: 'income' },
            { id: 'sub-in', label: 'Subtotal Penerimaan Kas', type: 'subtotal', amount: 69950000, previousAmount: 64200000, colorMode: 'income' },
        ],
    },
    {
        id: 'grp-out',
        code: '5-000',
        label: 'ARUS KAS KELUAR (PENGELUARAN)',
        type: 'group',
        children: [
            { id: 'out-atk', code: '5-101', label: 'Alat Tulis Kantor & Fotokopi', type: 'item', amount: -3420000, previousAmount: -2850000, colorMode: 'expense' },
            {
                id: 'out-ops-grp',
                code: '5-200',
                label: 'Operasional Sekolah',
                type: 'group',
                level: 1,
                children: [
                    { id: 'out-listrik', code: '5-201', label: 'Listrik & Air (PLN/PDAM)', type: 'item', amount: -2750000, previousAmount: -2600000, colorMode: 'expense' },
                    { id: 'out-net', code: '5-202', label: 'Internet Fiber Optik', type: 'item', amount: -850000, previousAmount: -850000, colorMode: 'expense' },
                ],
            },
            { id: 'out-honor', code: '5-301', label: 'Honor Guru Ekstrakurikuler', type: 'item', amount: -14500000, previousAmount: -14000000, colorMode: 'expense' },
            { id: 'sub-out', label: 'Subtotal Pengeluaran Kas', type: 'subtotal', amount: -21520000, previousAmount: -20300000, colorMode: 'expense' },
        ],
    },
    { id: 'surplus', label: 'Surplus / (Defisit) Periode Berjalan', type: 'subtotal', amount: 48430000, previousAmount: 43900000, colorMode: 'auto' },
    { id: 'saldo-awal', label: 'Saldo Awal Kas Sekolah', type: 'item', level: 0, amount: 24500000, previousAmount: 19600000 },
    { id: 'grand-total', label: 'SALDO AKHIR KAS SEKOLAH', type: 'total', amount: 72930000, previousAmount: 63500000 },
];

const journalAccounts: JournalAccountOption[] = [
    { value: '1-101', code: '1-101', label: 'Kas Tunai Sekolah' },
    { value: '1-102', code: '1-102', label: 'Bank BRI Sekolah' },
    { value: '5-101', code: '5-101', label: 'Beban ATK & Perlengkapan' },
    { value: '5-201', code: '5-201', label: 'Beban Listrik & Internet' },
    { value: '4-102', code: '4-102', label: 'Pendapatan SPP Harian' },
];
const journalLines = ref<JournalEntryLine[]>([
    { id: 'j1', accountId: '5-101', description: 'Pembelian kertas HVS A4 & tinta', debit: 1500000, credit: 0 },
    { id: 'j2', accountId: '5-201', description: 'Tagihan internet sekolah', debit: 1000000, credit: 0 },
    { id: 'j3', accountId: '1-102', description: 'Pembayaran via transfer Bank BRI', debit: 0, credit: 2500000 },
]);
const journalBalanced = ref(true);

const fiscalPeriod = ref<FiscalPeriodValue>({ year: 2026, month: 12 });
const fiscalMode = ref<FiscalPeriodMode>('month');
const fiscalStatus = ref<FiscalPeriodStatus>('open');

const selectedStamp = ref<DocumentStampStatus>('paid');

const filterSearch = ref('');
const filterValues = ref<FilterValues>({ source: ['bos'], type: null });
const filterDefs: FilterDefinition[] = [
    {
        key: 'source',
        label: 'Sumber Dana',
        multiple: true,
        options: [
            { value: 'bos', label: 'BOS' },
            { value: 'spp', label: 'SPP' },
            { value: 'komite', label: 'Komite' },
        ],
    },
    {
        key: 'type',
        label: 'Jenis',
        multiple: false,
        options: [
            { value: 'in', label: 'Kas Masuk' },
            { value: 'out', label: 'Kas Keluar' },
        ],
    },
];
const adminTransactions = [
    { id: 1, date: '2026-12-02', ref: 'BKM-2612-001', description: 'Penerimaan SPP agregat harian', source: 'spp', sourceLabel: 'SPP', type: 'in', account: 'Kas Tunai', amount: 2400000, actor: 'Siti Rahmawati', attachment: 'rekap-spp-0212.pdf', note: 'Setoran harian 48 siswa kelas VII–IX.' },
    { id: 2, date: '2026-12-05', ref: 'BKK-2612-001', description: 'Pembelian kertas HVS & spidol', source: 'bos', sourceLabel: 'BOS', type: 'out', account: 'Kas Tunai', amount: -420000, actor: 'Ahmad Fauzi', attachment: 'nota-atk-0512.jpg', note: 'Diverifikasi dari 2 foto kuitansi OCR.' },
    { id: 3, date: '2026-12-10', ref: 'BKK-2612-003', description: 'Tagihan listrik & internet sekolah', source: 'bos', sourceLabel: 'BOS', type: 'out', account: 'Bank BRI', amount: -1750000, actor: 'Siti Rahmawati', attachment: 'struk-pln-1012.pdf', note: 'Auto-debit rekening operasional BOS.' },
    { id: 4, date: '2026-12-15', ref: 'BKM-2612-003', description: 'Iuran komite kegiatan semester', source: 'komite', sourceLabel: 'Komite', type: 'in', account: 'Bank BRI', amount: 3500000, actor: 'Ahmad Fauzi', attachment: 'bukti-setor-1512.png', note: 'Diterima melalui rekening komite sekolah.' },
];
const filteredAdminTransactions = computed(() => {
    const q = filterSearch.value.trim().toLowerCase();
    const sources = Array.isArray(filterValues.value.source) ? filterValues.value.source : [];
    const typeFilter = filterValues.value.type;
    return adminTransactions.filter((row) => {
        if (q && !row.description.toLowerCase().includes(q) && !row.ref.toLowerCase().includes(q)) return false;
        if (sources.length > 0 && !sources.includes(row.source)) return false;
        if (typeFilter && row.type !== typeFilter) return false;
        return true;
    });
});

const expandableColumns: ExpandableColumn[] = [
    { key: 'date', label: 'Tanggal', width: '115px' },
    { key: 'ref', label: 'No. Bukti', width: '130px' },
    { key: 'description', label: 'Uraian Transaksi', width: '240px' },
    { key: 'account', label: 'Akun', width: '130px' },
    { key: 'sourceLabel', label: 'Sumber', width: '110px' },
    { key: 'amount', label: 'Nominal', align: 'right', width: '150px' },
];

const auditBefore = {
    ref: 'BKK-2612-001',
    amount: 'Rp 400.000',
    description: 'Pembelian kertas HVS',
    category: 'Operasional',
    account: 'Kas Tunai',
    status: 'active',
};
const auditAfter = {
    ref: 'BKK-2612-001',
    amount: 'Rp 420.000',
    description: 'Pembelian kertas HVS & spidol papan tulis',
    category: 'Alat Tulis Kantor',
    account: 'Kas Tunai',
    status: 'active',
};
const auditFieldLabels = {
    ref: 'Nomor Bukti',
    amount: 'Nominal',
    description: 'Uraian',
    category: 'Kategori',
    account: 'Akun Kas',
    status: 'Status',
};

const approvalDemoStatus = ref<ApprovalStatus>('pending');
const approvalMeta = computed(() => {
    if (approvalDemoStatus.value === 'approved') {
        return {
            reviewer: 'Kepala Sekolah',
            reviewedAt: '25 Des 2026, 14:22 WIB',
            note: 'Nominal sesuai kuitansi fisik dan anggaran RKAS triwulan IV.',
        };
    }
    if (approvalDemoStatus.value === 'rejected') {
        return {
            reviewer: 'Kepala Sekolah',
            reviewedAt: '25 Des 2026, 14:25 WIB',
            note: 'Foto nota kedua buram pada bagian tanda tangan toko. Mohon unggah ulang.',
        };
    }
    return {
        reviewer: 'Bendahara Utama',
        reviewedAt: '25 Des 2026, 13:50 WIB',
        note: 'Menunggu pemeriksaan kesesuaian bukti lampiran dan kode akun.',
    };
});

// Fase 7 Demo States: E-Commerce & Point of Sale (Koperasi Sekolah)
function makeMockSvg(bg: string, fg: string, title: string, subtitle: string): string {
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 480">
        <defs>
            <linearGradient id="g" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0%" stop-color="${bg}"/>
                <stop offset="100%" stop-color="${fg}" stop-opacity="0.22"/>
            </linearGradient>
        </defs>
        <rect width="640" height="480" fill="url(#g)"/>
        <circle cx="520" cy="110" r="120" fill="${fg}" fill-opacity="0.14"/>
        <circle cx="120" cy="390" r="95" fill="${fg}" fill-opacity="0.1"/>
        <rect x="190" y="135" width="260" height="190" rx="22" fill="#ffffff" fill-opacity="0.88"/>
        <text x="320" y="222" text-anchor="middle" font-family="Inter,system-ui,sans-serif" font-size="30" font-weight="700" fill="#1b1d21">${title}</text>
        <text x="320" y="264" text-anchor="middle" font-family="Inter,system-ui,sans-serif" font-size="18" font-weight="500" fill="#475467">${subtitle}</text>
    </svg>`;
    return `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}`;
}

const variantAttributes: VariantAttribute[] = [
    {
        key: 'color',
        label: 'Warna Seragam',
        type: 'swatch',
        options: [
            { value: 'navy', label: 'Navy', swatchColor: '#1e3a5f' },
            { value: 'maroon', label: 'Maroon', swatchColor: '#7f1d1d' },
            { value: 'emerald', label: 'Hijau Sekolah', swatchColor: '#065f46' },
            { value: 'cream', label: 'Krem', swatchColor: '#f3e8d2' },
        ],
    },
    {
        key: 'size',
        label: 'Ukuran',
        type: 'pill',
        options: [
            { value: 'S', label: 'S' },
            { value: 'M', label: 'M' },
            { value: 'L', label: 'L' },
            { value: 'XL', label: 'XL' },
        ],
    },
];
const variantCombinations: VariantCombination[] = [
    { sku: 'SRG-NV-S', attributes: { color: 'navy', size: 'S' }, stock: 12, price: 115000 },
    { sku: 'SRG-NV-M', attributes: { color: 'navy', size: 'M' }, stock: 8, price: 115000 },
    { sku: 'SRG-NV-L', attributes: { color: 'navy', size: 'L' }, stock: 0, price: 120000 },
    { sku: 'SRG-NV-XL', attributes: { color: 'navy', size: 'XL' }, stock: 3, price: 125000 },
    { sku: 'SRG-MR-S', attributes: { color: 'maroon', size: 'S' }, stock: 0, price: 115000 },
    { sku: 'SRG-MR-M', attributes: { color: 'maroon', size: 'M' }, stock: 6, price: 115000 },
    { sku: 'SRG-MR-L', attributes: { color: 'maroon', size: 'L' }, stock: 4, price: 120000 },
    { sku: 'SRG-MR-XL', attributes: { color: 'maroon', size: 'XL' }, stock: 0, price: 125000 },
    { sku: 'SRG-EM-S', attributes: { color: 'emerald', size: 'S' }, stock: 5, price: 115000 },
    { sku: 'SRG-EM-M', attributes: { color: 'emerald', size: 'M' }, stock: 0, price: 115000 },
    { sku: 'SRG-EM-L', attributes: { color: 'emerald', size: 'L' }, stock: 9, price: 120000 },
    { sku: 'SRG-EM-XL', attributes: { color: 'emerald', size: 'XL' }, stock: 2, price: 125000 },
    { sku: 'SRG-CR-S', attributes: { color: 'cream', size: 'S' }, stock: 0, price: 115000 },
    { sku: 'SRG-CR-M', attributes: { color: 'cream', size: 'M' }, stock: 0, price: 115000 },
    { sku: 'SRG-CR-L', attributes: { color: 'cream', size: 'L' }, stock: 0, price: 120000 },
    { sku: 'SRG-CR-XL', attributes: { color: 'cream', size: 'XL' }, stock: 0, price: 125000 },
];
const selectedVariantAttrs = ref<Record<string, string>>({ color: 'navy', size: 'M' });
const matchedVariantCombo = ref<VariantCombination | null>(variantCombinations[1]);

const galleryThumbPos = ref<'bottom' | 'left'>('bottom');
const activeGalleryIndex = ref(0);
const galleryImages: GalleryImage[] = [
    { id: 'g1', src: makeMockSvg('#dbeafe', '#266df0', 'Tampak Depan', 'Batik Sekolah Navy'), alt: 'Seragam batik tampak depan', caption: 'Motif resmi sekolah — bahan katun halus menyerap keringat.' },
    { id: 'g2', src: makeMockSvg('#e0e7ff', '#4f46e5', 'Detail Kerah', 'Jahitan Ganda'), alt: 'Detail kerah dan jahitan', caption: 'Kerah berlapis rapi dengan kancing tersembunyi.' },
    { id: 'g3', src: makeMockSvg('#dcfce7', '#059669', 'Tampak Belakang', 'Potongan Nyaman'), alt: 'Tampak belakang seragam', caption: 'Potongan regular fit nyaman untuk aktivitas belajar.' },
    { id: 'g4', src: makeMockSvg('#fef3c7', '#d97706', 'Panduan Ukuran', 'S / M / L / XL'), alt: 'Panduan ukuran seragam', caption: 'Tersedia ukuran lengkap dari S hingga XL.' },
];

const posProducts: PosProduct[] = [
    { id: 'p1', name: 'Buku Tulis 58 Lembar (Pack 10)', category: 'Alat Tulis', price: 38000, stock: 24, shortcut: '1', image: makeMockSvg('#eff6ff', '#266df0', 'Buku Tulis', 'Pack isi 10') },
    { id: 'p2', name: 'Seragam Batik Sekolah (M)', category: 'Seragam', price: 115000, stock: 4, shortcut: '2', image: makeMockSvg('#f0fdf4', '#059669', 'Seragam Batik', 'Ukuran M') },
    { id: 'p3', name: 'Pulpen Gel Hitam 0.5mm', category: 'Alat Tulis', price: 5000, stock: 48, shortcut: '3', image: makeMockSvg('#f8fafc', '#475569', 'Pulpen Gel', 'Hitam 0.5mm') },
    { id: 'p4', name: 'Dasi & Topi Upacara Set', category: 'Atribut', price: 32000, stock: 3, shortcut: '4', image: makeMockSvg('#fffbeb', '#d97706', 'Atribut', 'Dasi & Topi') },
    { id: 'p5', name: 'Kertas HVS A4 80gsm (Rim)', category: 'Kertas', price: 56000, stock: 12, shortcut: '5', image: makeMockSvg('#f5f3ff', '#7c3aed', 'HVS A4', '80gsm 1 Rim') },
    { id: 'p6', name: 'Jaket Almamater Sekolah', category: 'Seragam', price: 165000, stock: 0, shortcut: '6', image: makeMockSvg('#fff1f2', '#e11d48', 'Almamater', 'Stok Habis') },
];

const cartDrawerOpen = ref(false);
const cartItems = ref<CartItem[]>([
    { id: 'p1', name: 'Buku Tulis 58 Lembar (Pack 10)', variant: 'Isi 10', price: 38000, quantity: 2, stock: 24, image: posProducts[0].image },
    { id: 'p2', name: 'Seragam Batik Sekolah (M)', variant: 'Navy / M', price: 115000, quantity: 1, stock: 4, image: posProducts[1].image },
]);
const promoError = ref('');
const appliedPromo = ref<AppliedPromo | null>(null);
const standaloneQty = ref(2);

const cartQuantitiesMap = computed<Record<string | number, number>>(() => {
    const map: Record<string | number, number> = {};
    for (const item of cartItems.value) {
        map[item.id] = item.quantity;
    }
    return map;
});
const cartTotalCount = computed(() => cartItems.value.reduce((sum, item) => sum + item.quantity, 0));

function addPosProduct(product: PosProduct) {
    const existing = cartItems.value.find((i) => i.id === product.id);
    if (existing) {
        if (existing.quantity >= product.stock) {
            toast.warning('Stok maksimum tercapai', `${product.name} hanya tersisa ${product.stock}.`);
            return;
        }
        existing.quantity += 1;
    } else {
        cartItems.value.push({
            id: product.id,
            name: product.name,
            variant: product.category,
            price: product.price,
            quantity: 1,
            stock: product.stock,
            image: product.image,
        });
    }
    toast.success('Masuk keranjang', product.name);
}

function updateCartItemQty(payload: { id: string | number; quantity: number }) {
    cartItems.value = cartItems.value.map((item) =>
        item.id === payload.id ? { ...item, quantity: payload.quantity } : item,
    );
}

function removeCartItem(id: string | number) {
    cartItems.value = cartItems.value.filter((item) => item.id !== id);
}

function applyPromoCode(code: string) {
    const subtotal = cartItems.value.reduce((s, i) => s + i.price * i.quantity, 0);
    if (code === 'KOPERASI10') {
        promoError.value = '';
        appliedPromo.value = { code, label: 'Diskon 10%', discountAmount: Math.round(subtotal * 0.1) };
        toast.success('Promo diterapkan', 'Potongan 10% aktif.');
    } else if (code === 'GRATIS5K') {
        promoError.value = '';
        appliedPromo.value = { code, label: 'Potongan Rp 5.000', discountAmount: 5000 };
        toast.success('Promo diterapkan', 'Potongan Rp 5.000 aktif.');
    } else {
        promoError.value = 'Kode tidak dikenali. Coba KOPERASI10 atau GRATIS5K.';
    }
}

const trackingStage = ref(2);
const trackingOrientation = ref<'horizontal' | 'vertical'>('horizontal');
const trackingStages: OrderTrackingStage[] = [
    { key: 'created', label: 'Pesanan Dibuat', timestamp: '23 Des, 08:15', description: 'Pesanan diverifikasi koperasi.' },
    { key: 'packed', label: 'Dikemas', timestamp: '23 Des, 14:30', description: 'Paket selesai dikemas rapi.' },
    { key: 'shipped', label: 'Dikirim', timestamp: '24 Des, 09:05', description: 'Dalam perjalanan ke alamat tujuan.' },
    { key: 'delivered', label: 'Tiba', description: 'Menunggu penerimaan.' },
];
const trackingLogs: TrackingLogEntry[] = [
    { id: 'l1', timestamp: '25 Des 2026, 07:40', location: 'Gudang Sortir Surabaya', description: 'Paket sedang dibawa kurir menuju alamat penerima.', isLatest: true },
    { id: 'l2', timestamp: '24 Des 2026, 19:22', location: 'Hub Jakarta Timur', description: 'Paket tiba di fasilitas transit utama.' },
    { id: 'l3', timestamp: '24 Des 2026, 09:05', location: 'Drop Point Koperasi', description: 'Paket diserahkan ke kurir JNE Reguler.' },
];

const ratingDistribution: RatingDistributionItem[] = [
    { stars: 5, count: 84 },
    { stars: 4, count: 28 },
    { stars: 3, count: 9 },
    { stars: 2, count: 3 },
    { stars: 1, count: 1 },
];
const selectedRatingFilter = ref<number | null>(null);
const userReviewRating = ref(4.5);

// Fase 8 Demo States: Manajemen Proyek & Kolaborasi
const pmMembers: TeamMember[] = [
    { id: 'u1', name: 'Siti Rahmawati', role: 'Bendahara Utama', status: 'online' },
    { id: 'u2', name: 'Ahmad Fauzi', role: 'Bendahara Cadangan', status: 'away' },
    { id: 'u3', name: 'Hendra Wijaya', role: 'Kepala Sekolah', status: 'online' },
    { id: 'u4', name: 'Rina Marlina', role: 'Tata Usaha', status: 'busy' },
    { id: 'u5', name: 'Budi Santoso', role: 'Pengawas Yayasan', status: 'offline' },
];

const standalonePriority = ref<TaskPriority>('high');
const standaloneStatus = ref('in_progress');
const standaloneAssignees = ref<Array<string | number>>(['u1', 'u2']);

const kanbanColumns = ref<KanbanColumn[]>([
    {
        id: 'backlog',
        title: 'Backlog',
        tone: 'neutral',
        cards: [
            { id: 'k1', title: 'Arsipkan kwitansi semester ganjil', priority: 'low', tags: ['Arsip'], assignees: ['u4'], dueDate: '31 Des' },
            { id: 'k2', title: 'Rencana anggaran RKAS 2027', priority: 'medium', tags: ['Perencanaan'], assignees: ['u3'], dueDate: '05 Jan' },
        ],
    },
    {
        id: 'todo',
        title: 'To Do',
        tone: 'info',
        cards: [
            { id: 'k3', title: 'Rekonsiliasi rekening bank BOS', description: 'Cocokkan mutasi koran bulan Desember dengan Buku Kas.', priority: 'urgent', tags: ['Audit'], assignees: ['u1', 'u2'], checklistDone: 1, checklistTotal: 4, dueDate: '27 Des' },
        ],
    },
    {
        id: 'in_progress',
        title: 'In Progress',
        tone: 'brand',
        cards: [
            { id: 'k4', title: 'Verifikasi nota ATK hasil OCR', priority: 'high', tags: ['OCR'], assignees: ['u2'], checklistDone: 3, checklistTotal: 5, dueDate: '26 Des' },
            { id: 'k5', title: 'Siapkan lampiran tanda tangan PDF', priority: 'medium', tags: ['Laporan'], assignees: ['u1'], dueDate: '28 Des' },
        ],
    },
    {
        id: 'done',
        title: 'Done',
        tone: 'success',
        cards: [
            { id: 'k6', title: 'Input agregat SPP minggu ke-4', priority: 'low', tags: ['SPP'], assignees: ['u1'], checklistDone: 2, checklistTotal: 2, dueDate: '24 Des' },
        ],
    },
]);

const ganttTasks: GanttTask[] = [
    { id: 't1', title: 'Kumpulkan nota & struk', group: 'Persiapan', startDate: '2026-12-18', endDate: '2026-12-22', progress: 100, tone: 'success', assignee: 'Tata Usaha' },
    { id: 't2', title: 'Pindai & verifikasi OCR', group: 'Input', startDate: '2026-12-21', endDate: '2026-12-26', progress: 75, tone: 'brand', assignee: 'Ahmad F.', dependsOn: ['t1'] },
    { id: 't3', title: 'Rekonsiliasi Kas & Bank', group: 'Audit', startDate: '2026-12-24', endDate: '2026-12-28', progress: 40, tone: 'warning', assignee: 'Siti R.', dependsOn: ['t2'] },
    { id: 't4', title: 'Cetak Laporan & Tanda Tangan', group: 'Penutupan', startDate: '2026-12-28', endDate: '2026-12-30', progress: 0, tone: 'info', assignee: 'Kepsek', dependsOn: ['t3'] },
    { id: 't5', title: 'Tutup Periode Desember', group: 'Penutupan', startDate: '2026-12-31', endDate: '2026-12-31', progress: 0, tone: 'danger', assignee: 'Siti R.', dependsOn: ['t4'] },
];

const checklistItems = ref<ChecklistItem[]>([
    { id: 'c1', title: 'Cocokkan saldo awal Desember', completed: true, assignee: 'Siti R.' },
    { id: 'c2', title: 'Periksa bukti pengeluaran >= Rp 100.000', completed: true, assignee: 'Ahmad F.' },
    { id: 'c3', title: 'Unggah ulang foto nota listrik yang buram', completed: true, assignee: 'Rina M.' },
    { id: 'c4', title: 'Rekonsiliasi rekening bank BRI', completed: false, assignee: 'Siti R.' },
    { id: 'c5', title: 'Minta persetujuan Kepala Sekolah', completed: false, assignee: 'Hendra W.' },
]);

const commentThreads = ref<CommentItem[]>([
    {
        id: 'cm1',
        author: { name: 'Siti Rahmawati', role: 'Bendahara Utama' },
        content: 'Seluruh transaksi BOS minggu ini sudah masuk. Tinggal menunggu verifikasi nota listrik dan internet.',
        createdAt: new Date(Date.now() - 2 * 3600 * 1000).toISOString(),
        edited: true,
        reactions: [
            { key: 'like', count: 3, reacted: true },
            { key: 'done', count: 1, reacted: false },
        ],
        replies: [
            {
                id: 'cm1-r1',
                author: { name: 'Ahmad Fauzi', role: 'Bendahara Cadangan' },
                content: 'Sudah saya cek foto struk PLN-nya, nominal Rp 1.750.000 cocok dengan mutasi bank.',
                createdAt: new Date(Date.now() - 45 * 60 * 1000).toISOString(),
                reactions: [{ key: 'heart', count: 2, reacted: false }],
            },
            {
                id: 'cm1-r2',
                author: { name: 'Hendra Wijaya', role: 'Kepala Sekolah' },
                content: 'Bagus, silakan lanjut ke proses tutup periode akhir bulan.',
                createdAt: new Date(Date.now() - 12 * 60 * 1000).toISOString(),
                reactions: [{ key: 'fire', count: 1, reacted: false }],
            },
        ],
    },
]);

let pmCommentSeq = 100;
function appendCommentRecursive(list: CommentItem[], parentId: string | number, newItem: CommentItem): CommentItem[] {
    return list.map((item) => {
        if (item.id === parentId) {
            return { ...item, replies: [...(item.replies ?? []), newItem] };
        }
        if (item.replies?.length) {
            return { ...item, replies: appendCommentRecursive(item.replies, parentId, newItem) };
        }
        return item;
    });
}
function handleAddComment(payload: { content: string; parentId: string | number | null }) {
    pmCommentSeq += 1;
    const item: CommentItem = {
        id: `cm-${pmCommentSeq}`,
        author: { name: 'Siti Rahmawati', role: 'Bendahara Utama' },
        content: payload.content,
        createdAt: new Date().toISOString(),
        reactions: [],
        replies: [],
    };
    commentThreads.value = payload.parentId === null
        ? [...commentThreads.value, item]
        : appendCommentRecursive(commentThreads.value, payload.parentId, item);
}
function toggleReactionRecursive(list: CommentItem[], commentId: string | number, key: string): CommentItem[] {
    return list.map((item) => {
        if (item.id === commentId) {
            const existing = item.reactions ?? [];
            const found = existing.find((r) => r.key === key);
            const nextReactions = found
                ? existing
                      .map((r) =>
                          r.key === key
                              ? { ...r, reacted: !r.reacted, count: r.reacted ? Math.max(0, r.count - 1) : r.count + 1 }
                              : r,
                      )
                      .filter((r) => r.count > 0)
                : [...existing, { key, count: 1, reacted: true }];
            return { ...item, reactions: nextReactions };
        }
        if (item.replies?.length) {
            return { ...item, replies: toggleReactionRecursive(item.replies, commentId, key) };
        }
        return item;
    });
}
function editCommentRecursive(list: CommentItem[], commentId: string | number, content: string): CommentItem[] {
    return list.map((item) => {
        if (item.id === commentId) {
            return { ...item, content, edited: true };
        }
        if (item.replies?.length) {
            return { ...item, replies: editCommentRecursive(item.replies, commentId, content) };
        }
        return item;
    });
}

// Fase 9 Demo States: Booking, Kalender & Reservasi (Aula & Ruang Rapat Sekolah)
const bookingDate = ref<string | null>('2026-12-26');
const availabilityData: DayAvailability[] = [
    { date: '2026-12-21', availableSlots: 0, totalSlots: 8, level: 'full' },
    { date: '2026-12-22', availableSlots: 2, totalSlots: 8, level: 'limited' },
    { date: '2026-12-23', availableSlots: 6, totalSlots: 8, level: 'high' },
    { date: '2026-12-24', availableSlots: 1, totalSlots: 8, level: 'limited' },
    { date: '2026-12-25', availableSlots: 0, totalSlots: 8, level: 'full' },
    { date: '2026-12-26', availableSlots: 5, totalSlots: 8, level: 'high' },
    { date: '2026-12-27', availableSlots: 3, totalSlots: 8, level: 'limited' },
    { date: '2026-12-28', availableSlots: 7, totalSlots: 8, level: 'high' },
    { date: '2026-12-29', availableSlots: 2, totalSlots: 8, level: 'limited' },
    { date: '2026-12-30', availableSlots: 6, totalSlots: 8, level: 'high' },
    { date: '2026-12-31', availableSlots: 0, totalSlots: 8, level: 'full' },
];

const selectedSlot = ref<string | string[] | null>('s-10');
const timeSlots: TimeSlotItem[] = [
    { id: 's-08', time: '08:00', endTime: '09:00', status: 'past' },
    { id: 's-09', time: '09:00', endTime: '10:00', status: 'full' },
    { id: 's-10', time: '10:00', endTime: '11:00', status: 'available', remaining: 3 },
    { id: 's-11', time: '11:00', endTime: '12:00', status: 'available', remaining: 2 },
    { id: 's-13', time: '13:00', endTime: '14:00', status: 'available', remaining: 4 },
    { id: 's-14', time: '14:00', endTime: '15:00', status: 'full' },
    { id: 's-15', time: '15:00', endTime: '16:00', status: 'available', remaining: 2 },
    { id: 's-16', time: '16:00', endTime: '17:00', status: 'available', remaining: 5 },
];

const guestCategories: GuestCategory[] = [
    { key: 'adult', label: 'Guru / Dewasa', description: 'Usia 18+ tahun', min: 1, max: 6 },
    { key: 'student', label: 'Siswa / Anak', description: 'Pendamping kegiatan', min: 0, max: 6 },
    { key: 'infant', label: 'Tamu Khusus', description: 'Tidak dihitung kapasitas kursi', min: 0, max: 2, countsTowardCapacity: false },
    { key: 'room', label: 'Ruangan', description: 'Unit ruang rapat/aula', min: 1, max: 3, countsTowardCapacity: false },
];
const guestCounts = ref<Record<string, number>>({ adult: 2, student: 1, infant: 0, room: 1 });

const weeklyEvents: ScheduleEvent[] = [
    { id: 'ev1', title: 'Rapat Koordinasi BOS', dayIndex: 0, startHour: 8.5, endHour: 10.5, tone: 'brand', location: 'Ruang Rapat Utama', organizer: 'Siti Rahmawati', status: 'Terkonfirmasi', description: 'Evaluasi serapan anggaran triwulan IV.' },
    { id: 'ev2', title: 'Verifikasi OCR Kuitansi', dayIndex: 1, startHour: 13, endHour: 15, tone: 'info', location: 'Ruang Tata Usaha', organizer: 'Ahmad Fauzi', status: 'Dijadwalkan' },
    { id: 'ev3', title: 'Audit Internal Yayasan', dayIndex: 2, startHour: 9, endHour: 12, tone: 'warning', location: 'Aula Lantai 2', organizer: 'Budi Santoso', status: 'Menunggu' },
    { id: 'ev4', title: 'Penandatanganan LPJ', dayIndex: 3, startHour: 10, endHour: 11.5, tone: 'success', location: 'Ruang Kepala Sekolah', organizer: 'Hendra Wijaya', status: 'Selesai' },
    { id: 'ev5', title: 'Sosialisasi Komite', dayIndex: 4, startHour: 14, endHour: 16.5, tone: 'danger', location: 'Aula Utama', organizer: 'Rina Marlina', status: 'Prioritas' },
    { id: 'ev6', title: 'Maintenance Jaringan', dayIndex: 5, startHour: 9, endHour: 11, tone: 'neutral', location: 'Lab Komputer', organizer: 'Tim IT', status: 'Internal' },
];

// Fase 10 Demo States: CMS, Media & SaaS Settings
const mediaModalOpen = ref(false);
const mediaMultiMode = ref(true);
const mediaSelection = ref<Array<string | number> | string | number | null>(['m1']);
const mediaConfirmedNames = ref<string[]>(['logo-sekolah.svg']);
const sampleMediaAssets: MediaAsset[] = [
    { id: 'm1', name: 'logo-sekolah.svg', type: 'image', url: 'https://kas-sekolah.test/media/logo-sekolah.svg', thumbnailUrl: makeMockSvg('#eff6ff', '#266df0', 'Logo Sekolah', 'Vector SVG'), sizeBytes: 24500, dimensions: '512 × 512', uploadedAt: '20 Des 2026', uploadedBy: 'Siti Rahmawati' },
    { id: 'm2', name: 'banner-laporan-2026.png', type: 'image', url: 'https://kas-sekolah.test/media/banner-laporan-2026.png', thumbnailUrl: makeMockSvg('#dcfce7', '#059669', 'Banner 2026', 'Header Laporan'), sizeBytes: 348000, dimensions: '1280 × 720', uploadedAt: '22 Des 2026', uploadedBy: 'Ahmad Fauzi' },
    { id: 'm3', name: 'panduan-bendahara-v3.pdf', type: 'document', url: 'https://kas-sekolah.test/media/panduan-bendahara-v3.pdf', sizeBytes: 1245000, uploadedAt: '24 Des 2026', uploadedBy: 'Hendra Wijaya' },
    { id: 'm4', name: 'sk-komite-2026.pdf', type: 'document', url: 'https://kas-sekolah.test/media/sk-komite-2026.pdf', sizeBytes: 428000, uploadedAt: '18 Des 2026', uploadedBy: 'Rina Marlina' },
    { id: 'm5', name: 'tutorial-scan-ocr.mp4', type: 'video', url: 'https://kas-sekolah.test/media/tutorial-scan-ocr.mp4', sizeBytes: 8420000, dimensions: '1920 × 1080', uploadedAt: '25 Des 2026', uploadedBy: 'Tim IT' },
    { id: 'm6', name: 'foto-kuitansi-atk.jpg', type: 'image', url: 'https://kas-sekolah.test/media/foto-kuitansi-atk.jpg', thumbnailUrl: makeMockSvg('#fef3c7', '#d97706', 'Kuitansi ATK', 'Scan 300 DPI'), sizeBytes: 512000, dimensions: '1600 × 1200', uploadedAt: '25 Des 2026', uploadedBy: 'Ahmad Fauzi' },
];

const permissionModules: PermissionModule[] = [
    { key: 'ledger', label: 'Buku Kas', description: 'Melihat & mengekspor mutasi kas' },
    { key: 'transactions', label: 'Transaksi', description: 'Mencatat kas masuk/keluar' },
    { key: 'ocr', label: 'Scan Kuitansi OCR', description: 'Unggah & verifikasi foto nota' },
    { key: 'reports', label: 'Laporan Bulanan', description: 'Cetak PDF & ekspor Excel' },
    { key: 'settings', label: 'Pengaturan Sistem', description: 'Kelola akun & preferensi' },
];
const permissionState = ref<PermissionState>({
    ledger: ['view'],
    transactions: ['view', 'create', 'edit'],
    ocr: ['view', 'create', 'edit', 'delete'],
    reports: ['view'],
    settings: [],
});

const envPairs = ref<KeyValuePair[]>([
    { id: 'kv1', key: 'OCR_PROVIDER', value: 'gemini', secret: false },
    { id: 'kv2', key: 'GEMINI_API_KEY', value: 'AIzaSyDemoSecretKey9876', secret: true },
    { id: 'kv3', key: 'WEBHOOK_URL', value: 'https://sekolah.sch.id/hooks/kas', secret: false },
]);

const demoApiKey = ref<ApiKeyInfo>({
    id: 'key-1',
    name: 'Integrasi Rekap Yayasan (Production)',
    token: 'sk_live_98a7c1f2e4b04x9a',
    prefix: 'sk_live_',
    expiresAt: '30 Jun 2027',
    expired: false,
    lastUsedAt: '25 Des 2026, 14:10 WIB',
    scopes: ['ledger:read', 'reports:export'],
});
function handleRegenerateKey() {
    const suffix = Math.random().toString(36).slice(2, 6);
    demoApiKey.value = {
        ...demoApiKey.value,
        token: `sk_live_${Math.random().toString(36).slice(2, 12)}${suffix}`,
        lastUsedAt: 'Baru saja dibuat ulang',
    };
    toast.success('Token baru dibuat', 'Salin token terbaru dan perbarui integrasi.');
}

function scrollToSection(key: string) {
    activeSection.value = key;
    document.getElementById(`section-${key}`)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function triggerToast(variant: 'info' | 'success' | 'warning' | 'error') {
    const titles: Record<typeof variant, string> = {
        success: 'Berhasil Disimpan',
        error: 'Terjadi Kesalahan',
        warning: 'Perlu Diperiksa',
        info: 'Informasi Sistem',
    };
    const messages: Record<typeof variant, string> = {
        success: 'Transaksi berhasil ditambahkan ke Buku Kas.',
        error: 'Saldo Kas Tunai tidak mencukupi (kebijakan blokir).',
        warning: 'Keyakinan OCR berada di bawah ambang 0,75.',
        info: 'Penerimaan SPP dicatat agregat per hari (BR-14).',
    };
    toast.add({ variant, title: titles[variant], message: messages[variant] });
}

function triggerToastQueue() {
    toast.info('Mengunggah 3 foto...', 'Foto sedang dikompresi sebelum diproses.');
    setTimeout(() => toast.warning('Kualitas foto ke-2 rendah', 'Pastikan angka total tetap terbaca.'), 250);
    setTimeout(() => toast.success('Draf scan siap diperiksa', 'Silakan verifikasi sebelum menyimpan.'), 500);
}

function triggerUndoToast() {
    toast.warning('Transaksi ditandai batal (void)', 'Kamu bisa mengurungkan tindakan ini selama 6 detik.', {
        duration: 6000,
        action: {
            label: 'Urungkan',
            onClick: () => toast.success('Pembatalan diurungkan', 'Transaksi kembali berstatus aktif.'),
        },
    });
}

function openModalWithSize(size: 'sm' | 'md' | 'lg' | 'xl' | '2xl' | 'full') {
    modalSize.value = size;
    modalOpen.value = true;
}

function openDrawerWithSide(side: 'right' | 'left' | 'top' | 'bottom') {
    drawerSide.value = side;
    drawerOpen.value = true;
}

function confirmDangerAction() {
    alertDialogLoading.value = true;
    setTimeout(() => {
        alertDialogLoading.value = false;
        alertDialogOpen.value = false;
        triggerUndoToast();
    }, 600);
}

function handleMenuSelect(item: MenuItem) {
    lastMenuAction.value = `${item.label} (${item.key})`;
    toast.info('Aksi menu dipilih', lastMenuAction.value);
}

function handleIconPackChange(value: string) {
    setIconPack(value as IconPack);
}

function simulateOtpPaste() {
    pinOtp.value = '482910';
    pinCompletedMsg.value = 'Kode OTP lengkap: 482910';
}
</script>

<template>
    <Head title="UI-Kit Sandbox — Buku Kas Sekolah" />

    <div class="min-h-screen bg-[var(--bg-canvas)] text-[var(--text-primary)]">
        <!-- Sticky Topbar Kitchen Sink -->
        <header class="sticky top-0 z-30 border-b border-[var(--border-default)] bg-[var(--bg-canvas)]/95 backdrop-blur">
            <div class="max-w-6xl mx-auto px-4 md:px-6 h-14 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <AppIcon name="settings" :size="20" />
                    <div class="min-w-0">
                        <h1 class="text-[14.5px] font-semibold truncate">UI-Kit Sandbox &amp; Design System</h1>
                        <p class="text-[11px] text-[var(--text-muted)] truncate">Khusus environment local · Murni Vue 3 + Tailwind CSS</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <div class="w-[155px]">
                        <UiSelect
                            :model-value="iconPack"
                            :options="iconPackOptions.map((opt) => ({ value: opt.value, label: opt.label }))"
                            size="sm"
                            aria-label="Pilih paket ikon"
                            @update:model-value="handleIconPackChange"
                        />
                    </div>

                    <Button
                        size="sm"
                        variant="secondary"
                        :aria-label="density === 'compact' ? 'Ubah ke nyaman' : 'Ubah ke padat'"
                        @click="setDensity(density === 'compact' ? 'comfortable' : 'compact')"
                    >
                        <template #icon-left>
                            <SlidersHorizontal class="w-3.5 h-3.5" aria-hidden="true" />
                        </template>
                        {{ density === 'compact' ? 'Padat' : 'Nyaman' }}
                    </Button>

                    <Button size="sm" variant="secondary" aria-label="Ganti tema terang atau gelap" @click="toggleTheme">
                        <template #icon-left>
                            <Sun v-if="theme === 'dark'" class="w-3.5 h-3.5" aria-hidden="true" />
                            <Moon v-else class="w-3.5 h-3.5" aria-hidden="true" />
                        </template>
                        {{ theme === 'dark' ? 'Terang' : 'Gelap' }}
                    </Button>
                </div>
            </div>

            <div class="max-w-6xl mx-auto px-4 md:px-6">
                <Tabs :model-value="activeSection" :items="sectionTabs" @update:model-value="scrollToSection" />
            </div>
        </header>

        <main class="max-w-6xl mx-auto px-4 md:px-6 py-8 space-y-10">
            <!-- Bagian 0: Token & Aturan Desain -->
            <section id="section-tokens" class="space-y-4 scroll-mt-28">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight">0. Token Desain &amp; Aturan v2.2</h2>
                    <p class="text-[13px] text-[var(--text-secondary)]">
                        Hasil standarisasi token dari CSS variables, Tailwind config, dan aturan ikonografi + tipografi.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <UiAlert variant="info" title="Aturan Ikon: Tanpa ASCII / Emoji">
                        Gunakan <strong>&lt;AppIcon&gt;</strong> (@icons-d2/vue) untuk fitur/navigasi/KPI/empty state, dan <strong>lucide-vue-next</strong> untuk ikon kontrol mikro.
                    </UiAlert>
                    <UiAlert variant="warning" title="Aturan Tipografi: Batasi font-mono">
                        Gunakan <strong>Inter + tabular-nums</strong> untuk nominal, tanggal, counter, OTP, dan nomor bukti. <code>font-mono</code> hanya untuk blok kode dan <code>&lt;UiKbd&gt;</code>.
                    </UiAlert>
                </div>

                <Card>
                    <template #header>
                        <h3 class="text-[13.5px] font-semibold">Palet Warna Semantik</h3>
                    </template>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div v-for="swatch in colorSwatches" :key="swatch.token" class="space-y-1.5">
                            <div class="h-12 rounded-[var(--radius-sm)]" :class="swatch.cls" />
                            <div class="text-[12px] font-semibold">{{ swatch.name }}</div>
                            <div class="text-[11px] text-[var(--text-muted)] tabular-nums">
                                {{ theme === 'dark' ? swatch.dark : swatch.light }}
                            </div>
                        </div>
                    </div>
                </Card>
            </section>

            <Separator />

            <!-- Bagian 1: A. Primitives & Layout -->
            <section id="section-iconography" class="space-y-4 scroll-mt-28">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight">Iconography: Dual-Icon System</h2>
                    <p class="text-[13px] text-[var(--text-secondary)]">
                        <code>&lt;UiIcon&gt;</code> untuk kontrol UI (monokrom, mengikuti <code>currentColor</code>) dan
                        <code>&lt;StickerIcon&gt;</code> untuk ilustrasi (full-color, drop shadow). Jangan dicampur.
                    </p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <Card>
                        <template #header><h3 class="text-[13.5px] font-semibold">UiIcon — Fungsional (currentColor)</h3></template>
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-end gap-5">
                                <div v-for="s in uiIconSizes" :key="s" class="flex flex-col items-center gap-1 text-[var(--text-secondary)]">
                                    <UiIcon name="search" :size="s" />
                                    <span class="text-[11px] tabular-nums">{{ s }}</span>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <Button variant="primary" size="sm">
                                    <template #icon-left><UiIcon name="plus" size="sm" /></template>
                                    Default
                                </Button>
                                <Button variant="outline" size="sm" disabled>
                                    <template #icon-left><UiIcon name="upload" size="sm" /></template>
                                    Disabled
                                </Button>
                                <Button variant="danger" size="sm">
                                    <template #icon-left><UiIcon name="trash" size="sm" /></template>
                                    Hapus
                                </Button>
                                <span class="inline-flex items-center gap-1.5 text-[12.5px] text-[var(--danger-fg)]">
                                    <UiIcon name="alert" size="xs" /> Error ikut warna teks
                                </span>
                            </div>

                            <div class="grid grid-cols-6 sm:grid-cols-9 gap-2 text-[var(--text-secondary)]">
                                <div v-for="n in uiIconNames" :key="n" :title="n" class="h-9 rounded-[var(--radius-sm)] border border-[var(--border-default)] grid place-items-center hover:text-[var(--brand-accent)] transition">
                                    <UiIcon :name="n" size="md" />
                                </div>
                            </div>
                        </div>
                    </Card>

                    <Card>
                        <template #header><h3 class="text-[13.5px] font-semibold">StickerIcon — Ilustrasi (full-color)</h3></template>
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-end gap-5">
                                <div v-for="s in stickerIconSizes" :key="s" class="flex flex-col items-center gap-1">
                                    <StickerIcon name="wallet" :size="s" interactive />
                                    <span class="text-[11px] tabular-nums text-[var(--text-secondary)]">{{ s }}</span>
                                </div>
                            </div>
                            <div class="grid grid-cols-4 sm:grid-cols-6 gap-3">
                                <div v-for="n in stickerIconNames" :key="n" :title="n" class="grid place-items-center">
                                    <StickerIcon :name="n" size="md" interactive />
                                </div>
                            </div>
                            <UiAlert variant="warning" title="Dilarang">
                                Jangan pasang <code>&lt;StickerIcon&gt;</code> di tombol kecil, input form, baris tabel, atau menu navigasi padat.
                            </UiAlert>
                        </div>
                    </Card>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <Card>
                        <UiEmptyState title="Belum ada kuitansi" description="EmptyState memakai prop sticker." sticker="scan" />
                    </Card>
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-3">
                            <StatCard title="Kas Masuk" value="Rp 18.450.000" :trend="12.4" tone="success" sticker="cash-in" />
                            <StatCard title="Kas Keluar" value="Rp 6.280.000" :trend="4.8" invert-trend tone="danger" sticker="cash-out" />
                        </div>
                        <FileUploader :model-value="[]" sticker="report" label="FileUploader dengan sticker" />
                        <ApprovalBanner status="pending" sticker="audit" reviewer="Bendahara Utama" note="ApprovalBanner dengan ikon stiker." />
                    </div>
                </div>
            </section>

            <Separator />

            <section id="section-primitives" class="space-y-4 scroll-mt-28">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight">1. Primitives &amp; Layout</h2>
                    <p class="text-[13px] text-[var(--text-secondary)]"><code>Button</code>, <code>Card</code>, <code>Separator</code>, <code>Accordion</code>, dan <code>UiKbd</code>.</p>
                </div>

                <Card>
                    <template #header><h3 class="text-[13.5px] font-semibold">Button — 5 Varian, 5 Ukuran, &amp; State</h3></template>
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <Button variant="primary">
                                <template #icon-left><Plus class="w-3.5 h-3.5" aria-hidden="true" /></template>
                                Primary
                            </Button>
                            <Button variant="secondary">Secondary</Button>
                            <Button variant="outline">
                                Outline
                                <template #icon-right><Download class="w-3.5 h-3.5" aria-hidden="true" /></template>
                            </Button>
                            <Button variant="ghost">Ghost</Button>
                            <Button variant="danger">Danger</Button>
                            <Button variant="primary" loading>Loading</Button>
                            <Button variant="secondary" disabled>Disabled</Button>
                            <Button variant="primary" class="ring-focus">Focus</Button>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <Button size="xs" variant="secondary">XS (24px)</Button>
                            <Button size="sm" variant="secondary">SM (28px)</Button>
                            <Button size="md" variant="secondary">MD (36px)</Button>
                            <Button size="lg" variant="secondary">LG (44px)</Button>
                            <Button size="icon" variant="outline" aria-label="Cari">
                                <Search class="w-4 h-4" aria-hidden="true" />
                            </Button>
                        </div>
                    </div>
                </Card>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <Card variant="bordered">
                        <template #header><h3 class="text-[13px] font-semibold">Card — Bordered</h3></template>
                        <template #body>
                            <p class="text-[12.5px] text-[var(--text-secondary)]">Garis hairline 1px tenang tanpa bayangan, ideal untuk panel utama.</p>
                        </template>
                        <template #footer><span class="text-[11.5px] text-[var(--text-muted)]">Footer slot</span></template>
                    </Card>

                    <Card variant="elevated">
                        <template #header><h3 class="text-[13px] font-semibold">Card — Elevated</h3></template>
                        <template #body>
                            <p class="text-[12.5px] text-[var(--text-secondary)]">Dengan bayangan halus untuk elemen yang menonjol di atas kanvas.</p>
                        </template>
                        <template #footer><span class="text-[11.5px] text-[var(--text-muted)]">shadow-attio-popover</span></template>
                    </Card>

                    <Card variant="interactive">
                        <template #header><h3 class="text-[13px] font-semibold">Card — Interactive</h3></template>
                        <template #body>
                            <p class="text-[12.5px] text-[var(--text-secondary)]">Arahkan kursor untuk melihat state hover dan pergeseran elevasi.</p>
                        </template>
                        <template #footer><span class="text-[11.5px] text-[var(--link-fg)] font-medium">Klik untuk aksi</span></template>
                    </Card>
                </div>

                <Card>
                    <template #header><h3 class="text-[13.5px] font-semibold">Separator &amp; UiKbd</h3></template>
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center gap-2 text-[12.5px]">
                            <span>Pintasan:</span>
                            <UiKbd>G</UiKbd>
                            <span class="text-[var(--text-muted)]">lalu</span>
                            <UiKbd>B</UiKbd>
                            <Separator orientation="vertical" />
                            <span>Dashed vertikal:</span>
                            <Separator orientation="vertical" dashed />
                            <span>Tooltip:</span>
                            <span class="inline-flex items-center gap-1 rounded-[var(--radius-sm)] bg-[var(--tooltip-bg)] px-2 py-1">
                                <UiKbd variant="tooltip">Ctrl</UiKbd>
                                <UiKbd variant="tooltip">K</UiKbd>
                            </span>
                        </div>
                        <Separator label="atau lanjutkan manual" />
                        <Separator dashed />
                    </div>
                </Card>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-2">
                        <div class="text-[12.5px] font-semibold text-[var(--text-secondary)]">Accordion — Single Open</div>
                        <Accordion v-model="accordionSingle" :items="accordionItems" />
                    </div>
                    <div class="space-y-2">
                        <div class="text-[12.5px] font-semibold text-[var(--text-secondary)]">Accordion — Multiple Open</div>
                        <Accordion v-model="accordionMultiple" :items="accordionMultiItems" multiple />
                    </div>
                </div>

                <!-- Fase 5: CopyButton & ResizableSplitPane -->
                <div class="grid grid-cols-1 gap-4">
                    <Card>
                        <template #header><h3 class="text-[13.5px] font-semibold">CopyButton (Clipboard + Tooltip "Tersalin!" 2 Detik)</h3></template>
                        <div class="flex flex-wrap items-center gap-3">
                            <div class="inline-flex items-center gap-2 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-subtle)] pl-3 pr-1.5 py-1">
                                <span class="text-[12.5px] font-medium text-[var(--text-primary)] font-sans tabular-nums">BKK-2612-001</span>
                                <CopyButton
                                    text="BKK-2612-001"
                                    size="xs"
                                    variant="ghost"
                                    tooltip="Salin nomor bukti"
                                    @copied="(val) => toast.success('Nomor bukti disalin', val)"
                                />
                            </div>
                            <CopyButton
                                text="Rp 1.500.000 — Pembelian Kertas HVS A4"
                                label="Salin Ringkasan"
                                variant="outline"
                                size="sm"
                                @copied="() => toast.info('Ringkasan disalin ke clipboard')"
                            />
                            <CopyButton
                                text="disabled"
                                label="Nonaktif"
                                variant="secondary"
                                size="sm"
                                disabled
                            />
                        </div>
                    </Card>

                    <Card>
                        <template #header>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-[13.5px] font-semibold">ResizableSplitPane (Geser Mouse / Touch / Panah Keyboard)</h3>
                                <span class="text-[12px] text-[var(--text-muted)] font-sans tabular-nums">
                                    Rasio: {{ splitRatio }}% / {{ (100 - splitRatio).toFixed(1) }}%
                                </span>
                            </div>
                        </template>
                        <div class="h-52">
                            <ResizableSplitPane v-model="splitRatio" :min-first="25" :max-first="75">
                                <template #first>
                                    <div class="h-full p-4 bg-[var(--bg-sidebar)] space-y-2">
                                        <div class="text-[12.5px] font-semibold text-[var(--text-primary)]">Panel Kiri — Pratinjau Kuitansi</div>
                                        <p class="text-[12px] text-[var(--text-secondary)]">
                                            Geser pembatas di tengah untuk mengatur ruang foto kuitansi. Klik ganda pembatas untuk kembali ke 50%.
                                        </p>
                                        <Badge variant="brand" dot>Lebar: {{ splitRatio }}%</Badge>
                                    </div>
                                </template>
                                <template #second>
                                    <div class="h-full p-4 bg-[var(--bg-surface)] space-y-2">
                                        <div class="text-[12.5px] font-semibold text-[var(--text-primary)]">Panel Kanan — Form Verifikasi OCR</div>
                                        <p class="text-[12px] text-[var(--text-secondary)]">
                                            Mendukung navigasi keyboard (fokus pada divider lalu tekan ArrowLeft / ArrowRight atau Shift+Panah).
                                        </p>
                                        <Badge variant="success" dot>Lebar: {{ (100 - splitRatio).toFixed(1) }}%</Badge>
                                    </div>
                                </template>
                            </ResizableSplitPane>
                        </div>
                    </Card>
                </div>
            </section>

            <Separator />

            <!-- Bagian 2: B. Standard & Enhanced Forms -->
            <section id="section-forms" class="space-y-4 scroll-mt-28">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight">2. Standard &amp; Enhanced Forms</h2>
                    <p class="text-[13px] text-[var(--text-secondary)]">Seluruh komponen mendukung <code>v-model</code>, <code>disabled</code>, dan prop <code>error</code>.</p>
                </div>

                <Card>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <Input
                            id="kit-in-search"
                            v-model="inputSearch"
                            label="Input Clearable + Icon Prefix + Counter"
                            clearable
                            :maxlength="40"
                            show-count
                            placeholder="Cari nama toko..."
                        >
                            <template #prefix>
                                <Search class="w-3.5 h-3.5" aria-hidden="true" />
                            </template>
                        </Input>

                        <Input
                            id="kit-in-amount"
                            v-model="inputAmount"
                            type="number"
                            label="Nominal (Prefix & Suffix Teks)"
                            prefix="Rp"
                            suffix="bulat"
                            tabular-nums
                        />

                        <Input
                            id="kit-in-password"
                            v-model="inputPassword"
                            type="password"
                            label="Kata Sandi (Toggle Show/Hide)"
                            hint="Klik ikon mata untuk menampilkan atau menyembunyikan."
                        />

                        <Input
                            id="kit-in-locked"
                            model-value="15000000"
                            label="Saldo Awal Terkunci (BR-12)"
                            prefix="Rp"
                            locked
                            tabular-nums
                        />

                        <Input
                            id="kit-in-error"
                            v-model="inputError"
                            label="Contoh State Error (Laravel Validation)"
                            prefix="Rp"
                            tabular-nums
                            error="Nominal transaksi harus lebih dari 0 Rupiah (BR-01)."
                        />

                        <UiSelect
                            id="kit-select"
                            v-model="selectValue"
                            label="Sumber Dana (Select)"
                            :options="selectOptions"
                            required
                        />

                        <div class="md:col-span-2">
                            <Textarea
                                id="kit-textarea-auto"
                                v-model="textareaAuto"
                                label="Textarea Auto-Resize + Counter"
                                :rows="2"
                                :maxlength="300"
                                show-count
                                auto-resize
                                hint="Ketik Enter beberapa kali untuk melihat tinggi melebar otomatis."
                            />
                        </div>

                        <!-- Checkbox dengan state indeterminate -->
                        <div class="space-y-2.5 p-3.5 rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                            <Checkbox
                                id="kit-cb-all"
                                :model-value="allChecked"
                                :indeterminate="isIndeterminate"
                                label="Pilih semua sumber dana"
                                description="State indeterminate aktif otomatis saat hanya sebagian dipilih."
                                @update:model-value="toggleAll"
                            />
                            <Separator />
                            <div class="pl-5 space-y-2">
                                <Checkbox id="kit-cb-bos" v-model="subChecks.bos" label="BOS" />
                                <Checkbox id="kit-cb-spp" v-model="subChecks.spp" label="SPP" />
                                <Checkbox id="kit-cb-komite" v-model="subChecks.komite" label="Komite" />
                            </div>
                        </div>

                        <!-- RadioGroup default & card + Switch -->
                        <div class="space-y-4">
                            <RadioGroup
                                v-model="radioPolicy"
                                name="cash_policy"
                                label="RadioGroup (Varian Card)"
                                variant="card"
                                orientation="horizontal"
                                :options="policyOptions"
                            />

                            <RadioGroup
                                v-model="radioOrientation"
                                name="view_filter"
                                label="RadioGroup (Default Horizontal)"
                                orientation="horizontal"
                                :options="[
                                    { value: 'all', label: 'Semua' },
                                    { value: 'in', label: 'Kas Masuk' },
                                    { value: 'out', label: 'Kas Keluar' },
                                ]"
                            />
                        </div>

                        <div class="space-y-3">
                            <Switch id="kit-sw-sm" v-model="switchOcr" size="sm" label="Switch Small — Aktifkan OCR" />
                            <Switch id="kit-sw-md" v-model="switchFutureDate" size="md" label="Switch Medium — Izinkan tanggal masa depan" />
                            <Switch id="kit-sw-err" :model-value="false" label="Switch Disabled + Error" disabled error="Fitur memerlukan persetujuan sekolah." />
                        </div>

                        <!-- Slider single & dual-thumb -->
                        <div class="space-y-4">
                            <Slider
                                v-model="sliderConfidence"
                                :min="0"
                                :max="100"
                                :step="5"
                                label="Ambang Keyakinan OCR (Single)"
                                show-ticks
                                :format-value="(v) => `${v}%`"
                            />
                            <Slider
                                v-model="sliderRange"
                                :min="0"
                                :max="10000000"
                                :step="250000"
                                label="Rentang Nominal (Dual-Thumb Range)"
                                show-ticks
                                :format-value="(v) => formatRupiah(v)"
                            />
                        </div>

                        <!-- PinInput / OTP -->
                        <div class="md:col-span-2 pt-2 border-t border-[var(--border-subtle)] grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div class="space-y-2">
                                <PinInput
                                    v-model="pinOtp"
                                    id="kit-otp-6"
                                    :length="6"
                                    label="PinInput / OTP 6 Digit (Auto-Focus, Paste, Backspace)"
                                    :hint="pinCompletedMsg || 'Coba ketik atau paste 6 angka sekaligus.'"
                                    @complete="(code) => (pinCompletedMsg = `Kode OTP lengkap: ${code}`)"
                                />
                                <Button size="xs" variant="outline" @click="simulateOtpPaste">Simulasikan Paste 482910</Button>
                            </div>
                            <div class="space-y-3">
                                <PinInput
                                    v-model="pinMasked"
                                    id="kit-otp-4"
                                    :length="4"
                                    mask
                                    label="PIN 4 Digit Masked (Error State)"
                                    error="Kode PIN tidak cocok, silakan ulangi."
                                />
                            </div>
                        </div>

                        <!-- Komponen Form Kompleks: Combobox, MultiSelect, DatePicker, DateRangePicker, FileUploader, EditableText -->
                        <div class="md:col-span-2 pt-4 border-t border-[var(--border-subtle)] space-y-5">
                            <div class="text-[13px] font-semibold text-[var(--text-primary)]">Komponen Form Kompleks</div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <Combobox
                                    id="kit-cb-vendor"
                                    v-model="comboboxValue"
                                    :options="vendorOptions"
                                    creatable
                                    label="Combobox (Pencarian Lokal + Creatable)"
                                    hint="Ketik nama toko baru lalu tekan Enter untuk membuat opsi baru."
                                    @create="addCreatedOption"
                                />
                                <Combobox
                                    id="kit-cb-async"
                                    v-model="comboboxAsyncValue"
                                    :options="[]"
                                    :async-search="fakeAsyncVendorSearch"
                                    label="Combobox (Async Remote Search)"
                                    placeholder="Ketik untuk mencari (simulasi 320 ms)..."
                                />
                                <div class="md:col-span-2">
                                    <MultiSelect
                                        id="kit-ms-sources"
                                        v-model="multiSelectValue"
                                        :options="multiSelectOptions"
                                        creatable
                                        label="MultiSelect (Chip Tag + Creatable + Backspace)"
                                        hint="Tekan Backspace saat kosong untuk menghapus chip terakhir."
                                        @create="addCreatedTagOption"
                                    />
                                </div>
                                <DatePicker
                                    id="kit-dp"
                                    v-model="pickedDate"
                                    label="DatePicker (Akhir Pekan Dinonaktifkan)"
                                    :disabled-dates="disableWeekends"
                                />
                                <DateRangePicker
                                    id="kit-drp"
                                    v-model="pickedRange"
                                    label="DateRangePicker (Preset Rentang Waktu)"
                                />
                            </div>

                            <FileUploader
                                v-model="uploadFiles"
                                label="FileUploader (Drag-and-Drop, Validasi, Progress & Retry)"
                                :max-files="5"
                                :max-size-mb="5"
                                @retry="retryUploadItem"
                                @validation-error="(msgs) => toast.error('Validasi berkas gagal', msgs[0])"
                            />

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-sidebar)] p-4">
                                <EditableText
                                    v-model="editableTitle"
                                    label="EditableText (Klik untuk ubah, Enter simpan, Esc batal)"
                                    @save="(v) => toast.success('Teks disimpan', v)"
                                />
                                <EditableText
                                    v-model="editableAmount"
                                    label="EditableText Nominal (tabular-nums)"
                                    tabular-nums
                                    @save="(v) => toast.success('Nominal disimpan', formatRupiah(Number(v) || 0))"
                                />
                            </div>

                            <!-- Fase 5: CurrencyInput -->
                            <div class="pt-4 border-t border-[var(--border-subtle)] space-y-3">
                                <div class="text-[13px] font-semibold text-[var(--text-primary)]">CurrencyInput (Format Rupiah Otomatis + Hold-to-Repeat)</div>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <CurrencyInput
                                        id="kit-currency-main"
                                        v-model="currencyValue"
                                        :step="50000"
                                        label="Nominal Transaksi"
                                        :hint="`Nilai v-model murni (Number): ${currencyValue}`"
                                    />
                                    <CurrencyInput
                                        id="kit-currency-err"
                                        v-model="currencyLimited"
                                        :step="25000"
                                        :min="100000"
                                        :max="500000"
                                        label="Dengan Batas & Error"
                                        error="Nominal melebihi batas kas harian."
                                    />
                                    <CurrencyInput
                                        id="kit-currency-dis"
                                        :model-value="100000"
                                        label="Disabled State"
                                        disabled
                                        hint="Terkunci (tidak dapat diubah)."
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                </Card>
            </section>

            <Separator />

            <!-- Bagian 3: Overlays Tingkat Lanjut -->
            <section id="section-overlays" class="space-y-4 scroll-mt-28">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight">3. Advanced Overlays (Teleport to body)</h2>
                    <p class="text-[13px] text-[var(--text-secondary)]">
                        Seluruh elemen melayang dirender melalui <code>&lt;Teleport to="body"&gt;</code> agar tidak terpotong <code>overflow-hidden</code>.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <Card>
                        <template #header><h3 class="text-[13.5px] font-semibold">Modal (6 Ukuran + Focus Trap) &amp; AlertDialog</h3></template>
                        <div class="space-y-3">
                            <div class="flex flex-wrap gap-2">
                                <Button size="sm" variant="secondary" @click="openModalWithSize('sm')">SM</Button>
                                <Button size="sm" variant="secondary" @click="openModalWithSize('md')">MD</Button>
                                <Button size="sm" variant="secondary" @click="openModalWithSize('lg')">LG</Button>
                                <Button size="sm" variant="secondary" @click="openModalWithSize('xl')">XL</Button>
                                <Button size="sm" variant="secondary" @click="openModalWithSize('2xl')">2XL</Button>
                                <Button size="sm" variant="outline" @click="openModalWithSize('full')">Full</Button>
                            </div>
                            <Separator dashed />
                            <Button variant="danger" @click="alertDialogOpen = true">
                                Buka AlertDialog (Anti-Backdrop Close)
                            </Button>
                        </div>
                    </Card>

                    <Card>
                        <template #header><h3 class="text-[13.5px] font-semibold">Drawer / Sheet (4 Arah)</h3></template>
                        <div class="flex flex-wrap gap-2">
                            <Button size="sm" variant="secondary" @click="openDrawerWithSide('right')">Kanan (Right)</Button>
                            <Button size="sm" variant="secondary" @click="openDrawerWithSide('left')">Kiri (Left)</Button>
                            <Button size="sm" variant="secondary" @click="openDrawerWithSide('top')">Atas (Top)</Button>
                            <Button size="sm" variant="secondary" @click="openDrawerWithSide('bottom')">Bawah (Bottom)</Button>
                        </div>
                    </Card>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <Card>
                        <template #header><h3 class="text-[13.5px] font-semibold">DropdownMenu, Popover, &amp; Tooltip</h3></template>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <DropdownMenu :items="advancedMenuItems" @select="handleMenuSelect">
                                <template #trigger>
                                    <Button variant="primary">DropdownMenu (Sub-Menu)</Button>
                                </template>
                            </DropdownMenu>

                            <Popover trigger="click">
                                <template #trigger><Button variant="outline">Popover (Click)</Button></template>
                                <div class="p-1 text-[12.5px] space-y-1">
                                    <div class="font-semibold">Trigger Click</div>
                                    <p class="text-[var(--text-secondary)]">Posisi otomatis menyesuaikan batas layar (viewport boundary).</p>
                                </div>
                            </Popover>

                            <Popover trigger="hover" placement="top">
                                <template #trigger><Button variant="secondary">Popover (Hover)</Button></template>
                                <div class="p-1 text-[12.5px] space-y-1">
                                    <div class="font-semibold">Trigger Hover</div>
                                    <p class="text-[var(--text-secondary)]">Dengan jeda 120 ms agar kursor sempat masuk ke isi panel.</p>
                                </div>
                            </Popover>

                            <Tooltip text="Buka halaman Buku Kas" :keys="['G', 'B']" placement="top">
                                <Button variant="ghost">Tooltip Hover</Button>
                            </Tooltip>

                            <Tooltip text="Klik lagi untuk menutup tooltip" trigger="click" placement="bottom">
                                <Button variant="ghost">Tooltip Click</Button>
                            </Tooltip>
                        </div>
                    </Card>

                    <Card>
                        <template #header><h3 class="text-[13.5px] font-semibold">ContextMenu (Klik Kanan)</h3></template>
                        <ContextMenu :items="advancedMenuItems" @select="handleMenuSelect">
                            <div class="rounded-[var(--radius-md)] border border-dashed border-[var(--border-strong)] bg-[var(--bg-subtle)] p-5 text-center space-y-1 cursor-context-menu select-none">
                                <div class="text-[13px] font-semibold text-[var(--text-primary)]">Klik kanan di area ini</div>
                                <div class="text-[12px] text-[var(--text-secondary)]">Mendukung sub-menu bersarang, shortcut, dan navigasi panah keyboard.</div>
                                <div class="text-[11.5px] text-[var(--link-fg)] pt-1">Aksi terakhir: {{ lastMenuAction }}</div>
                            </div>
                        </ContextMenu>
                    </Card>
                </div>

                <!-- Fase 5: BulkActionBar -->
                <Card>
                    <template #header>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-[13.5px] font-semibold">BulkActionBar (Floating Slide-Up Bar)</h3>
                            <div class="flex flex-wrap gap-1.5">
                                <Button size="xs" variant="secondary" @click="bulkDemoSelected = bulkDemoItems.slice(0, 3).map((i) => i.id)">
                                    Pilih 3 Item
                                </Button>
                                <Button size="xs" variant="outline" @click="bulkDemoSelected = bulkDemoItems.map((i) => i.id)">
                                    Pilih Semua
                                </Button>
                                <Button size="xs" variant="ghost" :disabled="bulkDemoSelected.length === 0" @click="bulkDemoSelected = []">
                                    Kosongkan
                                </Button>
                            </div>
                        </div>
                    </template>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                        <div
                            v-for="item in bulkDemoItems"
                            :key="item.id"
                            class="rounded-[var(--radius-sm)] border p-2.5 transition"
                            :class="
                                bulkDemoSelected.includes(item.id)
                                    ? 'border-[var(--brand-accent-border)] bg-[var(--brand-accent-soft)]'
                                    : 'border-[var(--border-default)] bg-[var(--bg-surface)]'
                            "
                        >
                            <Checkbox
                                :id="`bulk-demo-${item.id}`"
                                :model-value="bulkDemoSelected.includes(item.id)"
                                :label="item.ref"
                                :description="item.label"
                                @update:model-value="(val) => toggleBulkDemoItem(item.id, val)"
                            />
                        </div>
                    </div>
                </Card>
            </section>

            <Separator />

            <!-- Bagian 4: Navigation -->
            <section id="section-navigation" class="space-y-4 scroll-mt-28">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight">4. Navigation</h2>
                    <p class="text-[13px] text-[var(--text-secondary)]"><code>Tabs</code> indikator bergeser mulus, <code>Breadcrumb</code> ringkas otomatis (<code>...</code>), <code>UiPagination</code>, dan <code>UiCommandTrigger</code>.</p>
                </div>

                <Card>
                    <div class="space-y-5">
                        <div class="space-y-1.5">
                            <div class="text-[11.5px] font-medium text-[var(--text-muted)]">Breadcrumb panjang (klik tombol titik tiga untuk membuka jalur tersembunyi):</div>
                            <Breadcrumb :items="longBreadcrumbs" :max-items="4" :mobile-max-items="2" />
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-center">
                            <Tabs
                                v-model="activeTabUnderline"
                                :items="[
                                    { key: 'all', label: 'Semua', badge: 16 },
                                    { key: 'in', label: 'Kas Masuk', badge: 6 },
                                    { key: 'out', label: 'Kas Keluar', badge: 10 },
                                ]"
                            />
                            <div class="flex md:justify-end">
                                <Tabs
                                    v-model="activeTabPills"
                                    variant="pills"
                                    :items="[
                                        { key: 'weekly', label: 'Mingguan' },
                                        { key: 'monthly', label: '6 Bulan' },
                                    ]"
                                />
                            </div>
                        </div>
                        <div class="max-w-xs">
                            <UiCommandTrigger placeholder="Buka CommandPalette..." @trigger="commandOpen = true" />
                        </div>
                        <UiPagination v-model:current-page="currentPage" :total-pages="5" :total-items="118" />

                        <Separator dashed />

                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="text-[12.5px] font-semibold text-[var(--text-secondary)]">Stepper (Horizontal &amp; Vertical)</div>
                                <div class="flex gap-1.5">
                                    <Button size="xs" variant="secondary" :disabled="wizardStep <= 0" @click="wizardStep--">Sebelumnya</Button>
                                    <Button size="xs" variant="primary" :disabled="wizardStep >= wizardSteps.length - 1" @click="wizardStep++">Berikutnya</Button>
                                </div>
                            </div>
                            <Stepper :steps="wizardSteps" :current-step="wizardStep" clickable @select="(idx) => (wizardStep = idx)" />
                            <div class="pt-2 border-t border-[var(--border-subtle)]">
                                <Stepper :steps="verticalSteps" orientation="vertical" />
                            </div>
                        </div>
                    </div>
                </Card>
            </section>

            <Separator />

            <!-- Bagian 5: DataDisplay -->
            <section id="section-data-display" class="space-y-4 scroll-mt-28">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight">5. DataDisplay</h2>
                    <p class="text-[13px] text-[var(--text-secondary)]"><code>StatCard</code>, <code>Badge</code>, <code>Tag</code>, <code>Avatar</code>, <code>DataTable</code>, <code>TreeView</code>, <code>Timeline</code>, dan <code>SortableList</code>.</p>
                </div>

                <!-- Fase 5: StatCard KPI dengan SVG Sparkline -->
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="text-[12.5px] font-semibold text-[var(--text-secondary)]">StatCard (KPI + Indikator Tren + Sparkline SVG Murni)</div>
                        <Button size="xs" variant="secondary" @click="statLoading = !statLoading">
                            {{ statLoading ? 'Tampilkan Metrik' : 'Simulasi Loading' }}
                        </Button>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <StatCard
                            title="Total Kas Masuk"
                            value="Rp 18.450.000"
                            :trend="12.4"
                            trend-label="vs bulan lalu"
                            tone="success"
                            :sparkline="[9200, 11500, 10800, 14200, 16100, 18450]"
                            :loading="statLoading"
                        >
                            <template #icon>
                                <AppIcon name="cash-in" :size="18" />
                            </template>
                        </StatCard>
                        <StatCard
                            title="Total Kas Keluar"
                            value="Rp 6.280.000"
                            :trend="4.8"
                            invert-trend
                            trend-label="vs bulan lalu"
                            tone="danger"
                            :sparkline="[5100, 4800, 5600, 5900, 6020, 6280]"
                            :loading="statLoading"
                        >
                            <template #icon>
                                <AppIcon name="cash-out" :size="18" />
                            </template>
                        </StatCard>
                        <StatCard
                            title="Saldo Bersih Sekolah"
                            value="Rp 12.170.000"
                            :trend="0"
                            trend-label="stabil minggu ini"
                            subtitle="Gabungan Kas Tunai & Bank"
                            tone="brand"
                            :sparkline="[10800, 11200, 12050, 11900, 12170, 12170]"
                            :loading="statLoading"
                        >
                            <template #icon>
                                <AppIcon name="ledger" :size="18" />
                            </template>
                        </StatCard>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <Card>
                        <template #header><h3 class="text-[13.5px] font-semibold">Badge &amp; Tag (Removable)</h3></template>
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <Badge variant="neutral" dot>Netral</Badge>
                                <Badge variant="brand" dot>Brand</Badge>
                                <Badge variant="info" dot>Info</Badge>
                                <Badge variant="success" dot>Masuk</Badge>
                                <Badge variant="warning" dot>Peringatan</Badge>
                                <Badge variant="danger" dot>Keluar</Badge>
                            </div>
                            <Separator dashed />
                            <div class="space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <Tag
                                        v-for="tag in activeTags"
                                        :key="tag.key"
                                        :variant="tag.variant"
                                        dot
                                        removable
                                        @remove="removeTag(tag.key)"
                                    >
                                        {{ tag.label }}
                                    </Tag>
                                    <span v-if="activeTags.length === 0" class="text-[12px] text-[var(--text-muted)]">Semua tag dihapus.</span>
                                </div>
                                <Button v-if="activeTags.length < initialTags.length" size="xs" variant="outline" @click="resetTags">
                                    Pulihkan Semua Tag
                                </Button>
                            </div>
                        </div>
                    </Card>

                    <Card>
                        <template #header><h3 class="text-[13.5px] font-semibold">Avatar &amp; AvatarGroup</h3></template>
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-end gap-3">
                                <Avatar name="Siti Rahmawati" size="xs" status="online" />
                                <Avatar name="Ahmad Fauzi" size="sm" status="away" />
                                <Avatar name="Bendahara Utama" size="md" status="online" />
                                <Avatar name="Kepala Sekolah" size="lg" status="busy" />
                                <Avatar name="Pengawas Yayasan" size="xl" status="offline" />
                            </div>
                            <Separator dashed />
                            <div class="flex items-center gap-3">
                                <AvatarGroup :items="teamAvatars" :max="4" size="md" />
                                <span class="text-[12px] text-[var(--text-secondary)]">6 anggota sekolah (+2 overflow)</span>
                            </div>
                        </div>
                    </Card>
                </div>

                <div class="space-y-2">
                    <div class="text-[12.5px] font-semibold text-[var(--text-secondary)]">DataTable (Sort, Search, Bulk Select, Loading Skeleton, Empty State &amp; Pagination)</div>
                    <DataTable
                        v-model:search="dtSearch"
                        v-model:sort-by="dtSortBy"
                        v-model:sort-dir="dtSortDir"
                        v-model:selected-keys="dtSelected"
                        :columns="dtColumns"
                        :rows="dtEmpty ? [] : dtRows"
                        :loading="dtLoading"
                        :density="density"
                        client-side
                        selectable
                        :pagination="{ current_page: 1, last_page: 1, total: dtEmpty ? 0 : dtRows.length, from: dtEmpty ? 0 : 1, to: dtEmpty ? 0 : dtRows.length }"
                    >
                        <template #toolbar>
                            <Button size="xs" variant="secondary" @click="dtLoading = !dtLoading">
                                {{ dtLoading ? 'Matikan Loading' : 'Simulasi Loading' }}
                            </Button>
                            <Button size="xs" variant="outline" @click="dtEmpty = !dtEmpty">
                                {{ dtEmpty ? 'Tampilkan Data' : 'Simulasi Kosong' }}
                            </Button>
                        </template>
                        <template #bulk-actions="{ clear }">
                            <Button size="xs" variant="danger" @click="toast.warning('Aksi massal dipicu', `${dtSelected.length} baris dipilih`); clear()">
                                Tandai Diperiksa
                            </Button>
                        </template>
                        <template #cell-ref="{ value }">
                            <span class="font-medium text-[var(--link-fg)] tabular-nums">{{ value }}</span>
                        </template>
                        <template #cell-source="{ value }">
                            <Badge variant="brand">{{ value }}</Badge>
                        </template>
                        <template #cell-amount="{ value }">
                            <span class="font-semibold tabular-nums">{{ formatRupiah(Number(value)) }}</span>
                        </template>
                    </DataTable>
                </div>

                <UiTable :density="density">
                    <template #head>
                        <tr>
                            <th>Tanggal</th>
                            <th>No. Bukti</th>
                            <th>Uraian</th>
                            <th>Sumber Dana</th>
                            <th class="text-right">Nominal</th>
                        </tr>
                    </template>
                    <tr>
                        <td class="tabular-nums">25 Des 2026</td>
                        <td class="tabular-nums font-medium text-[var(--link-fg)]">BKM-2612-001</td>
                        <td>Penerimaan SPP agregat harian</td>
                        <td><Badge variant="success">SPP</Badge></td>
                        <td class="text-right tabular-nums font-semibold text-[var(--success-fg)]">+Rp2.400.000</td>
                    </tr>
                    <tr>
                        <td class="tabular-nums">25 Des 2026</td>
                        <td class="tabular-nums font-medium text-[var(--link-fg)]">BKK-2612-001</td>
                        <td>Pembelian kertas HVS &amp; tinta printer</td>
                        <td><Badge variant="brand">BOS</Badge></td>
                        <td class="text-right tabular-nums font-semibold text-[var(--out-fg)]">-Rp420.000</td>
                    </tr>
                    <template #footer>
                        <span class="text-[var(--text-secondary)]">2 baris contoh ({{ density === 'compact' ? 'Padat' : 'Nyaman' }})</span>
                        <span class="font-semibold tabular-nums">Saldo Bersih: Rp1.980.000</span>
                    </template>
                </UiTable>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <Card>
                        <template #header>
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-[13.5px] font-semibold">TreeView (Checkbox Bertingkat)</h3>
                                <Badge variant="brand" size="sm" class="tabular-nums">{{ treeChecked.length }} dipilih</Badge>
                            </div>
                        </template>
                        <div class="space-y-3">
                            <TreeView
                                v-model="treeChecked"
                                v-model:selected-id="treeSelected"
                                :nodes="accountTreeNodes"
                                default-expand-all
                            />
                            <div class="rounded-[var(--radius-sm)] border border-[var(--border-subtle)] bg-[var(--bg-subtle)] px-3 py-2 text-[11.5px] text-[var(--text-secondary)] tabular-nums">
                                Tercentang: {{ treeChecked.length ? treeChecked.join(', ') : '(kosong)' }}
                            </div>
                        </div>
                    </Card>
                    <Card>
                        <template #header><h3 class="text-[13.5px] font-semibold">Timeline (Ikon Kustom + Badge Status)</h3></template>
                        <Timeline :items="sampleTimeline" />
                    </Card>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <Card>
                        <template #header>
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-[13.5px] font-semibold">SortableList (HTML5 Drag-and-Drop)</h3>
                                <Button size="xs" variant="ghost" @click="resetSortableSources">Urutkan Ulang</Button>
                            </div>
                        </template>
                        <div class="space-y-3">
                            <SortableList
                                v-model="sortableSources"
                                @reorder="({ fromIndex, toIndex }) => toast.info('Urutan diperbarui', `Pindah dari posisi ${fromIndex + 1} ke ${toIndex + 1}`)"
                            />
                            <p class="text-[11.5px] text-[var(--text-muted)]">
                                Urutan aktif: {{ sortableSources.map((s) => s.label).join(' · ') }}
                            </p>
                        </div>
                    </Card>
                    <Card>
                        <UiEmptyState title="Belum ada transaksi periode ini" description="Ikon ilustrasi mengikuti preferensi paket ikon aktif.">
                            <template #action><Button variant="primary" size="sm">Tambah Transaksi</Button></template>
                        </UiEmptyState>
                    </Card>
                </div>
            </section>

            <Separator />

            <!-- Bagian 6: Feedback -->
            <section id="section-feedback" class="space-y-4 scroll-mt-28">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight">6. Feedback</h2>
                    <p class="text-[13px] text-[var(--text-secondary)]"><code>UiAlert</code>, <code>UiToast</code>, <code>UiSkeleton</code>, dan <code>UiProgress</code>.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <UiAlert v-if="alertVisible" variant="info" title="Informasi" dismissible @dismiss="alertVisible = false">
                        Penerimaan SPP dicatat agregat per hari (BR-14).
                    </UiAlert>
                    <UiAlert variant="success" title="Berhasil Disimpan">Transaksi berhasil ditambahkan ke Buku Kas.</UiAlert>
                    <UiAlert variant="warning" title="Perlu Diperiksa">Keyakinan OCR di bawah ambang 0,75 pada field total.</UiAlert>
                    <UiAlert variant="danger" title="Periode Terkunci">Tidak dapat mengubah transaksi pada periode yang ditutup (BR-04).</UiAlert>
                </div>

                <Card>
                    <div class="flex flex-wrap items-center gap-2 mb-5">
                        <Button size="sm" @click="triggerToast('info')">Toast Info</Button>
                        <Button size="sm" @click="triggerToast('success')">Toast Success</Button>
                        <Button size="sm" @click="triggerToast('warning')">Toast Warning</Button>
                        <Button size="sm" @click="triggerToast('error')">Toast Error</Button>
                        <Button size="sm" variant="outline" @click="triggerToastQueue">Antre 3 Notifikasi</Button>
                        <Button size="sm" variant="primary" @click="triggerUndoToast">Toast + Tombol Urungkan</Button>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-3">
                            <UiProgress :value="68" label="Kelengkapan bukti pengeluaran" variant="success" />
                            <UiProgress :value="42" label="Kuota scan OCR bulan ini" variant="brand" />
                            <UiProgress indeterminate label="Memproses gambar kuitansi..." variant="warning" />
                        </div>
                        <div class="space-y-3">
                            <div class="flex items-center gap-3">
                                <UiSkeleton variant="avatar" />
                                <div class="flex-1 space-y-2">
                                    <UiSkeleton variant="title" />
                                    <UiSkeleton variant="text" :lines="2" />
                                </div>
                            </div>
                            <UiSkeleton variant="row" />
                        </div>
                    </div>
                </Card>
            </section>

            <Separator />

            <!-- Bagian 7: Fase 6 — Domain Pack (Keuangan/Akuntansi & Admin Dashboard) -->
            <section id="section-domain-pack" class="space-y-6 scroll-mt-28">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight">7. Domain Pack — Keuangan/Akuntansi &amp; Admin Dashboard</h2>
                    <p class="text-[13px] text-[var(--text-secondary)]">
                        Komponen khusus aplikasi kas sekolah, laporan keuangan hierarkis, jurnal berpasangan, cetak dokumen, dan tabel admin.
                    </p>
                </div>

                <!-- 7A. Keuangan & Akuntansi -->
                <div class="space-y-5">
                    <h3 class="text-[14px] font-semibold text-[var(--text-primary)]">A. Keuangan &amp; Akuntansi</h3>

                    <Card>
                        <template #header><h4 class="text-[13.5px] font-semibold">AccountingNumber (tabular-nums, Kurung Negatif, &amp; Warna)</h4></template>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div class="rounded-[var(--radius-sm)] border border-[var(--border-subtle)] bg-[var(--bg-sidebar)] p-3 space-y-1">
                                <div class="text-[11.5px] text-[var(--text-muted)]">Pemasukan (colorMode="income")</div>
                                <AccountingNumber :value="18450000" color-mode="income" bold class="w-full text-[15px]" />
                            </div>
                            <div class="rounded-[var(--radius-sm)] border border-[var(--border-subtle)] bg-[var(--bg-sidebar)] p-3 space-y-1">
                                <div class="text-[11.5px] text-[var(--text-muted)]">Negatif Kurung (default)</div>
                                <AccountingNumber :value="-1250000" color-mode="auto" bold class="w-full text-[15px]" />
                            </div>
                            <div class="rounded-[var(--radius-sm)] border border-[var(--border-subtle)] bg-[var(--bg-sidebar)] p-3 space-y-1">
                                <div class="text-[11.5px] text-[var(--text-muted)]">Negatif Minus (tanpa Rp)</div>
                                <AccountingNumber :value="-1000000" :show-currency="false" negative-format="minus" color-mode="expense" bold class="w-full text-[15px]" />
                            </div>
                            <div class="rounded-[var(--radius-sm)] border border-[var(--border-subtle)] bg-[var(--bg-sidebar)] p-3 space-y-1">
                                <div class="text-[11.5px] text-[var(--text-muted)]">Nilai Nol (zeroDisplay="-")</div>
                                <AccountingNumber :value="0" zero-display="-" color-mode="auto" class="w-full text-[15px]" />
                            </div>
                        </div>
                    </Card>

                    <FinancialStatementTable
                        title="Laporan Arus Kas Sekolah"
                        subtitle="SMP Harapan Nusantara — Ringkasan Penerimaan & Pengeluaran Kas"
                        period-label="Desember 2026"
                        previous-period-label="November 2026"
                        :show-comparison="showComparisonCol"
                        :rows="financialRows"
                    >
                        <template #actions>
                            <Button size="xs" variant="outline" @click="showComparisonCol = !showComparisonCol">
                                {{ showComparisonCol ? 'Sembunyikan Bulan Lalu' : 'Tampilkan Bulan Lalu' }}
                            </Button>
                        </template>
                    </FinancialStatementTable>

                    <Card>
                        <template #header><h4 class="text-[13.5px] font-semibold">JournalEntryMatrix (Input Transaksi Berpasangan Debit &amp; Kredit)</h4></template>
                        <div class="space-y-3">
                            <JournalEntryMatrix
                                v-model="journalLines"
                                :accounts="journalAccounts"
                                label="Jurnal Penyesuaian Operasional"
                                @balance-change="(p) => (journalBalanced = p.isBalanced)"
                            />
                            <p class="text-[11.5px] text-[var(--text-muted)]">
                                Ubah salah satu nominal Debit/Kredit atau tambah baris baru untuk melihat status berubah menjadi
                                <strong :class="journalBalanced ? 'text-[var(--in-fg)]' : 'text-[var(--out-fg)]'">
                                    {{ journalBalanced ? 'Seimbang / Balanced' : 'Tidak Seimbang' }}
                                </strong>.
                            </p>
                        </div>
                    </Card>

                    <Card>
                        <template #header><h4 class="text-[13.5px] font-semibold">FiscalPeriodSelector (Bulan / Kuartal + Status Terbuka / Terkunci)</h4></template>
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <FiscalPeriodSelector
                                v-model="fiscalPeriod"
                                v-model:mode="fiscalMode"
                                :status="fiscalStatus"
                                allow-mode-switch
                            />
                            <div class="flex items-center gap-2">
                                <Button size="xs" variant="secondary" @click="fiscalStatus = fiscalStatus === 'open' ? 'locked' : 'open'">
                                    Simulasi: {{ fiscalStatus === 'open' ? 'Kunci Periode' : 'Buka Periode' }}
                                </Button>
                            </div>
                        </div>
                    </Card>

                    <Card>
                        <template #header>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h4 class="text-[13.5px] font-semibold">DocumentStamp &amp; PrintableSheet (Siap Cetak)</h4>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <Button size="xs" :variant="selectedStamp === 'paid' ? 'primary' : 'outline'" @click="selectedStamp = 'paid'">LUNAS</Button>
                                    <Button size="xs" :variant="selectedStamp === 'draft' ? 'primary' : 'outline'" @click="selectedStamp = 'draft'">DRAFT</Button>
                                    <Button size="xs" :variant="selectedStamp === 'void' ? 'primary' : 'outline'" @click="selectedStamp = 'void'">BATAL</Button>
                                    <Button size="xs" :variant="selectedStamp === 'approved' ? 'primary' : 'outline'" @click="selectedStamp = 'approved'">DISETUJUI</Button>
                                </div>
                            </div>
                        </template>
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center gap-4">
                                <DocumentStamp status="paid" size="sm" subtitle="25 DES 2026" />
                                <DocumentStamp status="draft" size="sm" :rotation="-8" />
                                <DocumentStamp status="void" size="sm" :rotation="10" />
                            </div>
                            <PrintableSheet
                                title="Kwitansi Pengeluaran Kas Sekolah"
                                subtitle="SMP Harapan Nusantara · Jl. Pendidikan No. 12"
                                document-number="BKK-2612-014"
                                date="25 Desember 2026"
                                paper-size="a5"
                                :stamp="selectedStamp"
                                stamp-subtitle="25 DES 2026"
                            >
                                <div class="space-y-2.5 text-[13px]">
                                    <div class="flex justify-between gap-4 border-b border-[#eceef2] pb-2">
                                        <span class="text-[#667085]">Telah dibayarkan kepada</span>
                                        <span class="font-semibold">Toko ATK Harapan</span>
                                    </div>
                                    <div class="flex justify-between gap-4 border-b border-[#eceef2] pb-2">
                                        <span class="text-[#667085]">Sumber Dana</span>
                                        <span class="font-medium">Dana BOS Reguler</span>
                                    </div>
                                    <div class="flex justify-between gap-4 border-b border-[#eceef2] pb-2">
                                        <span class="text-[#667085]">Untuk Pembayaran</span>
                                        <span class="font-medium text-right">Kertas HVS A4 (10 Rim) &amp; Tinta Printer</span>
                                    </div>
                                    <div class="flex justify-between gap-4 pt-1 text-[15px] font-bold font-sans tabular-nums">
                                        <span>Jumlah Dibayar</span>
                                        <span>Rp 1.500.000</span>
                                    </div>
                                </div>
                                <template #footer>
                                    <div class="flex justify-between gap-4 pt-4 text-[11.5px]">
                                        <div>
                                            <div>Penerima,</div>
                                            <div class="mt-8 font-semibold text-[#1b1d21]">( Toko ATK Harapan )</div>
                                        </div>
                                        <div class="text-right">
                                            <div>Bendahara Sekolah,</div>
                                            <div class="mt-8 font-semibold text-[#1b1d21]">( Siti Rahmawati )</div>
                                        </div>
                                    </div>
                                </template>
                            </PrintableSheet>
                        </div>
                    </Card>
                </div>

                <!-- 7B. Admin Dashboard -->
                <div class="space-y-5 pt-2">
                    <h3 class="text-[14px] font-semibold text-[var(--text-primary)]">B. Admin Dashboard</h3>

                    <ApprovalBanner
                        :status="approvalDemoStatus"
                        title="Status Verifikasi Transaksi BKK-2612-001"
                        :reviewer="approvalMeta.reviewer"
                        :reviewed-at="approvalMeta.reviewedAt"
                        :note="approvalMeta.note"
                    >
                        <template #actions>
                            <Button size="xs" variant="primary" @click="approvalDemoStatus = 'approved'">Setujui</Button>
                            <Button size="xs" variant="danger" @click="approvalDemoStatus = 'rejected'">Tolak</Button>
                            <Button size="xs" variant="outline" @click="approvalDemoStatus = 'pending'">Reset Pending</Button>
                        </template>
                    </ApprovalBanner>

                    <Card>
                        <template #header><h4 class="text-[13.5px] font-semibold">FilterBar (Debounce + Multi-Filter + Chip Aktif) &amp; ExpandableDataTable</h4></template>
                        <div class="space-y-4">
                            <FilterBar
                                v-model="filterValues"
                                v-model:search="filterSearch"
                                :filters="filterDefs"
                                search-placeholder="Cari nomor bukti atau uraian..."
                                :debounce-ms="250"
                            >
                                <template #actions>
                                    <span class="text-[12px] text-[var(--text-muted)] font-sans tabular-nums">
                                        {{ filteredAdminTransactions.length }} dari {{ adminTransactions.length }} transaksi
                                    </span>
                                </template>
                            </FilterBar>

                            <ExpandableDataTable
                                :columns="expandableColumns"
                                :rows="filteredAdminTransactions"
                                accordion
                                sticky-actions
                            >
                                <template #cell-date="{ value }">
                                    <span class="font-sans tabular-nums">{{ value }}</span>
                                </template>
                                <template #cell-ref="{ value }">
                                    <span class="font-medium text-[var(--link-fg)] font-sans tabular-nums">{{ value }}</span>
                                </template>
                                <template #cell-sourceLabel="{ value }">
                                    <Badge variant="brand" size="sm">{{ value }}</Badge>
                                </template>
                                <template #cell-amount="{ value }">
                                    <AccountingNumber :value="Number(value)" color-mode="auto" bold class="w-full" />
                                </template>
                                <template #actions="{ row }">
                                    <Button size="xs" variant="ghost" @click="toast.info('Lihat Detail', String(row.ref))">
                                        <Eye class="w-3.5 h-3.5" aria-hidden="true" />
                                    </Button>
                                    <Button size="xs" variant="ghost" @click="toast.info('Ubah Data', String(row.ref))">
                                        <Pencil class="w-3.5 h-3.5" aria-hidden="true" />
                                    </Button>
                                </template>
                                <template #expanded="{ row }">
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-[12.5px]">
                                        <div>
                                            <div class="text-[11px] uppercase tracking-wide text-[var(--text-muted)] font-semibold">Dicatat Oleh</div>
                                            <div class="mt-0.5 text-[var(--text-primary)] font-medium">{{ row.actor }}</div>
                                        </div>
                                        <div>
                                            <div class="text-[11px] uppercase tracking-wide text-[var(--text-muted)] font-semibold">Lampiran Bukti</div>
                                            <div class="mt-0.5 text-[var(--link-fg)] font-medium">{{ row.attachment }}</div>
                                        </div>
                                        <div>
                                            <div class="text-[11px] uppercase tracking-wide text-[var(--text-muted)] font-semibold">Catatan</div>
                                            <div class="mt-0.5 text-[var(--text-secondary)]">{{ row.note }}</div>
                                        </div>
                                    </div>
                                </template>
                            </ExpandableDataTable>
                        </div>
                    </Card>

                    <AuditDiffViewer
                        title="AuditDiffViewer — Revisi Transaksi BKK-2612-001"
                        :before="auditBefore"
                        :after="auditAfter"
                        :field-labels="auditFieldLabels"
                        layout="split"
                    />
                </div>
            </section>

            <Separator />

            <!-- Bagian 8: Fase 7 — Domain Pack (E-Commerce & Point of Sale) -->
            <section id="section-ecommerce-pos" class="space-y-6 scroll-mt-28">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold tracking-tight">8. Domain Pack — E-Commerce &amp; Point of Sale</h2>
                        <p class="text-[13px] text-[var(--text-secondary)]">
                            Komponen katalog produk, keranjang belanja, pelacak resi, ulasan pembeli, dan grid kasir cepat (contoh Koperasi Sekolah).
                        </p>
                    </div>
                    <Button variant="primary" size="sm" @click="cartDrawerOpen = true">
                        <template #icon-left>
                            <ShoppingCart class="w-4 h-4" aria-hidden="true" />
                        </template>
                        Buka Keranjang ({{ cartTotalCount }})
                    </Button>
                </div>

                <!-- QuickPosGrid + QuantityStepper -->
                <Card>
                    <template #header>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-[13.5px] font-semibold">QuickPosGrid (Kasir Cepat + Badge Stok &amp; Shortcut Tombol 1–6)</h3>
                            <div class="flex items-center gap-2 text-[12px] text-[var(--text-muted)]">
                                <span>QuantityStepper mandiri:</span>
                                <QuantityStepper v-model="standaloneQty" :min="1" :max="5" />
                            </div>
                        </div>
                    </template>
                    <QuickPosGrid
                        :products="posProducts"
                        :cart-quantities="cartQuantitiesMap"
                        :columns="3"
                        @add="addPosProduct"
                    />
                </Card>

                <!-- ProductGalleryZoom + VariantMatrixSelector -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <Card>
                        <template #header>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-[13.5px] font-semibold">ProductGalleryZoom (Hover Zoom + Lightbox)</h3>
                                <div class="flex gap-1.5">
                                    <Button size="xs" :variant="galleryThumbPos === 'bottom' ? 'primary' : 'outline'" @click="galleryThumbPos = 'bottom'">Bawah</Button>
                                    <Button size="xs" :variant="galleryThumbPos === 'left' ? 'primary' : 'outline'" @click="galleryThumbPos = 'left'">Samping</Button>
                                </div>
                            </div>
                        </template>
                        <ProductGalleryZoom
                            v-model="activeGalleryIndex"
                            :images="galleryImages"
                            :thumbnail-position="galleryThumbPos"
                        />
                    </Card>

                    <Card>
                        <template #header><h3 class="text-[13.5px] font-semibold">VariantMatrixSelector (Swatch + Ukuran + Coret Stok Habis)</h3></template>
                        <div class="space-y-4">
                            <p class="text-[12.5px] text-[var(--text-secondary)]">
                                Kombinasi stok habis otomatis dinonaktifkan dengan garis coret diagonal. Warna <strong>Krem</strong> habis di semua ukuran.
                            </p>
                            <VariantMatrixSelector
                                v-model="selectedVariantAttrs"
                                :attributes="variantAttributes"
                                :combinations="variantCombinations"
                                @select-variant="(combo) => (matchedVariantCombo = combo)"
                            />
                            <div class="flex items-center gap-2 pt-2">
                                <Button
                                    variant="primary"
                                    size="sm"
                                    :disabled="!matchedVariantCombo || matchedVariantCombo.stock <= 0"
                                    @click="matchedVariantCombo && toast.success('Varian ditambahkan', `${matchedVariantCombo.sku} siap masuk keranjang.`)"
                                >
                                    Tambah ke Keranjang
                                </Button>
                                <Button variant="outline" size="sm" @click="cartDrawerOpen = true">Lihat CartDrawer</Button>
                            </div>
                        </div>
                    </Card>
                </div>

                <!-- OrderTrackingStepper -->
                <div class="space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-[13.5px] font-semibold text-[var(--text-primary)]">OrderTrackingStepper (Resi Copyable + Log Kurir)</h3>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <Button
                                v-for="(s, idx) in trackingStages"
                                :key="s.key"
                                size="xs"
                                :variant="trackingStage === idx ? 'primary' : 'outline'"
                                @click="trackingStage = idx"
                            >
                                {{ idx + 1 }}. {{ s.label }}
                            </Button>
                            <Button
                                size="xs"
                                variant="secondary"
                                @click="trackingOrientation = trackingOrientation === 'horizontal' ? 'vertical' : 'horizontal'"
                            >
                                Mode: {{ trackingOrientation === 'horizontal' ? 'Horizontal' : 'Vertical' }}
                            </Button>
                        </div>
                    </div>
                    <OrderTrackingStepper
                        :stages="trackingStages"
                        :current-stage="trackingStage"
                        :orientation="trackingOrientation"
                        courier="JNE Reguler"
                        tracking-number="JNE-26128894012"
                        estimated-arrival="26 Des 2026"
                        :logs="trackingLogs"
                    />
                </div>

                <!-- RatingSummary + StarRatingInput -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-[13.5px] font-semibold text-[var(--text-primary)]">RatingSummary (Distribusi Bintang 1–5)</h3>
                            <span v-if="selectedRatingFilter" class="text-[12px] text-[var(--link-fg)] font-medium">
                                Filter: {{ selectedRatingFilter }} bintang
                            </span>
                        </div>
                        <RatingSummary
                            :distribution="ratingDistribution"
                            interactive
                            :active-star="selectedRatingFilter"
                            @select-star="(star) => (selectedRatingFilter = star)"
                        />
                    </div>

                    <Card>
                        <template #header><h3 class="text-[13.5px] font-semibold">StarRatingInput (Hover Setengah / Penuh + Keyboard)</h3></template>
                        <div class="space-y-4">
                            <StarRatingInput
                                v-model="userReviewRating"
                                size="lg"
                                label="Penilaian Kualitas Produk Koperasi"
                                allow-half
                            />
                            <StarRatingInput
                                :model-value="4"
                                size="md"
                                label="Mode Hanya Bintang Penuh (allowHalf=false)"
                                :allow-half="false"
                                @update:model-value="() => {}"
                            />
                            <StarRatingInput
                                :model-value="3.5"
                                size="sm"
                                label="Mode Readonly"
                                readonly
                            />
                        </div>
                    </Card>
                </div>
            </section>

            <Separator />

            <!-- Bagian 9: Fase 8 — Domain Pack (Manajemen Proyek & Kolaborasi) -->
            <section id="section-project-mgmt" class="space-y-6 scroll-mt-28">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight">9. Domain Pack — Manajemen Proyek &amp; Kolaborasi</h2>
                    <p class="text-[13px] text-[var(--text-secondary)]">
                        Papan Kanban drag-and-drop, lini masa Gantt ringan, switcher prioritas/status inline, pemilih tim, checklist progres, dan diskusi bersarang.
                    </p>
                </div>

                <!-- PriorityBadge, StatusPill, & AssigneeSelector -->
                <Card>
                    <template #header><h3 class="text-[13.5px] font-semibold">PriorityBadge, StatusPill, &amp; AssigneeSelector (Inline Popover Switcher)</h3></template>
                    <div class="flex flex-wrap items-center gap-6">
                        <div class="space-y-1.5">
                            <div class="text-[11.5px] font-medium text-[var(--text-muted)]">Prioritas (klik untuk ganti)</div>
                            <PriorityBadge v-model="standalonePriority" size="md" />
                        </div>
                        <div class="space-y-1.5">
                            <div class="text-[11.5px] font-medium text-[var(--text-muted)]">Status (klik untuk ganti)</div>
                            <StatusPill v-model="standaloneStatus" size="md" />
                        </div>
                        <div class="space-y-1.5">
                            <div class="text-[11.5px] font-medium text-[var(--text-muted)]">Anggota Tim (AvatarGroup Trigger)</div>
                            <AssigneeSelector v-model="standaloneAssignees" :members="pmMembers" />
                        </div>
                    </div>
                </Card>

                <!-- KanbanBoard -->
                <div class="space-y-2.5">
                    <div class="text-[13.5px] font-semibold text-[var(--text-primary)]">
                        KanbanBoard (Drag &amp; Drop Antar/Dalam Kolom + Quick-Add Inline)
                    </div>
                    <KanbanBoard
                        v-model="kanbanColumns"
                        :members="pmMembers"
                        @card-move="({ fromColumnId, toColumnId }) => toast.info('Kartu dipindahkan', `Dari ${fromColumnId} ke ${toColumnId}`)"
                        @card-add="({ columnId, card }) => toast.success('Kartu ditambahkan', `${card.title} (${columnId})`)"
                    />
                </div>

                <!-- GanttTimelineLite -->
                <GanttTimelineLite
                    title="GanttTimelineLite — Jadwal Tutup Buku Desember 2026"
                    :tasks="ganttTasks"
                    today="2026-12-25"
                    @select-task="(t) => toast.info(t.title, `${t.startDate} s.d. ${t.endDate} (${t.progress ?? 0}%)`)"
                />

                <!-- ChecklistProgress + CommentThread -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">
                    <ChecklistProgress
                        v-model="checklistItems"
                        title="Checklist Tutup Periode"
                    />

                    <div class="space-y-2">
                        <div class="text-[13.5px] font-semibold text-[var(--text-primary)]">CommentThread (Diskusi Bersarang &amp; Reaksi)</div>
                        <CommentThread
                            :comments="commentThreads"
                            :current-user="{ name: 'Siti Rahmawati', role: 'Bendahara Utama' }"
                            @add-comment="handleAddComment"
                            @toggle-reaction="(p) => (commentThreads = toggleReactionRecursive(commentThreads, p.commentId, p.reactionKey))"
                            @edit-comment="(p) => (commentThreads = editCommentRecursive(commentThreads, p.commentId, p.content))"
                        />
                    </div>
                </div>
            </section>

            <Separator />

            <!-- Bagian 10: Fase 9 — Domain Pack (Booking, Kalender & Reservasi) -->
            <section id="section-booking-cal" class="space-y-6 scroll-mt-28">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight">10. Domain Pack — Booking, Kalender &amp; Reservasi</h2>
                    <p class="text-[13px] text-[var(--text-secondary)]">
                        Pemilih slot jam per sesi, kalender jadwal mingguan dengan popover detail, heatmap kapasitas bulanan, dan pemilih jumlah peserta/ruangan.
                    </p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    <div class="lg:col-span-5">
                        <AvailabilityHeatmap
                            v-model="bookingDate"
                            :year="2026"
                            :month="11"
                            :availability="availabilityData"
                            @select="({ date, info }) => toast.info('Tanggal dipilih', `${date}${info ? ` (${info.availableSlots} slot tersisa)` : ''}`)"
                        />
                    </div>

                    <Card class="lg:col-span-7">
                        <template #header>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-[13.5px] font-semibold">TimeSlotPicker &amp; GuestCounterPopover</h3>
                                <GuestCounterPopover
                                    v-model="guestCounts"
                                    :categories="guestCategories"
                                    :max-total="8"
                                    :min-total="1"
                                />
                            </div>
                        </template>
                        <TimeSlotPicker
                            v-model="selectedSlot"
                            :slots="timeSlots"
                            interval-label="Jadwal Reservasi Ruang Rapat (Interval 60 Menit)"
                            @select="(slot) => toast.success('Slot dipilih', `${slot.time}${slot.endTime ? ' – ' + slot.endTime : ''}`)"
                        />
                    </Card>
                </div>

                <WeeklyScheduleGrid
                    week-label="WeeklyScheduleGrid — Jadwal Aula & Ruang Rapat (21–27 Des 2026)"
                    :events="weeklyEvents"
                    :start-hour="7"
                    :end-hour="18"
                    :active-day-index="4"
                >
                    <template #event-actions="{ event, close }">
                        <Button size="xs" variant="outline" @click="toast.info('Edit jadwal', event.title); close()">
                            Ubah
                        </Button>
                    </template>
                </WeeklyScheduleGrid>
            </section>

            <Separator />

            <!-- Bagian 11: Fase 10 — Domain Pack (CMS, Media & SaaS Settings) -->
            <section id="section-cms-saas" class="space-y-6 scroll-mt-28">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight">11. Domain Pack — CMS, Media &amp; SaaS Settings</h2>
                    <p class="text-[13px] text-[var(--text-secondary)]">
                        Pustaka media Grid/List, matriks hak akses indeterminate, editor key-value dengan sensor rahasia, manajemen API key, dan zona berbahaya.
                    </p>
                </div>

                <!-- MediaLibraryModal Trigger -->
                <Card>
                    <template #header>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-[13.5px] font-semibold">MediaLibraryModal (Grid &amp; List + Panel Metadata)</h3>
                            <Switch v-model="mediaMultiMode" size="sm" label="Mode Multi-Pilih" />
                        </div>
                    </template>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="text-[12.5px] text-[var(--text-secondary)]">
                            Aset terkonfirmasi:
                            <strong class="text-[var(--text-primary)]">
                                {{ mediaConfirmedNames.length ? mediaConfirmedNames.join(', ') : '(belum ada)' }}
                            </strong>
                        </div>
                        <Button variant="primary" size="sm" @click="mediaModalOpen = true">
                            Buka Pustaka Media
                        </Button>
                    </div>
                </Card>

                <!-- PermissionMatrix -->
                <PermissionMatrix
                    v-model="permissionState"
                    :modules="permissionModules"
                    role-name="Bendahara Cadangan"
                />

                <!-- KeyValueEditor & ApiKeyGeneratorCard -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">
                    <KeyValueEditor
                        v-model="envPairs"
                        title="KeyValueEditor (Konfigurasi & Header Rahasia)"
                    />

                    <ApiKeyGeneratorCard
                        :api-key="demoApiKey"
                        @regenerate="handleRegenerateKey"
                        @revoke="() => toast.warning('Token dicabut', 'Simulasi pencabutan token API berhasil.')"
                    />
                </div>

                <!-- DangerZoneCard -->
                <DangerZoneCard
                    title="Reset Data Sandbox Demo"
                    description="Menghapus seluruh transaksi simulasi dari environment demo dan mengembalikan data awal. Ketik kalimat konfirmasi di bawah untuk mengaktifkan tombol."
                    action-label="Reset Data Sekarang"
                    confirm-text="RESET-DATA-DEMO"
                    @confirm="() => toast.error('Aksi dikonfirmasi', 'Simulasi reset data demo dijalankan.')"
                />
            </section>

            <!-- Charts & Visualizations -->
            <section class="space-y-4">
                <div>
                    <h2 class="text-base font-semibold text-[var(--text-primary)]">Charts &amp; Visualizations</h2>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">Grafik SVG murni (tanpa dependensi tambahan) dengan tooltip interaktif dan dukungan Dark Mode.</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                    <Card variant="bordered" padding="md">
                        <template #header>
                            <h3 class="text-[13.5px] font-semibold">DonutChart</h3>
                        </template>
                        <DonutChart
                            :items="[
                                { label: 'ATK & Kertas', value: 1250000 },
                                { label: 'Listrik & Air', value: 2100000 },
                                { label: 'Pemeliharaan', value: 950000 },
                                { label: 'Konsumsi Rapat', value: 450000 },
                            ]"
                            center-label="Total"
                            :format-value="(v) => `Rp${v.toLocaleString('id-ID')}`"
                            :size="145"
                            :thickness="20"
                        />
                    </Card>

                    <Card variant="bordered" padding="md">
                        <template #header>
                            <h3 class="text-[13.5px] font-semibold">AreaTrendChart</h3>
                        </template>
                        <AreaTrendChart
                            :labels="['01 Des', '05 Des', '10 Des', '15 Des', '20 Des', '25 Des']"
                            :series="[{ name: 'Saldo', data: [5000000, 6200000, 5800000, 7400000, 6900000, 8150000], color: '#266df0' }]"
                            :height="170"
                            :show-legend="false"
                            :format-value="(v) => `Rp${v.toLocaleString('id-ID')}`"
                            :format-axis="(v) => `${Math.round(v / 1000000)} jt`"
                        />
                    </Card>

                    <Card variant="bordered" padding="md">
                        <template #header>
                            <h3 class="text-[13.5px] font-semibold">GroupedBarChart</h3>
                        </template>
                        <GroupedBarChart
                            :categories="['Okt', 'Nov', 'Des']"
                            :series="[
                                { name: 'Masuk', data: [4200000, 5600000, 6100000], color: '#10b981' },
                                { name: 'Keluar', data: [3100000, 4400000, 4750000], color: '#f43f5e' },
                            ]"
                            :height="170"
                            show-net-diff
                            :format-value="(v) => `Rp${v.toLocaleString('id-ID')}`"
                            :format-axis="(v) => `${Math.round(v / 1000000)} jt`"
                        />
                    </Card>
                </div>
            </section>
        </main>

        <Modal
            :open="modalOpen"
            :size="modalSize"
            :title="`Contoh Modal (${modalSize.toUpperCase()})`"
            description="Backdrop blur, animasi scale/fade, focus trap (coba tekan Tab), dan Escape."
            @close="modalOpen = false"
        >
            <div class="space-y-3">
                <p class="text-[13px] text-[var(--text-secondary)]">Fokus keyboard otomatis terjebak di dalam modal ini sampai ditutup.</p>
                <Input id="modal-trap-input" v-model="modalInput" label="Uji Focus Trap" placeholder="Tekan Tab berulang kali..." />
            </div>
            <template #footer>
                <Button variant="secondary" @click="modalOpen = false">Tutup</Button>
                <Button variant="primary" @click="modalOpen = false; triggerToast('success')">Simpan</Button>
            </template>
        </Modal>

        <AlertDialog
            :open="alertDialogOpen"
            title="Batalkan Transaksi (Void)?"
            description="Dialog ini sengaja tidak bisa ditutup lewat klik backdrop. Pilih Batal atau Konfirmasi Void."
            confirm-label="Ya, Batalkan"
            :loading="alertDialogLoading"
            @cancel="alertDialogOpen = false"
            @confirm="confirmDangerAction"
        />

        <Drawer
            :open="drawerOpen"
            :side="drawerSide"
            :title="`Drawer Sisi ${drawerSide.toUpperCase()}`"
            description="Panel geser dengan backdrop blur dan focus trap."
            @close="drawerOpen = false"
        >
            <p class="text-[13px] text-[var(--text-secondary)]">Ideal untuk form cepat, filter lanjutan, atau detail item di layar desktop maupun mobile.</p>
            <template #footer>
                <Button variant="secondary" block @click="drawerOpen = false">Tutup Drawer</Button>
            </template>
        </Drawer>

        <CommandPalette v-model:open="commandOpen" :items="commandItems" />

        <MediaLibraryModal
            v-model="mediaSelection"
            :open="mediaModalOpen"
            :assets="sampleMediaAssets"
            :multiple="mediaMultiMode"
            @close="mediaModalOpen = false"
            @confirm="(assets) => { mediaConfirmedNames = assets.map((a) => a.name); toast.success('Aset dipilih', `${assets.length} aset siap digunakan.`); }"
        />

        <CartDrawer
            :open="cartDrawerOpen"
            :items="cartItems"
            :applied-promo="appliedPromo"
            :promo-error="promoError"
            @close="cartDrawerOpen = false"
            @update:quantity="updateCartItemQty"
            @remove-item="removeCartItem"
            @apply-promo="applyPromoCode"
            @remove-promo="appliedPromo = null"
            @checkout="(summary) => { toast.success('Checkout diproses', `Total bayar ${formatRupiah(summary.total)}`); cartDrawerOpen = false; }"
        />

        <BulkActionBar
            :selected-count="bulkDemoSelected.length"
            item-label="transaksi"
            @clear="bulkDemoSelected = []"
        >
            <Button
                size="sm"
                variant="secondary"
                @click="toast.info('Ekspor dimulai', `${bulkDemoSelected.length} transaksi disiapkan.`); bulkDemoSelected = []"
            >
                Ekspor CSV
            </Button>
            <Button
                size="sm"
                variant="primary"
                @click="toast.success('Berhasil ditandai', `${bulkDemoSelected.length} transaksi telah diperiksa.`); bulkDemoSelected = []"
            >
                Tandai Diperiksa
            </Button>
        </BulkActionBar>

        <Toast position="bottom-right" />
    </div>
</template>
