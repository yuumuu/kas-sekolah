<script setup lang="ts">
import TransactionForm from '@/components/ledger/TransactionForm.vue';
import { Button } from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AccountOption, AttachmentItem, CategoryOption, FundSourceOption, TransactionStatus, TransactionType } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';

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
    <Head :title="`Ubah Transaksi #${transaction.id} · Buku Kas Sekolah`" />

    <AppLayout
        :title="`Ubah Transaksi #${transaction.id}`"
        icon="ledger"
        :breadcrumbs="[
            { label: 'Buku Kas', href: '/buku-kas' },
            { label: `#${transaction.id}`, href: `/transactions/${transaction.id}` },
            { label: 'Ubah' },
        ]"
    >
        <div class="max-w-3xl mx-auto px-4 md:px-6 pt-4 md:pt-5 w-full flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-base font-semibold text-[var(--text-primary)]">Ubah Transaksi #{{ transaction.id }}</h1>
                <p class="text-[12.5px] text-[var(--text-secondary)]">Perubahan akan tercatat otomatis pada riwayat audit.</p>
            </div>
            <Link :href="`/transactions/${transaction.id}`">
                <Button variant="secondary" size="sm">
                    <template #icon-left>
                        <ArrowLeft class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    Kembali ke Detail
                </Button>
            </Link>
        </div>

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
