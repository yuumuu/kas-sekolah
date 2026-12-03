<script setup lang="ts">
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface FundSourceItem {
    id: number;
    name: string;
    is_active: boolean;
    is_used: boolean;
}

defineProps<{
    fundSources: FundSourceItem[];
}>();

const showModal = ref(false);
const editing = ref<FundSourceItem | null>(null);

const form = useForm({
    name: '',
    is_active: true as boolean,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.is_active = true;
    showModal.value = true;
}

function openEdit(item: FundSourceItem) {
    editing.value = item;
    form.name = item.name;
    form.is_active = item.is_active;
    showModal.value = true;
}

function submit() {
    if (editing.value) {
        form.put(route('settings.fund-sources.update', { fundSource: editing.value.id }), {
            onSuccess: () => {
                showModal.value = false;
            },
        });
    } else {
        form.post(route('settings.fund-sources.store'), {
            onSuccess: () => {
                showModal.value = false;
                form.reset();
            },
        });
    }
}

function destroyItem(item: FundSourceItem) {
    if (!confirm(`Hapus sumber dana "${item.name}"?`)) return;
    router.delete(route('settings.fund-sources.destroy', { fundSource: item.id }), { preserveScroll: true });
}
</script>

<template>
    <Head title="Sumber Dana — Pengaturan" />

    <SettingsLayout title="Pengaturan · Sumber Dana" active-tab="fund-sources">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold">Sumber Dana (FR-MST-05)</h2>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">
                        Wajib dipilih di setiap transaksi untuk rekap arus masuk dan keluar (BR-10). Sumber dana terpakai hanya dapat dinonaktifkan (BR-07).
                    </p>
                </div>
                <button type="button" class="attio-btn-primary" @click="openCreate">+ Tambah Sumber Dana</button>
            </div>

            <div class="border border-[var(--border-default)] rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="attio-grid">
                        <thead>
                            <tr>
                                <th>Nama Sumber Dana</th>
                                <th>Status</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="src in fundSources" :key="src.id">
                                <td class="font-medium">{{ src.name }}</td>
                                <td>
                                    <span
                                        class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11.5px] font-medium"
                                        :class="src.is_active
                                            ? 'border-[var(--in-border)] bg-[var(--in-bg)] text-[var(--in-fg)]'
                                            : 'border-[var(--border-default)] bg-[var(--bg-subtle)] text-[var(--text-muted)]'"
                                    >
                                        {{ src.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-right whitespace-nowrap space-x-1.5">
                                    <button type="button" class="attio-btn-secondary min-h-[28px] py-0.5 px-2.5 text-[12px]" @click="openEdit(src)">Ubah</button>
                                    <button
                                        v-if="!src.is_used"
                                        type="button"
                                        class="attio-btn-secondary min-h-[28px] py-0.5 px-2.5 text-[12px] text-[var(--danger-fg)]"
                                        @click="destroyItem(src)"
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
                    <h3 class="text-base font-semibold">{{ editing ? 'Ubah Sumber Dana' : 'Tambah Sumber Dana' }}</h3>
                    <div>
                        <label for="fs-name" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Nama Sumber Dana *</label>
                        <input id="fs-name" v-model="form.name" type="text" required class="attio-input" placeholder="Mis. BOS, SPP, Komite, Donasi" />
                        <p v-if="form.errors.name" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.name }}</p>
                    </div>
                    <label class="flex items-center gap-2 text-[13px] cursor-pointer">
                        <input v-model="form.is_active" type="checkbox" class="accent-[#266df0]" />
                        <span>Sumber dana aktif</span>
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
