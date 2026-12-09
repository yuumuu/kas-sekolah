<script setup lang="ts">
export interface UiTabItem {
    key: string;
    label: string;
    badge?: string | number;
    disabled?: boolean;
}

withDefaults(
    defineProps<{
        modelValue: string;
        items: UiTabItem[];
        variant?: 'underline' | 'pills';
    }>(),
    {
        variant: 'underline',
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', key: string): void;
}>();
</script>

<template>
    <div
        role="tablist"
        :class="variant === 'pills'
            ? 'inline-flex flex-wrap items-center gap-1 rounded-[var(--radius-sm)] border border-[var(--border-default)] bg-[var(--bg-subtle)] p-0.5'
            : 'flex items-center gap-1 overflow-x-auto border-b border-[var(--border-default)]'"
    >
        <button
            v-for="item in items"
            :key="item.key"
            type="button"
            role="tab"
            :aria-selected="modelValue === item.key"
            :disabled="item.disabled"
            class="inline-flex items-center gap-1.5 whitespace-nowrap font-medium transition disabled:opacity-50 disabled:cursor-not-allowed"
            :class="[
                variant === 'pills'
                    ? modelValue === item.key
                        ? 'px-2.5 py-1 rounded-[var(--radius-xs)] text-[12px] bg-[var(--bg-surface)] text-[var(--text-primary)] shadow-attio-xs font-semibold'
                        : 'px-2.5 py-1 rounded-[var(--radius-xs)] text-[12px] text-[var(--text-secondary)] hover:text-[var(--text-primary)]'
                    : modelValue === item.key
                        ? 'px-3 py-2.5 text-[12.5px] border-b-2 border-[var(--brand-accent)] text-[var(--text-primary)] font-semibold'
                        : 'px-3 py-2.5 text-[12.5px] border-b-2 border-transparent text-[var(--text-secondary)] hover:text-[var(--text-primary)]',
            ]"
            @click="emit('update:modelValue', item.key)"
        >
            <span>{{ item.label }}</span>
            <span
                v-if="item.badge !== undefined"
                class="inline-flex items-center rounded-full bg-[var(--bg-active)] px-1.5 py-0.5 text-[10.5px] font-semibold tabular-nums text-[var(--text-secondary)]"
            >
                {{ item.badge }}
            </span>
        </button>
    </div>
</template>
