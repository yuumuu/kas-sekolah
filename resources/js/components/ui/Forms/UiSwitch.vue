<script setup lang="ts">
const props = withDefaults(
    defineProps<{
        modelValue: boolean;
        id?: string;
        label?: string;
        description?: string;
        disabled?: boolean;
    }>(),
    {
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: boolean): void;
}>();

function toggle() {
    if (props.disabled) return;
    emit('update:modelValue', !props.modelValue);
}
</script>

<template>
    <div
        class="inline-flex items-start gap-2.5 select-none"
        :class="disabled ? 'opacity-60 cursor-not-allowed' : ''"
    >
        <button
            :id="id"
            type="button"
            role="switch"
            :aria-checked="modelValue"
            :disabled="disabled"
            class="mt-0.5 relative inline-flex h-5 w-9 shrink-0 rounded-full border transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--brand-accent)] focus-visible:ring-offset-1 disabled:cursor-not-allowed"
            :class="modelValue
                ? 'bg-[var(--btn-primary-bg)] border-[var(--btn-primary-bg)]'
                : 'bg-[var(--bg-subtle)] border-[var(--border-strong)]'"
            @click="toggle"
        >
            <span
                class="pointer-events-none inline-block h-4 w-4 rounded-full bg-white shadow-attio-xs transform transition-transform mt-[1px]"
                :class="modelValue ? 'translate-x-[17px]' : 'translate-x-[1px]'"
            />
        </button>
        <div v-if="label || description" class="space-y-0.5 cursor-pointer" @click="toggle">
            <span v-if="label" class="block text-[13px] font-medium text-[var(--text-primary)] leading-snug">{{ label }}</span>
            <span v-if="description" class="block text-[12px] text-[var(--text-secondary)] leading-snug">{{ description }}</span>
        </div>
    </div>
</template>
