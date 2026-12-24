<script setup lang="ts">
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import { Card, UiSelect } from '@/components/ui/kit';
import { useIconPack, type IconPack } from '@/composables/useIconPack';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Pengaturan Tampilan',
        href: '/settings/appearance',
    },
];

const { iconPack, setIconPack, options: iconPackOptions } = useIconPack();

const iconSelectOptions = computed(() =>
    iconPackOptions.map((opt) => ({
        value: opt.value,
        label: opt.label,
    })),
);

function handleIconChange(value: string) {
    setIconPack(value as IconPack);
}
</script>

<template>
    <AppLayout title="Tampilan" icon="settings" :breadcrumbs="breadcrumbItems">
        <Head title="Tampilan · Pengaturan" />

        <SettingsLayout>
            <Card variant="bordered" padding="lg">
                <template #header>
                    <div>
                        <h3 class="text-[14.5px] font-semibold text-[var(--text-primary)]">Pengaturan Tampilan</h3>
                        <p class="text-[12px] text-[var(--text-secondary)]">
                            Sesuaikan mode warna dan gaya ikon sesuai kenyamanan Anda.
                        </p>
                    </div>
                </template>

                <div class="space-y-5">
                    <div class="space-y-2">
                        <div class="text-[12.5px] font-medium text-[var(--text-secondary)]">Tema Warna</div>
                        <AppearanceTabs />
                    </div>

                    <div class="max-w-xs">
                        <UiSelect
                            id="appearance-icon-pack"
                            label="Preferensi Paket Ikon"
                            hint="Berlaku untuk ikon navigasi dan header di seluruh aplikasi."
                            :model-value="iconPack"
                            :options="iconSelectOptions"
                            @update:model-value="handleIconChange"
                        />
                    </div>
                </div>
            </Card>
        </SettingsLayout>
    </AppLayout>
</template>
