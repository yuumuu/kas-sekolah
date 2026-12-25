<script setup lang="ts">
import {
    AlertDialog,
    Badge,
    Button,
    DataTable,
    Input,
    Modal,
    Switch,
    Tooltip,
    type DataTableColumn,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Power, PowerOff, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface FundSourceItem {
    id: number;
    name: string;
    is_active: boolean;
    is_used: boolean;
}

const props = defineProps<{
    fundSources: FundSourceItem[];
}>();

const search = ref('');
const sortBy = ref<string | null>('name');
const sortDir = ref<'asc' | 'desc'>('asc');

const columns: DataTableColumn[] = [
    { key: 'name', label: 'Nama Sumber Dana', sortable: true },
    { key: 'is_active', label: 'Status', sortable: true },
    { key: 'actions', label: 'Aksi', align: 'right' },
];

const tableRows = computed(() => props.fundSources as unknown as Record<string, unknown>[]);
const asFundSource = (row: Record<string, unknown>) => row as unknown as FundSourceItem;

const showModal = ref(false);
const editing = ref<FundSourceItem | null>(null);
const deletingItem = ref<FundSourceItem | null>(null);

const form = useForm({
    name: '',
    is_active: true as boolean,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.is_active = true;
    showModal.value = true;
}

function openEdit(item: FundSourceItem) {
    editing.value = item;
    form.clearErrors();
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

function toggleActive(item: FundSourceItem) {
    router.patch(route('settings.fund-sources.toggle-active', { fundSource: item.id }), {}, { preserveScroll: true });
}

function confirmDestroy() {
    if (!deletingItem.value) return;
    const id = deletingItem.value.id;
    deletingItem.value = null;
    router.delete(route('settings.fund-sources.destroy', { fundSource: id }), { preserveScroll: true });
}
</script>

<template>
    <Head title="Sumber Dana · Data Master" />

    <AppLayout
        title="Sumber Dana"
        icon="safe"
        :breadcrumbs="[{ label: 'Data Master' }, { label: 'Sumber Dana' }]"
    >
        <div class="p-4 md:p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-base font-semibold">Sumber Dana</h1>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">
                        Wajib dipilih di setiap transaksi untuk rekap arus masuk dan keluar. Sumber dana yang sudah terpakai hanya dapat dinonaktifkan.
                    </p>
                </div>
                <Button variant="primary" size="sm" @click="openCreate">
                    <template #icon-left>
                        <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    Tambah Sumber Dana
                </Button>
            </div>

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
                search-placeholder="Cari sumber dana..."
                empty-title="Belum ada sumber dana"
                empty-description="Tambahkan sumber dana seperti BOS, SPP, Komite, atau Donasi."
            >
                <template #cell-name="{ row }">
                    <span class="font-medium">{{ asFundSource(row).name }}</span>
                </template>

                <template #cell-is_active="{ row }">
                    <Badge v-if="!asFundSource(row).is_active" variant="neutral" size="sm" dot>
                        Nonaktif
                    </Badge>
                    <span v-else class="inline-flex items-center gap-1.5 text-[12px] text-[var(--text-secondary)]">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0" aria-hidden="true" />
                        <span>Aktif</span>
                    </span>
                </template>

                <template #cell-actions="{ row }">
                    <div class="inline-flex items-center justify-end gap-1 whitespace-nowrap">
                        <Tooltip text="Ubah sumber dana">
                            <Button size="icon" variant="ghost" class="!h-7 !w-7" aria-label="Ubah sumber dana" @click="openEdit(asFundSource(row))">
                                <Pencil class="w-3.5 h-3.5" aria-hidden="true" />
                            </Button>
                        </Tooltip>
                        <Tooltip :text="asFundSource(row).is_active ? 'Nonaktifkan sumber dana' : 'Aktifkan sumber dana'">
                            <Button
                                size="icon"
                                variant="ghost"
                                class="!h-7 !w-7"
                                :class="asFundSource(row).is_active ? 'text-[var(--warn-fg)] hover:bg-[var(--warn-bg)]' : 'text-[var(--in-fg)] hover:bg-[var(--in-bg)]'"
                                :aria-label="asFundSource(row).is_active ? 'Nonaktifkan sumber dana' : 'Aktifkan sumber dana'"
                                @click="toggleActive(asFundSource(row))"
                            >
                                <PowerOff v-if="asFundSource(row).is_active" class="w-3.5 h-3.5" aria-hidden="true" />
                                <Power v-else class="w-3.5 h-3.5" aria-hidden="true" />
                            </Button>
                        </Tooltip>
                        <Tooltip v-if="!asFundSource(row).is_used" text="Hapus sumber dana">
                            <Button
                                size="icon"
                                variant="ghost"
                                class="!h-7 !w-7 text-[var(--danger-fg)] hover:bg-[var(--danger-bg)]"
                                aria-label="Hapus sumber dana"
                                @click="deletingItem = asFundSource(row)"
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
                                aria-label="Sumber dana tidak dapat dihapus karena sudah dipakai transaksi"
                            >
                                <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
                            </Button>
                        </Tooltip>
                    </div>
                </template>
            </DataTable>

            <Modal
                :open="showModal"
                :title="editing ? 'Ubah Sumber Dana' : 'Tambah Sumber Dana'"
                size="sm"
                @close="showModal = false"
            >
                <form id="fund-source-form" class="space-y-4" @submit.prevent="submit">
                    <Input
                        id="fs-name"
                        v-model="form.name"
                        label="Nama Sumber Dana"
                        required
                        placeholder="Mis. BOS, SPP, Komite, Donasi"
                        :error="form.errors.name"
                    />
                    <Switch id="fs-active" v-model="form.is_active" label="Sumber dana aktif" />
                </form>

                <template #footer>
                    <Button variant="secondary" @click="showModal = false">Batal</Button>
                    <Button type="submit" form="fund-source-form" variant="primary" :loading="form.processing">Simpan</Button>
                </template>
            </Modal>

            <AlertDialog
                :open="deletingItem !== null"
                title="Hapus Sumber Dana?"
                :description="deletingItem ? `Sumber dana &quot;${deletingItem.name}&quot; akan dihapus permanen.` : ''"
                confirm-label="Ya, Hapus"
                @cancel="deletingItem = null"
                @confirm="confirmDestroy"
            />
        </div>
    </AppLayout>
</template>
