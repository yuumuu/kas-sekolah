<script setup lang="ts">
withDefaults(
    defineProps<{
        modelValue: string;
        id?: string;
        label?: string;
        rows?: number;
        placeholder?: string;
        hint?: string;
        error?: string;
        disabled?: boolean;
        required?: boolean;
        maxlength?: number;
    }>(),
    {
        rows: 3,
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

        <textarea
            :id="id"
            :value="modelValue"
            :rows="rows"
            :placeholder="placeholder"
            :disabled="disabled"
            :required="required"
            :maxlength="maxlength"
            :aria-invalid="error ? 'true' : undefined"
            class="w-full rounded-[var(--radius-sm)] border bg-[var(--bg-surface)] px-3 py-2 text-[13px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] transition focus:outline-none focus:ring-2 disabled:bg-[var(--bg-subtle)] disabled:text-[var(--text-secondary)] disabled:cursor-not-allowed"
            :class="error
                ? 'border-[var(--danger-border)] focus:ring-[var(--danger-fg)]/25'
                : 'border-[var(--border-strong)] focus:border-[var(--brand-accent)] focus:ring-[var(--brand-accent)]/20'"
            @input="emit('update:modelValue', ($event.target as HTMLTextAreaElement).value)"
        />

        <p v-if="error" role="alert" class="text-[12px] text-[var(--danger-fg)]">{{ error }}</p>
        <p v-else-if="hint" class="text-[11.5px] text-[var(--text-muted)]">{{ hint }}</p>
    </div>
</template>
