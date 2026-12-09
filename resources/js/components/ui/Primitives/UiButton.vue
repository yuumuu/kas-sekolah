<script setup lang="ts">
import { Loader2 } from 'lucide-vue-next';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        variant?: 'primary' | 'secondary' | 'ghost' | 'danger';
        size?: 'sm' | 'md' | 'lg';
        type?: 'button' | 'submit' | 'reset';
        loading?: boolean;
        disabled?: boolean;
        block?: boolean;
    }>(),
    {
        variant: 'secondary',
        size: 'md',
        type: 'button',
        loading: false,
        disabled: false,
        block: false,
    },
);

const isDisabled = computed(() => props.disabled || props.loading);

const classes = computed(() => {
    const base =
        'inline-flex items-center justify-center gap-1.5 rounded-[var(--radius-sm)] font-medium transition select-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)] focus-visible:ring-offset-1 disabled:opacity-50 disabled:cursor-not-allowed';

    const sizeClass = {
        sm: 'h-[var(--control-sm)] px-2.5 text-[12px]',
        md: 'h-[var(--control-md)] px-3.5 text-[13px]',
        lg: 'h-[var(--control-lg)] px-4 text-[14px]',
    }[props.size];

    const variantClass = {
        primary: 'bg-[var(--btn-primary-bg)] text-[var(--btn-primary-fg)] hover:bg-[var(--btn-primary-hover)] font-semibold shadow-attio-xs',
        secondary: 'border border-[var(--border-default)] bg-[var(--bg-surface)] text-[var(--text-primary)] hover:bg-[var(--bg-hover)] hover:border-[var(--border-strong)] shadow-attio-xs',
        ghost: 'text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]',
        danger: 'border border-[var(--danger-border)] bg-[var(--danger-bg)] text-[var(--danger-fg)] hover:opacity-90 font-semibold',
    }[props.variant];

    return [base, sizeClass, variantClass, props.block ? 'w-full' : ''];
});
</script>

<template>
    <button
        :type="type"
        :disabled="isDisabled"
        :aria-busy="loading ? 'true' : undefined"
        :class="classes"
    >
        <Loader2 v-if="loading" class="w-3.5 h-3.5 animate-spin shrink-0" aria-hidden="true" />
        <slot v-else name="icon-left" />
        <slot />
        <slot name="icon-right" />
    </button>
</template>
