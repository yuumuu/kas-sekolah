<script setup lang="ts">
import AppIcon from '@/components/AppIcon.vue';
import type { AppIconName } from '@/components/iconRegistry';

withDefaults(
    defineProps<{
        title: string;
        description?: string;
        icon?: AppIconName;
    }>(),
    {
        icon: 'empty-folder',
    },
);
</script>

<template>
    <div class="py-12 px-4 text-center flex flex-col items-center gap-2.5">
        <AppIcon :name="icon" :size="58" />
        <h3 class="text-[14px] font-semibold text-[var(--text-primary)]">{{ title }}</h3>
        <p v-if="description" class="max-w-sm text-[12.5px] text-[var(--text-secondary)]">
            {{ description }}
        </p>
        <div v-if="$slots.action" class="pt-1">
            <slot name="action" />
        </div>
    </div>
</template>
