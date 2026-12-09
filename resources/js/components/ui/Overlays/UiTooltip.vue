<script setup lang="ts">
import UiKbd from '@/components/ui/Primitives/UiKbd.vue';

withDefaults(
    defineProps<{
        text: string;
        keys?: string[];
        position?: 'top' | 'right' | 'bottom';
    }>(),
    {
        keys: () => [],
        position: 'top',
    },
);
</script>

<template>
    <span class="relative inline-flex group">
        <slot />
        <span
            role="tooltip"
            class="pointer-events-none absolute z-50 inline-flex items-center gap-2 rounded-[var(--radius-sm)] bg-[var(--tooltip-bg)] px-2.5 py-1.5 text-[11.5px] font-medium text-[var(--tooltip-fg)] shadow-attio-popover whitespace-nowrap opacity-0 transition-opacity duration-150 group-hover:opacity-100 group-focus-within:opacity-100"
            :class="{
                'bottom-full left-1/2 -translate-x-1/2 mb-1.5': position === 'top',
                'top-full left-1/2 -translate-x-1/2 mt-1.5': position === 'bottom',
                'left-full top-1/2 -translate-y-1/2 ml-2': position === 'right',
            }"
        >
            <span>{{ text }}</span>
            <span v-if="keys.length > 0" class="inline-flex items-center gap-1">
                <template v-for="(key, idx) in keys" :key="`${key}-${idx}`">
                    <span v-if="idx > 0" class="text-[10.5px] text-[var(--tooltip-muted)]">lalu</span>
                    <UiKbd variant="tooltip">{{ key }}</UiKbd>
                </template>
            </span>
        </span>
    </span>
</template>
