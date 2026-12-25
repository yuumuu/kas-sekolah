<script setup lang="ts">
import {
    AccountingNumber,
    AlertDialog,
    Badge,
    Button,
    CurrencyInput,
    DataTable,
    DatePicker,
    Input,
    Modal,
    Switch,
    Tooltip,
    UiAlert,
    UiSelect,
    type DataTableColumn,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDateId } from '@/utils/format';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Lock, Pencil, Plus, Power, PowerOff, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface AccountItem {
    id: number;
    name: string;
    type: 'bank' | 'cash';
    opening_balance: number;
    opening_date: string;
    is_active: boolean;
    is_opening_locked: boolean;
    transactions_count: number;
}

const props = defineProps<{
    accounts: AccountItem[];
}>();

const search = ref('');
const sortBy = ref<string | null>('name');
const sortDir = ref<'asc' | 'desc'>('asc');

const columns: DataTableColumn[] = [
    { key: 'name', label: 'Nama Akun', sortable: true },
    { key: 'type', label: 'Tipe', sortable: true },
    { key: 'opening_date', label: 'Tanggal Saldo Awal', sortable: true },
    { key: 'opening_balance', label: 'Saldo Awal', sortable: true, align: 'right' },
    { key: 'is_active', label: 'Status', sortable: true },
    { key: 'actions', label: 'Aksi', align: 'right' },
];

const tableRows = computed(() => props.accounts as unknown as Record<string, unknown>[]);
const asAccount = (row: Record<string, unknown>) => row as unknown as AccountItem;

const showModal = ref(false);
const editing = ref<AccountItem | null>(null);
const deletingItem = ref<AccountItem | null>(null);

const typeOptions = [
    { value: 'bank', label: 'Rekening Bank' },
    { value: 'cash', label: 'Kas Tunai' },
];

const form = useForm({
    name: '',
    type: 'bank' as 'bank' | 'cash',
    opening_balance: 0,
    opening_date: new Date().toISOString().slice(0, 10),
    is_active: true as boolean,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.type = 'bank';
    form.opening_balance = 0;
    form.opening_date = new Date().toISOString().slice(0, 10);
    form.is_active = true;
    showModal.value = true;
}

function openEdit(item: AccountItem) {
    editing.value = item;
    form.clearErrors();
    form.name = item.name;
    form.type = item.type;
    form.opening_balance = item.opening_balance;
    form.opening_date = item.opening_date;
    form.is_active = item.is_active;
    showModal.value = true;
}

function submit() {
    if (editing.value) {
        form.put(route('settings.accounts.update', { account: editing.value.id }), {
            onSuccess: () => {
                showModal.value = false;
            },
        });
    } else {
        form.post(route('settings.accounts.store'), {
            onSuccess: () => {
                showModal.value = false;
                form.reset();
            },
        });
    }
}

function toggleActive(item: AccountItem) {
    router.patch(route('settings.accounts.toggle-active', { account: item.id }), {}, { preserveScroll: true });
}

function confirmDestroy() {
    if (!deletingItem.value) return;
    const id = deletingItem.value.id;
    deletingItem.value = null;
    router.delete(route('settings.accounts.destroy', { account: id }), { preserveScroll: true });
}
</script>

<template>
    <Head title="Akun Kas · Data Master" />

    <AppLayout
        title="Akun Kas"
        icon="wallet"
        :breadcrumbs="[{ label: 'Data Master' }, { label: 'Akun Kas' }]"
    >
        <div class="p-4 md:p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-base font-semibold">Akun Kas &amp; Rekening</h1>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">
                        Saldo awal dan tanggal saldo awal otomatis terkunci setelah ada transaksi apa pun pada akun itu.
                    </p>
                </div>
                <Button variant="primary" size="sm" @click="openCreate">
                    <template #icon-left>
                        <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    Tambah Akun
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
                search-placeholder="Cari akun kas..."
                empty-title="Belum ada akun kas"
                empty-description="Tambahkan rekening sekolah atau kas tunai untuk mulai mencatat transaksi."
            >
                <template #cell-name="{ row }">
                    <span class="inline-flex items-center gap-2 font-medium">
                        <span class="w-2 h-2 rounded-full" :class="asAccount(row).type === 'bank' ? 'bg-blue-500' : 'bg-emerald-500'" />
                        {{ asAccount(row).name }}
                    </span>
                </template>

                <template #cell-type="{ row }">
                    <span class="text-[var(--text-secondary)]">
                        {{ asAccount(row).type === 'bank' ? 'Rekening Bank' : 'Kas Tunai' }}
                    </span>
                </template>

                <template #cell-opening_date="{ row }">
                    <span class="font-sans tabular-nums text-[var(--text-secondary)]">
                        {{ formatDateId(asAccount(row).opening_date) }}
                    </span>
                </template>

                <template #cell-opening_balance="{ row }">
                    <span class="inline-flex items-center justify-end gap-1.5 w-full">
                        <Lock
                            v-if="asAccount(row).is_opening_locked"
                            class="w-3.5 h-3.5 text-[var(--warn-fg)] shrink-0"
                            aria-label="Saldo awal terkunci"
                        />
                        <AccountingNumber :value="asAccount(row).opening_balance" negative-format="minus" bold />
                    </span>
                </template>

                <template #cell-is_active="{ row }">
                    <Badge v-if="!asAccount(row).is_active" variant="neutral" size="sm" dot>
                        Nonaktif
                    </Badge>
                    <span v-else class="inline-flex items-center gap-1.5 text-[12px] text-[var(--text-secondary)]">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0" aria-hidden="true" />
                        <span>Aktif</span>
                    </span>
                </template>

                <template #cell-actions="{ row }">
                    <div class="inline-flex items-center justify-end gap-1 whitespace-nowrap">
                        <Tooltip text="Ubah akun">
                            <Button size="icon" variant="ghost" class="!h-7 !w-7" aria-label="Ubah akun" @click="openEdit(asAccount(row))">
                                <Pencil class="w-3.5 h-3.5" aria-hidden="true" />
                            </Button>
                        </Tooltip>
                        <Tooltip :text="asAccount(row).is_active ? 'Nonaktifkan akun' : 'Aktifkan akun'">
                            <Button
                                size="icon"
                                variant="ghost"
                                class="!h-7 !w-7"
                                :class="asAccount(row).is_active ? 'text-[var(--warn-fg)] hover:bg-[var(--warn-bg)]' : 'text-[var(--in-fg)] hover:bg-[var(--in-bg)]'"
                                :aria-label="asAccount(row).is_active ? 'Nonaktifkan akun' : 'Aktifkan akun'"
                                @click="toggleActive(asAccount(row))"
                            >
                                <PowerOff v-if="asAccount(row).is_active" class="w-3.5 h-3.5" aria-hidden="true" />
                                <Power v-else class="w-3.5 h-3.5" aria-hidden="true" />
                            </Button>
                        </Tooltip>
                        <Tooltip v-if="!asAccount(row).is_opening_locked" text="Hapus akun">
                            <Button
                                size="icon"
                                variant="ghost"
                                class="!h-7 !w-7 text-[var(--danger-fg)] hover:bg-[var(--danger-bg)]"
                                aria-label="Hapus akun"
                                @click="deletingItem = asAccount(row)"
                            >
                                <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
                            </Button>
                        </Tooltip>
                        <Tooltip v-else text="Sudah memiliki transaksi — cukup nonaktifkan">
                            <Button
                                size="icon"
                                variant="ghost"
                                class="!h-7 !w-7 opacity-40"
                                disabled
                                aria-label="Akun tidak dapat dihapus karena sudah memiliki transaksi"
                            >
                                <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
                            </Button>
                        </Tooltip>
                    </div>
                </template>
            </DataTable>

            <Modal
                :open="showModal"
                :title="editing ? 'Ubah Akun Kas' : 'Tambah Akun Kas'"
                size="sm"
                @close="showModal = false"
            >
                <form id="account-form" class="space-y-4" @submit.prevent="submit">
                    <Input
                        id="acc-name"
                        v-model="form.name"
                        label="Nama Akun"
                        required
                        :error="form.errors.name"
                    />
                    <UiSelect
                        id="acc-type"
                        :model-value="form.type"
                        :options="typeOptions"
                        label="Tipe"
                        required
                        @update:model-value="(val) => (form.type = val as 'bank' | 'cash')"
                    />

                    <UiAlert v-if="editing?.is_opening_locked" variant="warning">
                        <div class="flex items-start gap-2">
                            <Lock class="w-4 h-4 shrink-0 mt-0.5" aria-hidden="true" />
                            <span>Saldo awal dan tanggal saldo awal terkunci karena akun sudah memiliki transaksi.</span>
                        </div>
                    </UiAlert>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <CurrencyInput
                            id="acc-bal"
                            :model-value="Number(form.opening_balance) || 0"
                            :min="0"
                            :step="50000"
                            :show-stepper="false"
                            label="Saldo Awal (Rp)"
                            :readonly="Boolean(editing?.is_opening_locked)"
                            :error="form.errors.opening_balance"
                            @update:model-value="(val) => (form.opening_balance = val)"
                        />
                        <DatePicker
                            id="acc-date"
                            :model-value="form.opening_date || null"
                            label="Tanggal Saldo Awal"
                            required
                            :clearable="false"
                            :disabled="Boolean(editing?.is_opening_locked)"
                            :error="form.errors.opening_date"
                            @update:model-value="(val) => (form.opening_date = val ?? '')"
                        />
                    </div>

                    <Switch id="acc-active" v-model="form.is_active" label="Akun aktif" />
                </form>

                <template #footer>
                    <Button variant="secondary" @click="showModal = false">Batal</Button>
                    <Button type="submit" form="account-form" variant="primary" :loading="form.processing">Simpan</Button>
                </template>
            </Modal>

            <AlertDialog
                :open="deletingItem !== null"
                title="Hapus Akun Kas?"
                :description="deletingItem ? `Akun &quot;${deletingItem.name}&quot; akan dihapus permanen.` : ''"
                confirm-label="Ya, Hapus"
                @cancel="deletingItem = null"
                @confirm="confirmDestroy"
            />
        </div>
    </AppLayout>
</template>
