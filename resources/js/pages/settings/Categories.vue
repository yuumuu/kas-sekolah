<script setup lang="ts">
import {
    AlertDialog,
    Badge,
    Button,
    Input,
    Modal,
    Switch,
    UiSelect,
} from '@/components/ui/kit';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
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
const deletingItem = ref<CategoryItem | null>(null);

const typeOptions = [
    { value: 'in', label: 'Kas Masuk' },
    { value: 'out', label: 'Kas Keluar' },
];

const form = useForm({
    name: '',
    type: 'out' as 'in' | 'out',
    parent_id: null as number | null,
    is_active: true as boolean,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.type = 'out';
    form.is_active = true;
    showModal.value = true;
}

function openEdit(item: CategoryItem) {
    editing.value = item;
    form.clearErrors();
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

function confirmDestroy() {
    if (!deletingItem.value) return;
    const id = deletingItem.value.id;
    deletingItem.value = null;
    router.delete(route('settings.categories.destroy', { category: id }), { preserveScroll: true });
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
                <Button variant="primary" size="sm" @click="openCreate">
                    <template #icon-left>
                        <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    Tambah Kategori
                </Button>
            </div>

            <div class="border border-[var(--border-default)] rounded-[var(--radius-lg)] overflow-hidden">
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
                                    <Badge :variant="cat.type === 'in' ? 'success' : 'danger'" size="sm">
                                        {{ cat.type === 'in' ? 'Kas Masuk' : 'Kas Keluar' }}
                                    </Badge>
                                </td>
                                <td>
                                    <Badge :variant="cat.is_active ? 'success' : 'neutral'" size="sm" dot>
                                        {{ cat.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </Badge>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <Button size="xs" variant="secondary" @click="openEdit(cat)">Ubah</Button>
                                        <Button
                                            v-if="!cat.is_used"
                                            size="xs"
                                            variant="danger"
                                            @click="deletingItem = cat"
                                        >
                                            Hapus
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <Modal
                :open="showModal"
                :title="editing ? 'Ubah Kategori' : 'Tambah Kategori'"
                size="sm"
                @close="showModal = false"
            >
                <form id="category-form" class="space-y-4" @submit.prevent="submit">
                    <Input
                        id="cat-name"
                        v-model="form.name"
                        label="Nama Kategori"
                        required
                        :error="form.errors.name"
                    />
                    <UiSelect
                        id="cat-type"
                        :model-value="form.type"
                        :options="typeOptions"
                        label="Tipe"
                        required
                        :disabled="Boolean(editing?.is_used)"
                        :error="form.errors.type"
                        @update:model-value="(val) => (form.type = val as 'in' | 'out')"
                    />
                    <Switch id="cat-active" v-model="form.is_active" label="Kategori aktif" />
                </form>

                <template #footer>
                    <Button variant="secondary" @click="showModal = false">Batal</Button>
                    <Button type="submit" form="category-form" variant="primary" :loading="form.processing">Simpan</Button>
                </template>
            </Modal>

            <AlertDialog
                :open="deletingItem !== null"
                title="Hapus Kategori?"
                :description="deletingItem ? `Kategori &quot;${deletingItem.name}&quot; akan dihapus permanen.` : ''"
                confirm-label="Ya, Hapus"
                @cancel="deletingItem = null"
                @confirm="confirmDestroy"
            />
        </div>
    </SettingsLayout>
</template>
