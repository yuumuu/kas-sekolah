<script setup lang="ts">
import {
    AccountingNumber,
    AlertDialog,
    Badge,
    Button,
    CurrencyInput,
    DatePicker,
    Input,
    Modal,
    Switch,
    UiAlert,
    UiSelect,
} from '@/components/ui/kit';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { formatDateId } from '@/utils/format';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Lock, Plus } from 'lucide-vue-next';
import { ref } from 'vue';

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

defineProps<{
    accounts: AccountItem[];
}>();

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

function confirmDestroy() {
    if (!deletingItem.value) return;
    const id = deletingItem.value.id;
    deletingItem.value = null;
    router.delete(route('settings.accounts.destroy', { account: id }), { preserveScroll: true });
}
</script>

<template>
    <Head title="Akun Kas — Pengaturan" />

    <SettingsLayout title="Pengaturan · Akun Kas" active-tab="accounts">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold">Akun Kas &amp; Rekening (FR-MST-01)</h2>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">
                        Saldo awal dan tanggal saldo awal otomatis terkunci setelah ada transaksi apa pun pada akun itu (BR-12).
                    </p>
                </div>
                <Button variant="primary" size="sm" @click="openCreate">
                    <template #icon-left>
                        <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    Tambah Akun
                </Button>
            </div>

            <div class="border border-[var(--border-default)] rounded-[var(--radius-lg)] overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="attio-grid">
                        <thead>
                            <tr>
                                <th>Nama Akun</th>
                                <th>Tipe</th>
                                <th>Tanggal Saldo Awal</th>
                                <th class="text-right">Saldo Awal</th>
                                <th>Status</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="acc in accounts" :key="acc.id">
                                <td class="font-medium">
                                    <span class="inline-flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full" :class="acc.type === 'bank' ? 'bg-blue-500' : 'bg-emerald-500'" />
                                        {{ acc.name }}
                                    </span>
                                </td>
                                <td class="text-[var(--text-secondary)]">{{ acc.type === 'bank' ? 'Rekening Bank' : 'Kas Tunai' }}</td>
                                <td class="font-sans tabular-nums text-[var(--text-secondary)]">{{ formatDateId(acc.opening_date) }}</td>
                                <td class="text-right">
                                    <span class="inline-flex items-center justify-end gap-1.5 w-full">
                                        <Lock
                                            v-if="acc.is_opening_locked"
                                            class="w-3.5 h-3.5 text-[var(--warn-fg)] shrink-0"
                                            aria-label="Saldo awal terkunci (BR-12)"
                                        />
                                        <AccountingNumber :value="acc.opening_balance" negative-format="minus" bold />
                                    </span>
                                </td>
                                <td>
                                    <Badge :variant="acc.is_active ? 'success' : 'neutral'" size="sm" dot>
                                        {{ acc.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </Badge>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <Button size="xs" variant="secondary" @click="openEdit(acc)">Ubah</Button>
                                        <Button
                                            v-if="!acc.is_opening_locked"
                                            size="xs"
                                            variant="danger"
                                            @click="deletingItem = acc"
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
                            <span>Saldo awal dan tanggal saldo awal terkunci karena akun sudah memiliki transaksi (BR-12).</span>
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
    </SettingsLayout>
</template>
