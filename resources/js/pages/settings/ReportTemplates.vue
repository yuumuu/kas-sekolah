<script setup lang="ts">
import {
    AlertDialog,
    Badge,
    Button,
    Card,
    Checkbox,
    Input,
    Modal,
    Switch,
    Textarea,
    Tooltip,
    UiSelect,
} from '@/components/ui/kit';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Copy, Pencil, Plus, Star, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

interface TemplateConfig {
    title: string;
    subtitle: string;
    show_header: boolean;
    header_align: 'left' | 'center';
    header_text: string;
    show_logo: boolean;
    show_opening_balance: boolean;
    show_transactions: boolean;
    show_void_transactions: boolean;
    show_category_recap: boolean;
    show_account_recap: boolean;
    show_fund_source_recap: boolean;
    show_attachment_list: boolean;
    show_attachment_images: boolean;
    show_footer: boolean;
    show_page_numbers: boolean;
    page_number_position: 'left' | 'center' | 'right';
    show_print_timestamp: boolean;
    watermark_enabled: boolean;
    watermark_text: string;
    watermark_opacity: number;
    left_signer_label: string;
    left_signer_name: string;
    right_signer_label: string;
    right_signer_name: string;
    footer_note: string;
}

interface TemplateItem {
    id: number;
    name: string;
    is_default: boolean;
    config: TemplateConfig;
    updated_at: string | null;
}

const props = defineProps<{
    templates: TemplateItem[];
    defaultConfig: TemplateConfig;
}>();

const showModal = ref(false);
const editing = ref<TemplateItem | null>(null);
const deletingItem = ref<TemplateItem | null>(null);

const form = useForm({
    name: '',
    is_default: false as boolean,
    config: { ...props.defaultConfig },
});

type ToggleKey =
    | 'show_opening_balance'
    | 'show_transactions'
    | 'show_void_transactions'
    | 'show_category_recap'
    | 'show_account_recap'
    | 'show_fund_source_recap'
    | 'show_attachment_list'
    | 'show_attachment_images';

const toggleItems: Array<{ key: ToggleKey; label: string }> = [
    { key: 'show_opening_balance', label: 'Tampilkan baris saldo awal' },
    { key: 'show_transactions', label: 'Tampilkan tabel rincian transaksi' },
    { key: 'show_void_transactions', label: 'Tampilkan transaksi dibatalkan (dicoret)' },
    { key: 'show_category_recap', label: 'Tampilkan rekap per kategori' },
    { key: 'show_account_recap', label: 'Tampilkan rekap per akun' },
    { key: 'show_fund_source_recap', label: 'Tampilkan rekap arus per sumber dana' },
    { key: 'show_attachment_list', label: 'Tampilkan daftar nomor bukti & lampiran' },
    { key: 'show_attachment_images', label: 'Sertakan halaman lampiran foto bukti' },
];

const headerAlignOptions = [
    { value: 'left', label: 'Rata Kiri' },
    { value: 'center', label: 'Rata Tengah' },
];

const pageNumPosOptions = [
    { value: 'left', label: 'Kiri Bawah' },
    { value: 'center', label: 'Tengah Bawah' },
    { value: 'right', label: 'Kanan Bawah' },
];

function openCreate() {
    editing.value = null;
    form.name = '';
    form.is_default = false;
    form.config = { ...props.defaultConfig };
    form.clearErrors();
    showModal.value = true;
}

function openEdit(item: TemplateItem) {
    editing.value = item;
    form.name = item.name;
    form.is_default = item.is_default;
    form.config = { ...props.defaultConfig, ...item.config };
    form.clearErrors();
    showModal.value = true;
}

function submit() {
    if (editing.value) {
        form.put(route('settings.templates.update', { reportTemplate: editing.value.id }), {
            onSuccess: () => {
                showModal.value = false;
            },
        });
    } else {
        form.post(route('settings.templates.store'), {
            onSuccess: () => {
                showModal.value = false;
            },
        });
    }
}

function duplicateItem(item: TemplateItem) {
    router.post(route('settings.templates.duplicate', { reportTemplate: item.id }), {}, { preserveScroll: true });
}

function setDefaultItem(item: TemplateItem) {
    router.patch(route('settings.templates.set-default', { reportTemplate: item.id }), {}, { preserveScroll: true });
}

function confirmDestroy() {
    if (!deletingItem.value) return;
    const id = deletingItem.value.id;
    deletingItem.value = null;
    router.delete(route('settings.templates.destroy', { reportTemplate: id }), { preserveScroll: true });
}
</script>

<template>
    <Head title="Template Laporan · Pengaturan" />

    <SettingsLayout title="Pengaturan · Template Laporan" active-tab="templates">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold">Template Laporan Bulanan</h2>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">
                        Atur kop (header), kaki halaman (footer), nomor halaman, watermark, dan lampiran foto seperti pengolah dokumen.
                    </p>
                </div>
                <Button variant="primary" size="sm" @click="openCreate">
                    <template #icon-left>
                        <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    Tambah Template
                </Button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <Card
                    v-for="item in templates"
                    :key="item.id"
                    variant="bordered"
                    padding="md"
                    class="flex flex-col"
                >
                    <div class="space-y-2.5">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h3 class="text-[14px] font-semibold truncate">{{ item.name }}</h3>
                                <Badge v-if="item.is_default" variant="success" size="sm">Utama</Badge>
                            </div>
                            <p class="text-[12px] text-[var(--text-secondary)] mt-0.5 truncate">{{ item.config.title }}</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-[11.5px] text-[var(--text-muted)]">
                            <span class="truncate">
                                Bagian:
                                {{
                                    [
                                        item.config.show_transactions ? 'Rincian' : null,
                                        item.config.show_category_recap ? 'Kategori' : null,
                                        item.config.show_account_recap ? 'Akun' : null,
                                        item.config.show_fund_source_recap ? 'Sumber Dana' : null,
                                        item.config.show_attachment_list ? 'Daftar Bukti' : null,
                                        item.config.show_attachment_images ? 'Foto Bukti' : null,
                                    ].filter(Boolean).join(' · ') || 'Ringkasan saja'
                                }}
                            </span>
                            <Badge v-if="item.config.show_void_transactions" variant="warning" size="sm">Termasuk Batal</Badge>
                            <Badge v-if="item.config.watermark_enabled && item.config.watermark_text" variant="neutral" size="sm">
                                Watermark
                            </Badge>
                        </div>
                    </div>

                    <template #footer>
                        <div class="flex items-center justify-end gap-1">
                            <Tooltip v-if="!item.is_default" text="Jadikan template utama">
                                <Button size="icon" variant="ghost" class="!h-7 !w-7" aria-label="Jadikan template utama" @click="setDefaultItem(item)">
                                    <Star class="w-3.5 h-3.5" aria-hidden="true" />
                                </Button>
                            </Tooltip>
                            <Tooltip text="Duplikat template">
                                <Button size="icon" variant="ghost" class="!h-7 !w-7" aria-label="Duplikat template" @click="duplicateItem(item)">
                                    <Copy class="w-3.5 h-3.5" aria-hidden="true" />
                                </Button>
                            </Tooltip>
                            <Tooltip text="Ubah template">
                                <Button size="icon" variant="ghost" class="!h-7 !w-7" aria-label="Ubah template" @click="openEdit(item)">
                                    <Pencil class="w-3.5 h-3.5" aria-hidden="true" />
                                </Button>
                            </Tooltip>
                            <Tooltip v-if="!item.is_default && templates.length > 1" text="Hapus template">
                                <Button size="icon" variant="ghost" class="!h-7 !w-7 text-[var(--danger-fg)] hover:bg-[var(--danger-bg)]" aria-label="Hapus template" @click="deletingItem = item">
                                    <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
                                </Button>
                            </Tooltip>
                        </div>
                    </template>
                </Card>
            </div>

            <!-- Modal CRUD Template ala Google Docs -->
            <Modal
                :open="showModal"
                :title="editing ? 'Ubah Template Laporan' : 'Tambah Template Laporan'"
                size="lg"
                @close="showModal = false"
            >
                <form id="report-template-form" class="space-y-4 max-h-[70vh] overflow-y-auto pr-1" @submit.prevent="submit">
                    <!-- 1. Judul & Bagian Isi -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <Input
                            id="tpl-name"
                            v-model="form.name"
                            label="Nama Preset Template"
                            required
                            placeholder="Misal: Laporan Komite"
                            :error="form.errors.name"
                        />
                        <Input
                            id="tpl-title"
                            v-model="form.config.title"
                            label="Judul Dokumen"
                            required
                        />
                    </div>

                    <Input
                        id="tpl-subtitle"
                        v-model="form.config.subtitle"
                        label="Subjudul Dokumen"
                    />

                    <div class="border border-[var(--border-default)] rounded-[var(--radius-md)] p-3 bg-[var(--bg-sidebar)] space-y-2.5">
                        <div class="text-[12px] font-semibold text-[var(--text-primary)]">Bagian yang Ditampilkan</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <Checkbox
                                v-for="opt in toggleItems"
                                :key="opt.key"
                                v-model="form.config[opt.key]"
                                :label="opt.label"
                            />
                        </div>
                    </div>

                    <!-- 2. Header / Kop Dokumen -->
                    <div class="border border-[var(--border-default)] rounded-[var(--radius-md)] p-3 bg-[var(--bg-surface)] space-y-3">
                        <div class="text-[12px] font-semibold text-[var(--text-primary)]">Header / Kop Sekolah</div>
                        <div class="flex flex-wrap gap-4">
                            <Switch id="tpl-show-header" v-model="form.config.show_header" label="Tampilkan kop dokumen" />
                            <Checkbox v-if="form.config.show_header" v-model="form.config.show_logo" label="Tampilkan logo sekolah" />
                        </div>
                        <div v-if="form.config.show_header" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <UiSelect
                                id="tpl-header-align"
                                v-model="form.config.header_align"
                                :options="headerAlignOptions"
                                label="Perataan Kop"
                            />
                            <div class="sm:col-span-2">
                                <Input
                                    id="tpl-header-text"
                                    v-model="form.config.header_text"
                                    label="Teks Tambahan Kop (Opsional)"
                                    placeholder="Misal: NPSN 20401234 · Telp. (0274) 555-123"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- 3. Footer & Nomor Halaman -->
                    <div class="border border-[var(--border-default)] rounded-[var(--radius-md)] p-3 bg-[var(--bg-surface)] space-y-3">
                        <div class="text-[12px] font-semibold text-[var(--text-primary)]">Footer &amp; Nomor Halaman</div>
                        <div class="flex flex-wrap gap-4">
                            <Switch id="tpl-show-footer" v-model="form.config.show_footer" label="Tampilkan footer" />
                            <Checkbox v-if="form.config.show_footer" v-model="form.config.show_page_numbers" label="Tampilkan nomor halaman (Hal. X dari Y)" />
                            <Checkbox v-if="form.config.show_footer" v-model="form.config.show_print_timestamp" label="Tampilkan waktu cetak" />
                        </div>
                        <div v-if="form.config.show_footer" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <UiSelect
                                v-if="form.config.show_page_numbers"
                                id="tpl-page-pos"
                                v-model="form.config.page_number_position"
                                :options="pageNumPosOptions"
                                label="Posisi Nomor Halaman"
                            />
                            <div :class="form.config.show_page_numbers ? 'sm:col-span-2' : 'sm:col-span-3'">
                                <Input
                                    id="tpl-footer"
                                    v-model="form.config.footer_note"
                                    label="Catatan Kaki (Footer)"
                                    placeholder="Misal: Arsip resmi Bendahara Sekolah"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- 4. Watermark / Tanda Air -->
                    <div class="border border-[var(--border-default)] rounded-[var(--radius-md)] p-3 bg-[var(--bg-surface)] space-y-3">
                        <div class="text-[12px] font-semibold text-[var(--text-primary)]">Watermark / Tanda Air</div>
                        <Switch id="tpl-watermark" v-model="form.config.watermark_enabled" label="Tampilkan watermark diagonal di setiap halaman" />
                        <div v-if="form.config.watermark_enabled" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2">
                                <Input
                                    id="tpl-watermark-text"
                                    v-model="form.config.watermark_text"
                                    label="Teks Watermark"
                                    :maxlength="60"
                                    placeholder="Misal: DRAF, RAHASIA, atau ARSIP SEKOLAH"
                                />
                            </div>
                            <Input
                                id="tpl-watermark-opacity"
                                :model-value="String(form.config.watermark_opacity)"
                                type="number"
                                label="Ketebalan (%)"
                                hint="5 sampai 30"
                                tabular-nums
                                @update:model-value="(val) => (form.config.watermark_opacity = Math.min(30, Math.max(5, Number(val) || 10)))"
                            />
                        </div>
                    </div>

                    <!-- 5. Blok Tanda Tangan -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <Textarea
                            id="tpl-left-label"
                            v-model="form.config.left_signer_label"
                            label="Label Tanda Tangan Kiri"
                            :rows="2"
                            auto-resize
                        />
                        <Textarea
                            id="tpl-right-label"
                            v-model="form.config.right_signer_label"
                            label="Label Tanda Tangan Kanan"
                            :rows="2"
                            auto-resize
                        />
                        <Input
                            id="tpl-left-name"
                            v-model="form.config.left_signer_name"
                            label="Nama Kiri (kosongkan = profil sekolah)"
                        />
                        <Input
                            id="tpl-right-name"
                            v-model="form.config.right_signer_name"
                            label="Nama Kanan (kosongkan = profil sekolah)"
                        />
                    </div>

                    <div class="space-y-1">
                        <Switch id="tpl-default" v-model="form.is_default" label="Jadikan template utama" />
                        <p v-if="form.errors.is_default" role="alert" class="text-[12px] text-[var(--danger-fg)]">{{ form.errors.is_default }}</p>
                    </div>
                </form>

                <template #footer>
                    <Button variant="secondary" @click="showModal = false">Batal</Button>
                    <Button type="submit" form="report-template-form" variant="primary" :loading="form.processing">Simpan</Button>
                </template>
            </Modal>

            <AlertDialog
                :open="deletingItem !== null"
                title="Hapus Template Laporan?"
                :description="deletingItem ? `Template &quot;${deletingItem.name}&quot; akan dihapus permanen.` : ''"
                confirm-label="Ya, Hapus"
                @cancel="deletingItem = null"
                @confirm="confirmDestroy"
            />
        </div>
    </SettingsLayout>
</template>
