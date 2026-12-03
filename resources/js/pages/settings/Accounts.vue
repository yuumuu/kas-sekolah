<script setup lang="ts">
import AppIcon from '@/components/AppIcon.vue';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import { formatDateId, formatRupiah } from '@/utils/format';
import { Head, router, useForm } from '@inertiajs/vue3';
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
    form.type = 'bank';
    form.opening_balance = 0;
    form.opening_date = new Date().toISOString().slice(0, 10);
    form.is_active = true;
    showModal.value = true;
}

function openEdit(item: AccountItem) {
    editing.value = item;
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

function destroyItem(item: AccountItem) {
    if (!confirm(`Hapus akun "${item.name}"?`)) return;
    router.delete(route('settings.accounts.destroy', { account: item.id }), { preserveScroll: true });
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
                <button type="button" class="attio-btn-primary" @click="openCreate">+ Tambah Akun</button>
            </div>

            <div class="border border-[var(--border-default)] rounded-lg overflow-hidden">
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
                                <td class="tabular-nums text-[var(--text-secondary)]">{{ formatDateId(acc.opening_date) }}</td>
                                <td class="text-right tabular-nums font-semibold">
                                    <span class="inline-flex items-center gap-1.5">
                                        <AppIcon v-if="acc.is_opening_locked" name="lock" :size="14" title="Saldo awal terkunci (BR-12)" />
                                        {{ formatRupiah(acc.opening_balance) }}
                                    </span>
                                </td>
                                <td>
                                    <span
                                        class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11.5px] font-medium"
                                        :class="acc.is_active
                                            ? 'border-[var(--in-border)] bg-[var(--in-bg)] text-[var(--in-fg)]'
                                            : 'border-[var(--border-default)] bg-[var(--bg-subtle)] text-[var(--text-muted)]'"
                                    >
                                        {{ acc.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-right whitespace-nowrap space-x-1.5">
                                    <button type="button" class="attio-btn-secondary min-h-[28px] py-0.5 px-2.5 text-[12px]" @click="openEdit(acc)">Ubah</button>
                                    <button
                                        v-if="!acc.is_opening_locked"
                                        type="button"
                                        class="attio-btn-secondary min-h-[28px] py-0.5 px-2.5 text-[12px] text-[var(--danger-fg)]"
                                        @click="destroyItem(acc)"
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
                    <h3 class="text-base font-semibold">{{ editing ? 'Ubah Akun Kas' : 'Tambah Akun Kas' }}</h3>

                    <div>
                        <label for="acc-name" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Nama Akun *</label>
                        <input id="acc-name" v-model="form.name" type="text" required class="attio-input" />
                        <p v-if="form.errors.name" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label for="acc-type" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Tipe *</label>
                        <select id="acc-type" v-model="form.type" class="attio-input">
                            <option value="bank">Rekening Bank</option>
                            <option value="cash">Kas Tunai</option>
                        </select>
                    </div>

                    <div
                        v-if="editing?.is_opening_locked"
                        class="flex items-start gap-2 rounded-md border border-[var(--warn-border)] bg-[var(--warn-bg)] px-3 py-2 text-[12px] text-[var(--warn-fg)]"
                    >
                        <AppIcon name="lock" :size="16" class="mt-0.5" />
                        <span>Saldo awal dan tanggal saldo awal terkunci karena akun sudah memiliki transaksi (BR-12).</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="acc-bal" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Saldo Awal (Rp)</label>
                            <input
                                id="acc-bal"
                                v-model.number="form.opening_balance"
                                type="number"
                                min="0"
                                :readonly="editing?.is_opening_locked"
                                class="attio-input tabular-nums"
                            />
                            <p v-if="form.errors.opening_balance" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.opening_balance }}</p>
                        </div>
                        <div>
                            <label for="acc-date" class="block text-[12px] font-medium text-[var(--text-secondary)] mb-1">Tanggal Saldo Awal</label>
                            <input
                                id="acc-date"
                                v-model="form.opening_date"
                                type="date"
                                :readonly="editing?.is_opening_locked"
                                class="attio-input tabular-nums"
                            />
                            <p v-if="form.errors.opening_date" class="mt-1 text-[12px] text-[var(--danger-fg)]">{{ form.errors.opening_date }}</p>
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-[13px] cursor-pointer">
                        <input v-model="form.is_active" type="checkbox" class="accent-[#266df0]" />
                        <span>Akun aktif</span>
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
