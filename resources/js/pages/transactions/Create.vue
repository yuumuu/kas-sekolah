<script setup lang="ts">
import TransactionForm from '@/components/ledger/TransactionForm.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AccountOption, CategoryOption, FundSourceOption, TransactionType } from '@/types';
import { Head } from '@inertiajs/vue3';

defineProps<{
    defaultType: TransactionType;
    defaultDate: string;
    accounts: AccountOption[];
    categories: CategoryOption[];
    fundSources: FundSourceOption[];
}>();
</script>

<template>
    <Head title="Tambah Transaksi — Buku Kas Sekolah" />

    <AppLayout title="Tambah Transaksi" icon="plus-circle">
        <TransactionForm
            mode="create"
            :default-type="defaultType"
            :default-date="defaultDate"
            :accounts="accounts"
            :categories="categories"
            :fund-sources="fundSources"
        />
    </AppLayout>
</template>
