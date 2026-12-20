<script setup lang="ts">
import TransactionForm from '@/components/ledger/TransactionForm.vue';
import { Button } from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AccountOption, CategoryOption, FundSourceOption, TransactionType } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeftRight, ScanLine } from 'lucide-vue-next';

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
        <template #header-actions>
            <Link href="/transfers/create">
                <Button variant="secondary" size="sm">
                    <template #icon-left>
                        <ArrowLeftRight class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    Transfer Antar Akun
                </Button>
            </Link>
            <Link href="/scans/create">
                <Button variant="secondary" size="sm">
                    <template #icon-left>
                        <ScanLine class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    Pindai Kuitansi
                </Button>
            </Link>
        </template>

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
