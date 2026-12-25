<script setup lang="ts">
import {
    AlertDialog,
    Badge,
    Button,
    DataTable,
    Input,
    Modal,
    Switch,
    Tabs,
    Tooltip,
    UiSelect,
    type DataTableColumn,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Power, PowerOff, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface CategoryItem {
    id: number;
    name: string;
    type: 'in' | 'out';
    parent_id: number | null;
    keywords: string | null;
    is_active: boolean;
    is_used: boolean;
}

const props = defineProps<{
    categories: CategoryItem[];
}>();

const search = ref('');
const typeFilter = ref<'all' | 'in' | 'out'>('all');
const sortBy = ref<string | null>('name');
const sortDir = ref<'asc' | 'desc'>('asc');

const filterTabs = [
    { key: 'all', label: 'Semua' },
    { key: 'in', label: 'Kas Masuk' },
    { key: 'out', label: 'Kas Keluar' },
];

const columns: DataTableColumn[] = [
    { key: 'name', label: 'Nama Kategori', sortable: true },
    { key: 'type', label: 'Tipe', sortable: true },
    { key: 'keywords', label: 'Kata Kunci OCR' },
    { key: 'is_active', label: 'Status', sortable: true },
    { key: 'actions', label: 'Aksi', align: 'right' },
];

const tableRows = computed(() =>
    props.categories
        .filter((cat) => typeFilter.value === 'all' || cat.type === typeFilter.value) as unknown as Record<string, unknown>[],
);
const asCategory = (row: Record<string, unknown>) => row as unknown as CategoryItem;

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
    keywords: '' as string,
    is_active: true as boolean,
});

function keywordPreview(raw: string | null): { shown: string[]; extra: number } {
    if (!raw || raw.trim() === '') return { shown: [], extra: 0 };
    const list = raw
        .split(',')
        .map((s) => s.trim())
        .filter((s) => s.length > 0);
    return {
        shown: list.slice(0, 3),
        extra: Math.max(0, list.length - 3),
    };
}

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.type = 'out';
    form.keywords = '';
    form.is_active = true;
    showModal.value = true;
}

function openEdit(item: CategoryItem) {
    editing.value = item;
    form.clearErrors();
    form.name = item.name;
    form.type = item.type;
    form.parent_id = item.parent_id;
    form.keywords = item.keywords ?? '';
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

function toggleActive(item: CategoryItem) {
    router.patch(route('settings.categories.toggle-active', { category: item.id }), {}, { preserveScroll: true });
}

function confirmDestroy() {
    if (!deletingItem.value) return;
    const id = deletingItem.value.id;
    deletingItem.value = null;
    router.delete(route('settings.categories.destroy', { category: id }), { preserveScroll: true });
}
</script>

<template>
    <Head title="Kategori · Data Master" />

    <AppLayout
        title="Kategori"
        icon="empty-folder"
        :breadcrumbs="[{ label: 'Data Master' }, { label: 'Kategori' }]"
    >
        <div class="p-4 md:p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-base font-semibold">Kategori Transaksi</h1>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">
                        Kategori yang sudah terpakai tidak dapat dihapus, hanya dapat dinonaktifkan.
                    </p>
                </div>
                <Button variant="primary" size="sm" @click="openCreate">
                    <template #icon-left>
                        <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    Tambah Kategori
                </Button>
            </div>

            <Tabs
                :model-value="typeFilter"
                variant="pills"
                :items="filterTabs"
                @update:model-value="(val) => (typeFilter = val as 'all' | 'in' | 'out')"
            />

            <DataTable
                v-model:search="search"
                v-model:sort-by="sortBy"
                v-model:sort-dir="sortDir"
                :columns="columns"
                :rows="tableRows"
                row-key="id"
                client-side
                :page-size="10"
                searchable
                search-placeholder="Cari kategori..."
                empty-title="Belum ada kategori"
                empty-description="Tambahkan kategori kas masuk atau kas keluar."
            >
                <template #cell-name="{ row }">
                    <span class="font-medium">{{ asCategory(row).name }}</span>
                </template>

                <template #cell-type="{ row }">
                    <span class="inline-flex items-center gap-1.5 text-[12px] font-medium whitespace-nowrap" :class="asCategory(row).type === 'in' ? 'text-[var(--in-fg)]' : 'text-[var(--out-fg)]'">
                        <span class="w-1.5 h-1.5 rounded-full shrink-0" :class="asCategory(row).type === 'in' ? 'bg-emerald-500' : 'bg-rose-500'" aria-hidden="true" />
                        <span>{{ asCategory(row).type === 'in' ? 'Kas Masuk' : 'Kas Keluar' }}</span>
                    </span>
                </template>

                <template #cell-keywords="{ row }">
                    <span
                        v-if="keywordPreview(asCategory(row).keywords).shown.length > 0"
                        class="text-[12px] text-[var(--text-secondary)]"
                    >
                        {{ keywordPreview(asCategory(row).keywords).shown.join(', ') }}<span
                            v-if="keywordPreview(asCategory(row).keywords).extra > 0"
                            class="text-[var(--text-muted)] font-sans tabular-nums"
                        >, +{{ keywordPreview(asCategory(row).keywords).extra }}</span>
                    </span>
                    <span v-else class="text-[var(--text-muted)]">-</span>
                </template>

                <template #cell-is_active="{ row }">
                    <Badge v-if="!asCategory(row).is_active" variant="neutral" size="sm" dot>
                        Nonaktif
                    </Badge>
                    <span v-else class="inline-flex items-center gap-1.5 text-[12px] text-[var(--text-secondary)]">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0" aria-hidden="true" />
                        <span>Aktif</span>
                    </span>
                </template>

                <template #cell-actions="{ row }">
                    <div class="inline-flex items-center justify-end gap-1 whitespace-nowrap">
                        <Tooltip text="Ubah kategori">
                            <Button size="icon" variant="ghost" class="!h-7 !w-7" aria-label="Ubah kategori" @click="openEdit(asCategory(row))">
                                <Pencil class="w-3.5 h-3.5" aria-hidden="true" />
                            </Button>
                        </Tooltip>
                        <Tooltip :text="asCategory(row).is_active ? 'Nonaktifkan kategori' : 'Aktifkan kategori'">
                            <Button
                                size="icon"
                                variant="ghost"
                                class="!h-7 !w-7"
                                :class="asCategory(row).is_active ? 'text-[var(--warn-fg)] hover:bg-[var(--warn-bg)]' : 'text-[var(--in-fg)] hover:bg-[var(--in-bg)]'"
                                :aria-label="asCategory(row).is_active ? 'Nonaktifkan kategori' : 'Aktifkan kategori'"
                                @click="toggleActive(asCategory(row))"
                            >
                                <PowerOff v-if="asCategory(row).is_active" class="w-3.5 h-3.5" aria-hidden="true" />
                                <Power v-else class="w-3.5 h-3.5" aria-hidden="true" />
                            </Button>
                        </Tooltip>
                        <Tooltip v-if="!asCategory(row).is_used" text="Hapus kategori">
                            <Button
                                size="icon"
                                variant="ghost"
                                class="!h-7 !w-7 text-[var(--danger-fg)] hover:bg-[var(--danger-bg)]"
                                aria-label="Hapus kategori"
                                @click="deletingItem = asCategory(row)"
                            >
                                <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
                            </Button>
                        </Tooltip>
                        <Tooltip v-else text="Sudah dipakai transaksi — cukup nonaktifkan">
                            <Button
                                size="icon"
                                variant="ghost"
                                class="!h-7 !w-7 opacity-40"
                                disabled
                                aria-label="Kategori tidak dapat dihapus karena sudah dipakai transaksi"
                            >
                                <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
                            </Button>
                        </Tooltip>
                    </div>
                </template>
            </DataTable>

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
                    <Input
                        id="cat-keywords"
                        v-model="form.keywords"
                        label="Kata Kunci Saran OCR (Opsional)"
                        :maxlength="500"
                        placeholder="atk, kertas, hvs, spidol"
                        hint="Pisahkan dengan koma. Digunakan untuk menyarankan kategori otomatis saat memeriksa hasil pindai kuitansi."
                        :error="form.errors.keywords"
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
    </AppLayout>
</template>
