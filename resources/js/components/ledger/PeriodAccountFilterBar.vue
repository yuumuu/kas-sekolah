<script setup lang="ts">
import AppIcon from '@/components/AppIcon.vue';
import { useTableDensity } from '@/composables/useTableDensity';
import type { AccountOption } from '@/types';
import { formatPeriodLabel } from '@/utils/format';
import { shiftPeriod } from '@/utils/transactionRules';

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

function onMonthInput(event: Event) {
    const val = (event.target as HTMLInputElement).value;
    if (/^\d{4}-\d{2}$/.test(val)) {
        emit('update:period', val);
    }
}

function onAccountChange(event: Event) {
    const raw = (event.target as HTMLSelectElement).value;
    emit('update:accountId', raw === '' ? null : Number(raw));
}
</script>

<template>
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2 border-b border-[var(--border-default)] bg-[var(--bg-canvas)] text-[12px]">
        <div class="flex flex-wrap items-center gap-2">
            <!-- Navigasi Bulan -->
            <div class="inline-flex items-center rounded-md border border-[var(--border-default)] bg-[var(--bg-surface)] overflow-hidden">
                <button
                    type="button"
                    class="px-2 h-[28px] hover:bg-[var(--bg-hover)] text-[var(--text-secondary)] border-r border-[var(--border-default)]"
                    aria-label="Bulan sebelumnya"
                    @click="emit('update:period', shiftPeriod(props.period, -1))"
                >
                    ‹
                </button>
                <input
                    :value="period"
                    type="month"
                    aria-label="Pilih bulan periode"
                    class="h-[28px] px-2 bg-transparent text-[12px] font-medium text-[var(--text-primary)] tabular-nums focus:outline-none"
                    @change="onMonthInput"
                />
                <button
                    type="button"
                    class="px-2 h-[28px] hover:bg-[var(--bg-hover)] text-[var(--text-secondary)] border-l border-[var(--border-default)]"
                    aria-label="Bulan berikutnya"
                    @click="emit('update:period', shiftPeriod(props.period, 1))"
                >
                    ›
                </button>
            </div>

            <!-- Filter Akun -->
            <div class="inline-flex items-center gap-1.5 rounded-md border border-[var(--border-default)] bg-[var(--bg-surface)] px-2 h-[28px]">
                <span class="text-[var(--text-muted)]">Akun:</span>
                <select
                    :value="accountId ?? ''"
                    aria-label="Filter akun kas"
                    class="bg-transparent text-[12px] font-medium text-[var(--text-primary)] focus:outline-none pr-1"
                    @change="onAccountChange"
                >
                    <option value="">Semua Akun</option>
                    <option v-for="acc in accounts" :key="acc.id" :value="acc.id">
                        {{ acc.name }}{{ !acc.is_active ? ' (Nonaktif)' : '' }}
                    </option>
                </select>
            </div>

            <span class="hidden sm:inline text-[var(--text-muted)] tabular-nums">
                {{ formatPeriodLabel(period) }}
            </span>

            <span
                v-if="isPeriodClosed"
                class="inline-flex items-center gap-1 rounded-md border border-[var(--warn-border)] bg-[var(--warn-bg)] px-2 py-0.5 text-[11px] font-semibold text-[var(--warn-fg)]"
            >
                <AppIcon name="lock" :size="12" />
                Periode Ditutup (BR-04)
            </span>
        </div>

        <div v-if="showDensityToggle" class="flex items-center gap-1.5">
            <span class="text-[var(--text-muted)] hidden sm:inline">Tampilan:</span>
            <div class="inline-flex rounded-md border border-[var(--border-default)] bg-[var(--bg-subtle)] p-0.5">
                <button
                    type="button"
                    class="px-2 py-0.5 rounded text-[11.5px] font-medium transition"
                    :class="density === 'compact'
                        ? 'bg-[var(--bg-surface)] text-[var(--text-primary)] shadow-sm'
                        : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                    @click="setDensity('compact')"
                >
                    Padat
                </button>
                <button
                    type="button"
                    class="px-2 py-0.5 rounded text-[11.5px] font-medium transition"
                    :class="density === 'comfortable'
                        ? 'bg-[var(--bg-surface)] text-[var(--text-primary)] shadow-sm'
                        : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'"
                    @click="setDensity('comfortable')"
                >
                    Nyaman
                </button>
            </div>
        </div>
    </div>
</template>
