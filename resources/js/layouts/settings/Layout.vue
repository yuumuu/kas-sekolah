<script setup lang="ts">
import { Separator } from '@/components/ui/kit';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

interface SettingsNavItem {
    title: string;
    href: string;
}

const page = usePage();
const currentPath = computed(() => page.url.split('?')[0]);

const sidebarNavItems: SettingsNavItem[] = [
    {
        title: 'Profil Sekolah',
        href: '/pengaturan/profil',
    },
    {
        title: 'Kata Sandi',
        href: '/settings/password',
    },
    {
        title: 'Tampilan',
        href: '/settings/appearance',
    },
];
</script>

<template>
    <div class="p-4 md:p-5 max-w-4xl space-y-5">
        <div>
            <h2 class="text-base font-semibold text-[var(--text-primary)]">Pengaturan Akun</h2>
            <p class="text-[12.5px] text-[var(--text-secondary)]">
                Kelola kata sandi pribadi dan preferensi tampilan aplikasi Anda.
            </p>
        </div>

        <div class="flex flex-col gap-6 lg:flex-row lg:gap-10">
            <aside class="w-full lg:w-48 shrink-0">
                <nav class="flex flex-row lg:flex-col gap-1 overflow-x-auto">
                    <Link
                        v-for="item in sidebarNavItems"
                        :key="item.href"
                        :href="item.href"
                        class="whitespace-nowrap rounded-[var(--radius-sm)] px-3 py-2 text-[13px] font-medium transition"
                        :class="currentPath === item.href
                            ? 'bg-[var(--bg-active)] text-[var(--text-primary)] font-semibold'
                            : 'text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]'"
                    >
                        {{ item.title }}
                    </Link>
                </nav>
            </aside>

            <Separator class="lg:hidden" />

            <div class="flex-1 min-w-0 max-w-xl">
                <slot />
            </div>
        </div>
    </div>
</template>
