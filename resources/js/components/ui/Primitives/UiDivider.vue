<script setup lang="ts">
withDefaults(
    defineProps<{
        label?: string;
        orientation?: 'horizontal' | 'vertical';
    }>(),
    {
        label: undefined,
        orientation: 'horizontal',
    },
);
</script>

<template>
    <div
        v-if="orientation === 'vertical'"
        role="separator"
        aria-orientation="vertical"
        class="inline-block w-px h-5 bg-[var(--border-default)] align-middle"
    />
    <div v-else-if="label" role="separator" class="flex items-center gap-3 text-[11.5px] font-medium text-[var(--text-muted)]">
        <span class="flex-1 h-px bg-[var(--border-default)]" />
        <span>{{ label }}</span>
        <span class="flex-1 h-px bg-[var(--border-default)]" />
    </div>
    <hr v-else role="separator" class="border-0 h-px bg-[var(--border-default)]" />
</template>
