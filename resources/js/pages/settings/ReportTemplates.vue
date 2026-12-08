<script setup lang="ts">
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface TemplateConfig {
    title: string;
    subtitle: string;
    show_logo: boolean;
    show_opening_balance: boolean;
    show_transactions: boolean;
    show_void_transactions: boolean;
    show_category_recap: boolean;
    show_account_recap: boolean;
    show_fund_source_recap: boolean;
    show_attachment_list: boolean;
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

const form = useForm({
    name: '',
    is_default: false as boolean,
    config: { ...props.defaultConfig },
});

const toggleItems: Array<{ key: keyof TemplateConfig; label: string }> = [
    { key: 'show_logo', label: 'Tampilkan logo sekolah' },
    { key: 'show_opening_balance', label: 'Tampilkan baris saldo awal' },
    { key: 'show_transactions', label: 'Tampilkan tabel rincian transaksi' },
    { key: 'show_void_transactions', label: 'Tampilkan transaksi batal (void) dicoret' },
    { key: 'show_category_recap', label: 'Tampilkan rekap per kategori' },
    { key: 'show_account_recap', label: 'Tampilkan rekap per akun' },
    { key: 'show_fund_source_recap', label: 'Tampilkan rekap arus per sumber dana (BR-10)' },
    { key: 'show_attachment_list', label: 'Tampilkan daftar nomor bukti & lampiran' },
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

function destroyItem(item: TemplateItem) {
    if (!confirm(`Hapus template "${item.name}"?`)) return;
    router.delete(route('settings.templates.destroy', { reportTemplate: item.id }), { preserveScroll: true });
}
</script>

<template>
    <Head title="Template Laporan — Pengaturan" />

    <SettingsLayout title="Pengaturan · Template Laporan" active-tab="templates">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold">Template Laporan Bulanan (FR-MST-06)</h2>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">
                        Template hanya mengatur tampilan dan susunan bagian laporan; angka selalu dihitung dari data transaksi (BR-11).
                    </p>
                </div>
                <button type="button" class="attio-btn-primary" @click="openCreate">+ Tambah Template</button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <article
                    v-for="item in templates"
                    :key="item.id"
                    class="border border-[var(--border-default)] rounded-xl bg-[var(--bg-surface)] p-4 flex flex-col gap-3"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h3 class="text-[14px] font-semibold truncate">{{ item.name }}</h3>
                                <span
                                    v-if="item.is_default"
                                    class="inline-flex items-center rounded-md border border-[var(--in-border)] bg-[var(--in-bg)] px-2 py-0.5 text-[11px] font-semibold text-[var(--in-fg)]"
                                >
                                    Default
                                </span>
                            </div>
                            <p class="text-[12px] text-[var(--text-secondary)] mt-0.5 truncate">{{ item.config.title }}</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-1.5 text-[11px] text-[var(--text-secondary)]">
                        <span v-if="item.config.show_transactions" class="px-2 py-0.5 rounded bg-[var(--bg-subtle)] border border-[var(--border-default)]">Rincian</span>
                        <span v-if="item.config.show_category_recap" class="px-2 py-0.5 rounded bg-[var(--bg-subtle)] border border-[var(--border-default)]">Kategori</span>
                        <span v-if="item.config.show_account_recap" class="px-2 py-0.5 rounded bg-[var(--bg-subtle)] border border-[var(--border-default)]">Akun</span>
                        <span v-if="item.config.show_fund_source_recap" class="px-2 py-0.5 rounded bg-[var(--bg-subtle)] border border-[var(--border-default)]">Sumber Dana</span>
                        <span v-if="item.config.show_attachment_list" class="px-2 py-0.5 rounded bg-[var(--bg-subtle)] border border-[var(--border-default)]">Daftar Bukti</span>
                        <span v-if="item.config.show_void_transactions" class="px-2 py-0.5 rounded bg-[var(--warn-bg)] border border-[var(--warn-border)] text-[var(--warn-fg)]">Termasuk Void</span>
                    </div>

                    <div class="mt-auto pt-2 border-t border-[var(--border-subtle)] flex flex-wrap items-center justify-end gap-1.5">
                        <button
                            v-if="!item.is_default"
                            type="button"
                            class="attio-btn-secondary min-h-[28px] py-0.5 px-2.5 text-[12px]"
                            @click="setDefaultItem(item)"
                        >
                            Jadikan Default
                        </button>
                        <button type="button" class="attio-btn-secondary min-h-[28px] py-0.5 px-2.5 text-[12px]" @click="duplicateItem(item)">Duplikat</button>
                        <button type="button" class="attio-btn-secondary min-h-[28px] py-0.5 px-2.5 text-[12px]" @click="openEdit(item)">Ubah</button>
                        <button
                            v-if="!item.is_default && templates.length > 1"
                            type="button"
                            class="attio-btn-secondary min-h-[28px] py-0.5 px-2.5 text-[12px] text-[var(--danger-fg)]"
                            @click="destroyItem(item)"
                        >
                            Hapus
                        </button>
                    </div>
                </article>
            </div>

            <!-- Modal CRUD Template -->
            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4 overflow-y-auto" role="dialog" aria-modal="true">
                <form class="w-full max-w-2xl my-8 rounded-xl border border-[var(--border-default)] bg-[var(--bg-surface)] p-5 space-y-4 shadow-xl" @submit.prevent="submit">
                    <h3 class="text-base font-semibold">{{ editing ? 'Ubah Template Laporan' : 'Tambah Template Laporan' }}</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="tpl-name" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Nama Preset Template *</label>
                            <input id="tpl-name" v-model="form.name" type="text" required class="attio-input" placeholder="Misal: Laporan Komite" />
                            <p v-if="form.errors.name" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.name }}</p>
                        </div>
                        <div>
                            <label for="tpl-title" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Judul Dokumen *</label>
                            <input id="tpl-title" v-model="form.config.title" type="text" required class="attio-input" />
                        </div>
                    </div>

                    <div>
                        <label for="tpl-subtitle" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Subjudul Dokumen</label>
                        <input id="tpl-subtitle" v-model="form.config.subtitle" type="text" class="attio-input" />
                    </div>

                    <div class="border border-[var(--border-default)] rounded-lg p-3 bg-[var(--bg-sidebar)] space-y-2">
                        <div class="text-[12px] font-semibold">Bagian yang Ditampilkan</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-[12.5px]">
                            <label v-for="opt in toggleItems" :key="opt.key" class="flex items-center gap-2 cursor-pointer">
                                <input v-model="form.config[opt.key]" type="checkbox" class="accent-[#266df0]" />
                                <span>{{ opt.label }}</span>
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="tpl-left-label" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Label Tanda Tangan Kiri</label>
                            <textarea id="tpl-left-label" v-model="form.config.left_signer_label" rows="2" class="attio-input" />
                        </div>
                        <div>
                            <label for="tpl-right-label" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Label Tanda Tangan Kanan</label>
                            <textarea id="tpl-right-label" v-model="form.config.right_signer_label" rows="2" class="attio-input" />
                        </div>
                        <div>
                            <label for="tpl-left-name" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Nama Kiri (kosongkan = profil sekolah)</label>
                            <input id="tpl-left-name" v-model="form.config.left_signer_name" type="text" class="attio-input" />
                        </div>
                        <div>
                            <label for="tpl-right-name" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Nama Kanan (kosongkan = profil sekolah)</label>
                            <input id="tpl-right-name" v-model="form.config.right_signer_name" type="text" class="attio-input" />
                        </div>
                    </div>

                    <div>
                        <label for="tpl-footer" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Catatan Kaki (Footer)</label>
                        <input id="tpl-footer" v-model="form.config.footer_note" type="text" class="attio-input" placeholder="Opsional" />
                    </div>

                    <label class="flex items-center gap-2 text-[13px] cursor-pointer">
                        <input v-model="form.is_default" type="checkbox" class="accent-[#266df0]" />
                        <span>Jadikan template default</span>
                    </label>
                    <p v-if="form.errors.is_default" class="text-[12px] text-[var(--danger-fg)]">{{ form.errors.is_default }}</p>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="attio-btn-secondary" @click="showModal = false">Batal</button>
                        <button type="submit" :disabled="form.processing" class="attio-btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </SettingsLayout>
</template>
