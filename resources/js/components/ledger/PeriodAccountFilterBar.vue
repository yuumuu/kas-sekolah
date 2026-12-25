<script setup lang="ts">
import {
    FiscalPeriodSelector,
    Tabs,
    UiSelect,
    type FiscalPeriodValue,
} from '@/components/ui/kit';
import { useTableDensity } from '@/composables/useTableDensity';
import type { AccountOption } from '@/types';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        period: string;
        accountId: number | null;
        accounts: AccountOption[];
        isPeriodClosed?: boolean;
        showDensityToggle?: boolean;
    }>(),
    {
        isPeriodClosed: false,
        showDensityToggle: false,
    },
);

const emit = defineEmits<{
    (e: 'update:period', value: string): void;
    (e: 'update:accountId', value: number | null): void;
}>();

const { density, setDensity } = useTableDensity();

const densityTabs = [
    { key: 'compact', label: 'Padat' },
    { key: 'comfortable', label: 'Nyaman' },
];

const accountOptions = computed(() => [
    { value: '', label: 'Semua Akun' },
    ...props.accounts.map((acc) => ({
        value: String(acc.id),
        label: `${acc.name}${!acc.is_active ? ' (Nonaktif)' : ''}`,
    })),
]);

const fiscalPeriodValue = computed<FiscalPeriodValue>(() => {
    const match = /^(\d{4})-(\d{2})$/.exec(props.period);
    if (match) {
        return {
            year: Number(match[1]),
            month: Number(match[2]),
        };
    }
    const now = new Date();
    return {
        year: now.getFullYear(),
        month: now.getMonth() + 1,
    };
});

function onPeriodChange(val: FiscalPeriodValue) {
    const month = String(val.month ?? 1).padStart(2, '0');
    emit('update:period', `${val.year}-${month}`);
}

function onAccountChange(raw: string) {
    emit('update:accountId', raw === '' ? null : Number(raw));
}
</script>

<template>
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2 border-b border-[var(--border-default)] bg-[var(--bg-canvas)] text-[12px]">
        <div class="flex flex-wrap items-center gap-2">
            <!-- Pemilih Periode Fiskal UI-Kit -->
            <FiscalPeriodSelector
                :model-value="fiscalPeriodValue"
                mode="month"
                :status="isPeriodClosed ? 'locked' : 'open'"
                hide-open-status
                locked-label="Bulan Dikunci"
                @update:model-value="onPeriodChange"
            />

            <!-- Filter Akun -->
            <div class="min-w-[165px]">
                <UiSelect
                    :model-value="accountId === null ? '' : String(accountId)"
                    :options="accountOptions"
                    aria-label="Filter akun kas"
                    @update:model-value="onAccountChange"
                />
            </div>
        </div>

        <div v-if="showDensityToggle" class="flex items-center gap-1.5">
            <span class="text-[var(--text-muted)] hidden sm:inline">Tampilan:</span>
            <Tabs
                :model-value="density"
                variant="pills"
                :items="densityTabs"
                @update:model-value="(val) => setDensity(val as 'compact' | 'comfortable')"
            />
        </div>
    </div>
</template>
