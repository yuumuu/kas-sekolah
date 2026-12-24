<script setup lang="ts">
import TransactionForm from '@/components/ledger/TransactionForm.vue';
import { Button } from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AccountOption, CategoryOption, FundSourceOption, TransactionType } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowLeftRight, ScanLine } from 'lucide-vue-next';

defineProps<{
    defaultType: TransactionType;
    defaultDate: string;
    accounts: AccountOption[];
    categories: CategoryOption[];
    fundSources: FundSourceOption[];
}>();
</script>

<template>
    <Head title="Tambah Transaksi · Buku Kas Sekolah" />

    <AppLayout
        title="Tambah Transaksi"
        icon="plus-circle"
        :breadcrumbs="[
            { label: 'Buku Kas', href: '/buku-kas' },
            { label: 'Tambah Transaksi' },
        ]"
    >
        <div class="max-w-3xl mx-auto px-4 md:px-6 pt-4 md:pt-5 w-full flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-base font-semibold text-[var(--text-primary)]">Tambah Transaksi Manual</h1>
                <p class="text-[12.5px] text-[var(--text-secondary)]">Catat pemasukan atau pengeluaran kas sekolah secara langsung.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Link href="/buku-kas">
                    <Button variant="ghost" size="sm">
                        <template #icon-left>
                            <ArrowLeft class="w-3.5 h-3.5" aria-hidden="true" />
                        </template>
                        Buku Kas
                    </Button>
                </Link>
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
            </div>
        </div>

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
