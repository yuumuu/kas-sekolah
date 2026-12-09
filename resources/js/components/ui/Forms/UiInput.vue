<script setup lang="ts">
import { Lock } from 'lucide-vue-next';

const props = withDefaults(
    defineProps<{
        modelValue: string | number;
        id?: string;
        label?: string;
        type?: string;
        placeholder?: string;
        hint?: string;
        error?: string;
        disabled?: boolean;
        readonly?: boolean;
        required?: boolean;
        tabularNums?: boolean;
        locked?: boolean;
    }>(),
    {
        type: 'text',
        disabled: false,
        readonly: false,
        required: false,
        tabularNums: false,
        locked: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();

function onInput(event: Event) {
    emit('update:modelValue', (event.target as HTMLInputElement).value);
}
</script>

<template>
    <div class="space-y-1">
        <label
            v-if="label"
            :for="id"
            class="flex items-center gap-1.5 text-[12px] font-medium text-[var(--text-secondary)]"
        >
            <span>{{ label }}</span>
            <span v-if="required" class="text-[var(--danger-fg)]" aria-hidden="true">*</span>
            <Lock v-if="locked" class="w-3 h-3 text-[var(--warn-fg)]" aria-label="Terkunci" />
        </label>

        <div class="relative flex items-center">
            <span v-if="$slots.prefix" class="absolute left-2.5 flex items-center text-[var(--text-muted)] pointer-events-none">
                <slot name="prefix" />
            </span>

            <input
                :id="id"
                :type="type"
                :value="modelValue"
                :placeholder="placeholder"
                :disabled="disabled || locked"
                :readonly="readonly || locked"
                :required="required"
                :aria-invalid="error ? 'true' : undefined"
                :aria-describedby="error && id ? `${id}-error` : hint && id ? `${id}-hint` : undefined"
                class="w-full h-[var(--control-md)] rounded-[var(--radius-sm)] border bg-[var(--bg-surface)] text-[13px] text-[var(--text-primary)] placeholder:text-[var(--text-muted)] transition focus:outline-none focus:ring-2 disabled:bg-[var(--bg-subtle)] disabled:text-[var(--text-secondary)] disabled:cursor-not-allowed read-only:bg-[var(--bg-subtle)] read-only:text-[var(--text-secondary)]"
                :class="[
                    error
                        ? 'border-[var(--danger-border)] focus:ring-[var(--danger-fg)]/25'
                        : 'border-[var(--border-strong)] focus:border-[var(--brand-accent)] focus:ring-[var(--brand-accent)]/20',
                    $slots.prefix ? 'pl-8' : 'px-3',
                    $slots.suffix ? 'pr-8' : 'px-3',
                    tabularNums ? 'tabular-nums' : '',
                ]"
                @input="onInput"
            />

            <span v-if="$slots.suffix" class="absolute right-2.5 flex items-center text-[var(--text-muted)]">
                <slot name="suffix" />
            </span>
        </div>

        <p v-if="error" :id="id ? `${id}-error` : undefined" role="alert" class="text-[12px] text-[var(--danger-fg)]">
            {{ error }}
        </p>
        <p v-else-if="hint" :id="id ? `${id}-hint` : undefined" class="text-[11.5px] text-[var(--text-muted)]">
            {{ hint }}
        </p>
    </div>
</template>
