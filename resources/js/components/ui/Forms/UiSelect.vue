<script setup lang="ts">
import { ChevronDown } from 'lucide-vue-next';

export interface UiSelectOption {
    value: string | number;
    label: string;
    disabled?: boolean;
}

withDefaults(
    defineProps<{
        modelValue: string | number;
        id?: string;
        label?: string;
        options: UiSelectOption[];
        placeholder?: string;
        hint?: string;
        error?: string;
        disabled?: boolean;
        required?: boolean;
    }>(),
    {
        disabled: false,
        required: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();
</script>

<template>
    <div class="space-y-1">
        <label v-if="label" :for="id" class="block text-[12px] font-medium text-[var(--text-secondary)]">
            {{ label }}<span v-if="required" class="ml-0.5 text-[var(--danger-fg)]" aria-hidden="true">*</span>
        </label>

        <div class="relative">
            <select
                :id="id"
                :value="modelValue"
                :disabled="disabled"
                :required="required"
                :aria-invalid="error ? 'true' : undefined"
                class="w-full h-[var(--control-md)] appearance-none rounded-[var(--radius-sm)] border bg-[var(--bg-surface)] pl-3 pr-8 text-[13px] text-[var(--text-primary)] transition focus:outline-none focus:ring-2 disabled:bg-[var(--bg-subtle)] disabled:text-[var(--text-secondary)] disabled:cursor-not-allowed"
                :class="error
                    ? 'border-[var(--danger-border)] focus:ring-[var(--danger-fg)]/25'
                    : 'border-[var(--border-strong)] focus:border-[var(--brand-accent)] focus:ring-[var(--brand-accent)]/20'"
                @change="emit('update:modelValue', ($event.target as HTMLSelectElement).value)"
            >
                <option v-if="placeholder" value="" disabled>{{ placeholder }}</option>
                <option
                    v-for="opt in options"
                    :key="opt.value"
                    :value="opt.value"
                    :disabled="opt.disabled"
                >
                    {{ opt.label }}
                </option>
            </select>
            <ChevronDown class="w-4 h-4 text-[var(--text-muted)] absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true" />
        </div>

        <p v-if="error" role="alert" class="text-[12px] text-[var(--danger-fg)]">{{ error }}</p>
        <p v-else-if="hint" class="text-[11.5px] text-[var(--text-muted)]">{{ hint }}</p>
    </div>
</template>
