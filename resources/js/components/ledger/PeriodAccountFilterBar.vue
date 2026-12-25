<script setup lang="ts">
import {
    FiscalPeriodSelector,
    Tooltip,
    UiSelect,
    type FiscalPeriodValue,
} from '@/components/ui/kit';
import { useTableDensity } from '@/composables/useTableDensity';
import type { AccountOption } from '@/types';
import { AlignJustify, List } from 'lucide-vue-next';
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

        <div v-if="showDensityToggle" class="flex items-center gap-1 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-subtle)] p-0.5" role="group" aria-label="Kerapatan baris tabel">
            <Tooltip text="Tampilan baris padat">
                <button
                    type="button"
                    aria-label="Tampilan baris padat"
                    :aria-pressed="density === 'compact'"
                    class="h-7 w-7 rounded-[var(--radius-xs)] grid place-items-center transition"
                    :class="density === 'compact'
                        ? 'bg-[var(--bg-surface)] text-[var(--link-fg)] shadow-attio-xs'
                        : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                    @click="setDensity('compact')"
                >
                    <AlignJustify class="w-3.5 h-3.5" aria-hidden="true" />
                </button>
            </Tooltip>
            <Tooltip text="Tampilan baris lega (nyaman dibaca)">
                <button
                    type="button"
                    aria-label="Tampilan baris lega"
                    :aria-pressed="density === 'comfortable'"
                    class="h-7 w-7 rounded-[var(--radius-xs)] grid place-items-center transition"
                    :class="density === 'comfortable'
                        ? 'bg-[var(--bg-surface)] text-[var(--link-fg)] shadow-attio-xs'
                        : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                    @click="setDensity('comfortable')"
                >
                    <List class="w-3.5 h-3.5" aria-hidden="true" />
                </button>
            </Tooltip>
        </div>
    </div>
</template>
