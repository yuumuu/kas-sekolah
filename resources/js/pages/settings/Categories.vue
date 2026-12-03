<script setup lang="ts">
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface CategoryItem {
    id: number;
    name: string;
    type: 'in' | 'out';
    parent_id: number | null;
    is_active: boolean;
    is_used: boolean;
}

defineProps<{
    categories: CategoryItem[];
}>();

const showModal = ref(false);
const editing = ref<CategoryItem | null>(null);

const form = useForm({
    name: '',
    type: 'out' as 'in' | 'out',
    parent_id: null as number | null,
    is_active: true as boolean,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.type = 'out';
    form.is_active = true;
    showModal.value = true;
}

function openEdit(item: CategoryItem) {
    editing.value = item;
    form.name = item.name;
    form.type = item.type;
    form.parent_id = item.parent_id;
    form.is_active = item.is_active;
    showModal.value = true;
}

function submit() {
    if (editing.value) {
        form.put(route('settings.categories.update', { category: editing.value.id }), {
            onSuccess: () => {
                showModal.value = false;
            },
        });
    } else {
        form.post(route('settings.categories.store'), {
            onSuccess: () => {
                showModal.value = false;
                form.reset();
            },
        });
    }
}

function destroyItem(item: CategoryItem) {
    if (!confirm(`Hapus kategori "${item.name}"?`)) return;
    router.delete(route('settings.categories.destroy', { category: item.id }), { preserveScroll: true });
}
</script>

<template>
    <Head title="Kategori — Pengaturan" />

    <SettingsLayout title="Pengaturan · Kategori" active-tab="categories">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold">Kategori Transaksi (FR-MST-02)</h2>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">
                        Kategori yang sudah terpakai tidak dapat dihapus, hanya dapat dinonaktifkan (BR-07).
                    </p>
                </div>
                <button type="button" class="attio-btn-primary" @click="openCreate">+ Tambah Kategori</button>
            </div>

            <div class="border border-[var(--border-default)] rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="attio-grid">
                        <thead>
                            <tr>
                                <th>Nama Kategori</th>
                                <th>Tipe</th>
                                <th>Status</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="cat in categories" :key="cat.id">
                                <td class="font-medium">{{ cat.name }}</td>
                                <td>
                                    <span
                                        class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11.5px] font-medium"
                                        :class="cat.type === 'in'
                                            ? 'border-[var(--in-border)] bg-[var(--in-bg)] text-[var(--in-fg)]'
                                            : 'border-[var(--out-border)] bg-[var(--out-bg)] text-[var(--out-fg)]'"
                                    >
                                        {{ cat.type === 'in' ? 'Kas Masuk' : 'Kas Keluar' }}
                                    </span>
                                </td>
                                <td>
                                    <span
                                        class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11.5px] font-medium"
                                        :class="cat.is_active
                                            ? 'border-[var(--in-border)] bg-[var(--in-bg)] text-[var(--in-fg)]'
                                            : 'border-[var(--border-default)] bg-[var(--bg-subtle)] text-[var(--text-muted)]'"
                                    >
                                        {{ cat.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-right whitespace-nowrap space-x-1.5">
                                    <button type="button" class="attio-btn-secondary min-h-[28px] py-0.5 px-2.5 text-[12px]" @click="openEdit(cat)">Ubah</button>
                                    <button
                                        v-if="!cat.is_used"
                                        type="button"
                                        class="attio-btn-secondary min-h-[28px] py-0.5 px-2.5 text-[12px] text-[var(--danger-fg)]"
                                        @click="destroyItem(cat)"
                                    >
                                        Hapus
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" role="dialog" aria-modal="true">
                <form @submit.prevent="submit" class="w-full max-w-md rounded-xl border border-[var(--border-default)] bg-[var(--bg-surface)] p-5 space-y-4 shadow-xl">
                    <h3 class="text-base font-semibold">{{ editing ? 'Ubah Kategori' : 'Tambah Kategori' }}</h3>
                    <div>
                        <label for="cat-name" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Nama Kategori *</label>
                        <input id="cat-name" v-model="form.name" type="text" required class="attio-input" />
                        <p v-if="form.errors.name" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label for="cat-type" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Tipe *</label>
                        <select id="cat-type" v-model="form.type" :disabled="editing?.is_used" class="attio-input">
                            <option value="in">Kas Masuk</option>
                            <option value="out">Kas Keluar</option>
                        </select>
                        <p v-if="form.errors.type" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.type }}</p>
                    </div>
                    <label class="flex items-center gap-2 text-[13px] cursor-pointer">
                        <input v-model="form.is_active" type="checkbox" class="accent-[#266df0]" />
                        <span>Kategori aktif</span>
                    </label>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="attio-btn-secondary" @click="showModal = false">Batal</button>
                        <button type="submit" :disabled="form.processing" class="attio-btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </SettingsLayout>
</template>
