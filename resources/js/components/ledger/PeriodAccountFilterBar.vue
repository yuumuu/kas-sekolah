<script setup lang="ts">
import { Badge, Button, UiSelect } from '@/components/ui/kit';
import { useTableDensity } from '@/composables/useTableDensity';
import type { AccountOption } from '@/types';
import { formatPeriodLabel } from '@/utils/format';
import { shiftPeriod } from '@/utils/transactionRules';
import { ChevronLeft, ChevronRight, Lock } from 'lucide-vue-next';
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

function onMonthInput(event: Event) {
    const val = (event.target as HTMLInputElement).value;
    if (/^\d{4}-\d{2}$/.test(val)) {
        emit('update:period', val);
    }
}

function onAccountChange(raw: string) {
    emit('update:accountId', raw === '' ? null : Number(raw));
}
</script>

<template>
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2 border-b border-[var(--border-default)] bg-[var(--bg-canvas)] text-[12px]">
        <div class="flex flex-wrap items-center gap-2">
            <!-- Navigasi Bulan -->
            <div class="inline-flex items-center rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden">
                <Button
                    size="xs"
                    variant="ghost"
                    class="!h-[28px] !px-2 !rounded-none border-r border-[var(--border-default)]"
                    aria-label="Bulan sebelumnya"
                    @click="emit('update:period', shiftPeriod(props.period, -1))"
                >
                    <ChevronLeft class="w-3.5 h-3.5" aria-hidden="true" />
                </Button>
                <input
                    :value="period"
                    type="month"
                    aria-label="Pilih bulan periode"
                    class="h-[28px] px-2 bg-transparent text-[12px] font-medium text-[var(--text-primary)] font-sans tabular-nums focus:outline-none"
                    @change="onMonthInput"
                />
                <Button
                    size="xs"
                    variant="ghost"
                    class="!h-[28px] !px-2 !rounded-none border-l border-[var(--border-default)]"
                    aria-label="Bulan berikutnya"
                    @click="emit('update:period', shiftPeriod(props.period, 1))"
                >
                    <ChevronRight class="w-3.5 h-3.5" aria-hidden="true" />
                </Button>
            </div>

            <!-- Filter Akun -->
            <div class="min-w-[165px]">
                <UiSelect
                    :model-value="accountId === null ? '' : String(accountId)"
                    :options="accountOptions"
                    aria-label="Filter akun kas"
                    @update:model-value="onAccountChange"
                />
            </div>

            <span class="hidden sm:inline text-[var(--text-muted)] font-sans tabular-nums">
                {{ formatPeriodLabel(period) }}
            </span>

            <Badge v-if="isPeriodClosed" variant="warning" size="sm">
                <Lock class="w-3 h-3 shrink-0" aria-hidden="true" />
                <span>Periode Ditutup (BR-04)</span>
            </Badge>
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
