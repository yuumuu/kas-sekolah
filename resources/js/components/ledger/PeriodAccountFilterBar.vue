<script setup lang="ts">
import {
    FiscalPeriodSelector,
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
            <div class="inline-flex rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-subtle)] p-0.5">
                <button
                    type="button"
                    class="px-2 py-0.5 rounded-[var(--radius-xs)] text-[11.5px] font-medium transition"
                    :class="density === 'compact'
                        ? 'bg-[var(--bg-surface)] text-[var(--text-primary)] shadow-attio-xs'
                        : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                    @click="setDensity('compact')"
                >
                    Padat
                </button>
                <button
                    type="button"
                    class="px-2 py-0.5 rounded-[var(--radius-xs)] text-[11.5px] font-medium transition"
                    :class="density === 'comfortable'
                        ? 'bg-[var(--bg-surface)] text-[var(--text-primary)] shadow-attio-xs'
                        : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                    @click="setDensity('comfortable')"
                >
                    Nyaman
                </button>
            </div>
        </div>
    </div>
</template>
