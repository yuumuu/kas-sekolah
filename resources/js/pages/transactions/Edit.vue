<script setup lang="ts">
import TransactionForm from '@/components/ledger/TransactionForm.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AccountOption, AttachmentItem, CategoryOption, FundSourceOption, TransactionStatus, TransactionType } from '@/types';
import { Head } from '@inertiajs/vue3';

defineProps<{
    transaction: {
        id: number;
        type: TransactionType;
        status: TransactionStatus;
        trx_date: string;
        account_id: number;
        category_id: number;
        fund_source_id: number;
        amount: number;
        description: string;
        counterparty: string | null;
        reference_no: string | null;
        attachments: AttachmentItem[];
    };
    isPeriodClosed: boolean;
    accounts: AccountOption[];
    categories: CategoryOption[];
    fundSources: FundSourceOption[];
}>();
</script>

<template>
    <Head :title="`Ubah Transaksi #${transaction.id} — Buku Kas Sekolah`" />

    <AppLayout :title="`Ubah Transaksi #${transaction.id}`" icon="ledger">
        <TransactionForm
            mode="edit"
            :transaction="transaction"
            :is-period-closed="isPeriodClosed"
            :accounts="accounts"
            :categories="categories"
            :fund-sources="fundSources"
        />
    </AppLayout>
</template>
