<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { Building2, CalendarCheck2, FileSpreadsheet, ServerCog, SlidersHorizontal, Users } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    title: string;
    activeTab: 'profile' | 'general' | 'users' | 'templates' | 'periods' | 'system';
}>();

const page = usePage<SharedData>();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');

const allTabs = [
    { key: 'profile', label: 'Profil Sekolah', href: '/pengaturan/profil', icon: Building2, adminOnly: false },
    { key: 'general', label: 'Aturan Pembukuan', href: '/pengaturan/umum', icon: SlidersHorizontal, adminOnly: false },
    { key: 'users', label: 'Pengguna & Peran', href: '/pengaturan/pengguna', icon: Users, adminOnly: false },
    { key: 'templates', label: 'Template Laporan', href: '/pengaturan/template', icon: FileSpreadsheet, adminOnly: false },
    { key: 'periods', label: 'Tutup Periode', href: '/pengaturan/periode', icon: CalendarCheck2, adminOnly: false },
    { key: 'system', label: 'Pengaturan Sistem', href: '/pengaturan/sistem', icon: ServerCog, adminOnly: true },
] as const;

const tabs = computed(() => allTabs.filter((tab) => !tab.adminOnly || isAdmin.value));

const activeLabel = computed(() => tabs.value.find((t) => t.key === props.activeTab)?.label ?? 'Pengaturan');
</script>

<template>
    <AppLayout
        :title="title"
        icon="settings"
        :breadcrumbs="[
            { label: 'Pengaturan Sekolah', href: '/pengaturan/profil' },
            { label: activeLabel },
        ]"
    >
        <!-- Mobile horizontal tabs -->
        <div class="lg:hidden flex items-center gap-1 overflow-x-auto border-b border-[var(--border-default)] px-4 bg-[var(--bg-canvas)] no-print">
            <Link
                v-for="tab in tabs"
                :key="tab.key"
                :href="tab.href"
                class="whitespace-nowrap inline-flex items-center gap-1.5 px-3 py-2.5 text-[12.5px] font-medium border-b-2 transition"
                :class="activeTab === tab.key
                    ? 'border-[var(--brand-accent)] text-[var(--text-primary)] font-semibold'
                    : 'border-transparent text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
            >
                <component :is="tab.icon" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                <span>{{ tab.label }}</span>
            </Link>
        </div>

        <!-- Desktop: Sub-sidebar vertikal -->
        <div class="p-4 md:p-5 flex flex-col lg:flex-row gap-6 flex-1">
            <aside class="hidden lg:block w-52 shrink-0 no-print">
                <div class="sticky top-[60px] space-y-1">
                    <div class="px-2.5 pb-1.5 text-[11px] font-semibold uppercase tracking-wide text-[var(--text-muted)]">
                        Pengaturan
                    </div>
                    <nav class="flex flex-col gap-0.5">
                        <Link
                            v-for="tab in tabs"
                            :key="tab.key"
                            :href="tab.href"
                            class="flex items-center gap-2 rounded-[var(--radius-sm)] px-2.5 py-2 text-[13px] font-medium transition"
                            :class="activeTab === tab.key
                                ? 'bg-[var(--bg-active)] text-[var(--text-primary)] font-semibold'
                                : 'text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]'"
                        >
                            <component :is="tab.icon" class="w-4 h-4 shrink-0" aria-hidden="true" />
                            <span>{{ tab.label }}</span>
                        </Link>
                    </nav>
                </div>
            </aside>

            <div class="flex-1 min-w-0">
                <slot />
            </div>
        </div>
    </AppLayout>
</template>
