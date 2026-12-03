<script setup lang="ts">
import AppIcon from '@/components/AppIcon.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { SharedData } from '@/types';
import { formatDateId, formatPeriodLabel, formatRupiah } from '@/utils/format';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

interface AccountSummary {
    id: number;
    name: string;
    type: 'bank' | 'cash';
    opening_balance: number;
    opening_date: string;
}

defineProps<{
    accounts: AccountSummary[];
    counts: {
        accounts: number;
        categories: number;
        fund_sources: number;
        users: number;
    };
    currentPeriod: string;
}>();

const page = usePage<SharedData>();
const isBendahara = computed(() => page.props.auth.user?.role === 'bendahara');
const ocrEnabled = computed(() => page.props.appSettings?.ocr_enabled ?? false);
</script>

<template>
    <Head title="Dashboard — Buku Kas Sekolah" />

    <AppLayout title="Dashboard" icon="dashboard">
        <div class="p-4 md:p-5 space-y-5">
            <!-- Header info periode -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-[var(--text-primary)]">
                        Ringkasan Fondasi — {{ formatPeriodLabel(currentPeriod) }}
                    </h2>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">
                        Milestone 1 (Auth, Peran, &amp; Master Data) aktif. Modul transaksi, saldo berjalan, dan grafik arus kas hadir pada Milestone 2.
                    </p>
                </div>
                <span
                    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11.5px] font-medium"
                    :class="ocrEnabled
                        ? 'border-[var(--in-border)] bg-[var(--in-bg)] text-[var(--in-fg)]'
                        : 'border-[var(--border-default)] bg-[var(--bg-subtle)] text-[var(--text-secondary)]'"
                >
                    <AppIcon name="scan" :size="14" />
                    OCR: {{ ocrEnabled ? 'Aktif' : 'Nonaktif (Mode Manual)' }}
                </span>
            </div>

            <!-- KPI Strip Hairline ala Attio -->
            <div class="grid grid-cols-2 lg:grid-cols-4 border border-[var(--border-default)] rounded-lg bg-[var(--bg-surface)] overflow-hidden">
                <div class="p-4 border-r border-b lg:border-b-0 border-[var(--border-default)]">
                    <div class="flex items-center justify-between text-[12px] text-[var(--text-secondary)]">
                        <span>Akun Aktif</span>
                        <AppIcon name="wallet" :size="20" />
                    </div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ counts.accounts }}</div>
                </div>
                <div class="p-4 lg:border-r border-b lg:border-b-0 border-[var(--border-default)]">
                    <div class="flex items-center justify-between text-[12px] text-[var(--text-secondary)]">
                        <span>Kategori Aktif</span>
                        <AppIcon name="ledger" :size="20" />
                    </div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ counts.categories }}</div>
                </div>
                <div class="p-4 border-r border-[var(--border-default)]">
                    <div class="flex items-center justify-between text-[12px] text-[var(--text-secondary)]">
                        <span>Sumber Dana</span>
                        <AppIcon name="safe" :size="20" />
                    </div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ counts.fund_sources }}</div>
                </div>
                <div class="p-4">
                    <div class="flex items-center justify-between text-[12px] text-[var(--text-secondary)]">
                        <span>Pengguna Aktif</span>
                        <AppIcon name="audit" :size="20" />
                    </div>
                    <div class="mt-2 text-2xl font-semibold tabular-nums">{{ counts.users }}</div>
                </div>
            </div>

            <!-- Daftar Saldo Awal Akun -->
            <div class="border border-[var(--border-default)] rounded-lg overflow-hidden bg-[var(--bg-canvas)]">
                <div class="flex items-center justify-between px-4 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                    <h3 class="text-[13.5px] font-semibold">Daftar Akun Kas &amp; Rekening</h3>
                    <Link
                        v-if="isBendahara"
                        :href="route('settings.accounts.index')"
                        class="text-[12px] font-medium text-[var(--link-fg)] hover:underline"
                    >
                        Kelola Akun →
                    </Link>
                </div>
                <div class="overflow-x-auto">
                    <table class="attio-grid">
                        <thead>
                            <tr>
                                <th>Nama Akun</th>
                                <th>Tipe</th>
                                <th>Tanggal Saldo Awal</th>
                                <th class="text-right">Saldo Awal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="acc in accounts" :key="acc.id">
                                <td class="font-medium">
                                    <span class="inline-flex items-center gap-2">
                                        <span
                                            class="w-2 h-2 rounded-full"
                                            :class="acc.type === 'bank' ? 'bg-blue-500' : 'bg-emerald-500'"
                                        />
                                        {{ acc.name }}
                                    </span>
                                </td>
                                <td class="text-[var(--text-secondary)]">
                                    {{ acc.type === 'bank' ? 'Rekening Bank' : 'Kas Tunai' }}
                                </td>
                                <td class="tabular-nums text-[var(--text-secondary)]">
                                    {{ formatDateId(acc.opening_date) }}
                                </td>
                                <td class="text-right tabular-nums font-semibold">
                                    {{ formatRupiah(acc.opening_balance) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tautan Cepat Pengelolaan (Khusus Bendahara) -->
            <div v-if="isBendahara" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <Link
                    :href="route('settings.school-profile.edit')"
                    class="rounded-lg border border-[var(--border-default)] bg-[var(--bg-surface)] p-4 hover:bg-[var(--bg-hover)] transition flex items-start gap-3"
                >
                    <AppIcon name="report" :size="22" />
                    <div>
                        <div class="text-[13.5px] font-semibold">Profil Sekolah</div>
                        <div class="text-[12px] text-[var(--text-secondary)]">Nama, alamat, logo, dan nama penandatangan laporan.</div>
                    </div>
                </Link>
                <Link
                    :href="route('settings.general.edit')"
                    class="rounded-lg border border-[var(--border-default)] bg-[var(--bg-surface)] p-4 hover:bg-[var(--bg-hover)] transition flex items-start gap-3"
                >
                    <AppIcon name="settings" :size="22" />
                    <div>
                        <div class="text-[13.5px] font-semibold">Pengaturan Umum</div>
                        <div class="text-[12px] text-[var(--text-secondary)]">Ambang bukti wajib, kebijakan kas negatif, dan sakelar OCR.</div>
                    </div>
                </Link>
                <Link
                    :href="route('settings.users.index')"
                    class="rounded-lg border border-[var(--border-default)] bg-[var(--bg-surface)] p-4 hover:bg-[var(--bg-hover)] transition flex items-start gap-3"
                >
                    <AppIcon name="audit" :size="22" />
                    <div>
                        <div class="text-[13.5px] font-semibold">Pengguna &amp; Peran</div>
                        <div class="text-[12px] text-[var(--text-secondary)]">Kelola akun bendahara cadangan dan akun pembaca.</div>
                    </div>
                </Link>
            </div>
        </div>
    </AppLayout>
</template>
