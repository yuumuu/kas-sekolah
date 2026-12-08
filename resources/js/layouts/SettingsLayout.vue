<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Link } from '@inertiajs/vue3';

defineProps<{
    title: string;
    activeTab: 'profile' | 'general' | 'users' | 'accounts' | 'categories' | 'fund-sources' | 'templates' | 'periods';
}>();

const tabs = [
    { key: 'profile', label: 'Profil Sekolah', href: '/pengaturan/profil' },
    { key: 'general', label: 'Pengaturan Umum', href: '/pengaturan/umum' },
    { key: 'users', label: 'Pengguna', href: '/pengaturan/pengguna' },
    { key: 'accounts', label: 'Akun Kas', href: '/pengaturan/akun' },
    { key: 'categories', label: 'Kategori', href: '/pengaturan/kategori' },
    { key: 'fund-sources', label: 'Sumber Dana', href: '/pengaturan/sumber-dana' },
    { key: 'templates', label: 'Template Laporan', href: '/pengaturan/template' },
    { key: 'periods', label: 'Tutup Periode', href: '/pengaturan/periode' },
] as const;
</script>

<template>
    <AppLayout :title="title" icon="settings">
        <!-- Baris 2: Tab Navigasi Pengaturan ala Attio -->
        <div class="flex items-center gap-1 overflow-x-auto border-b border-[var(--border-default)] px-4 bg-[var(--bg-canvas)] no-print">
            <Link
                v-for="tab in tabs"
                :key="tab.key"
                :href="tab.href"
                class="whitespace-nowrap px-3 py-2.5 text-[12.5px] font-medium border-b-2 transition"
                :class="activeTab === tab.key
                    ? 'border-[var(--brand-accent)] text-[var(--text-primary)] font-semibold'
                    : 'border-transparent text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
            >
                {{ tab.label }}
            </Link>
        </div>

        <div class="p-4 md:p-5">
            <slot />
        </div>
    </AppLayout>
</template>
