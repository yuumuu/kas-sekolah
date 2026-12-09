<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        value?: number;
        indeterminate?: boolean;
        label?: string;
        variant?: 'brand' | 'success' | 'warning' | 'danger';
    }>(),
    {
        value: 0,
        indeterminate: false,
        variant: 'brand',
    },
);

const clampedValue = computed(() => Math.max(0, Math.min(100, Math.round(props.value))));

const fillClass = computed(() => ({
    brand: 'bg-[var(--brand-accent)]',
    success: 'bg-emerald-500',
    warning: 'bg-amber-500',
    danger: 'bg-rose-500',
}[props.variant]));
</script>

<template>
    <div class="space-y-1.5">
        <div v-if="label || !indeterminate" class="flex items-center justify-between text-[12px]">
            <span class="font-medium text-[var(--text-secondary)]">{{ label || 'Progres' }}</span>
            <span v-if="!indeterminate" class="tabular-nums font-semibold text-[var(--text-primary)]">{{ clampedValue }}%</span>
        </div>
        <div
            role="progressbar"
            :aria-valuenow="indeterminate ? undefined : clampedValue"
            aria-valuemin="0"
            aria-valuemax="100"
            class="w-full h-2 rounded-full bg-[var(--bg-active)] overflow-hidden"
        >
            <div
                class="h-full rounded-full transition-all duration-300"
                :class="[fillClass, indeterminate ? 'w-1/3 animate-pulse' : '']"
                :style="indeterminate ? undefined : { width: `${clampedValue}%` }"
            />
        </div>
    </div>
</template>
