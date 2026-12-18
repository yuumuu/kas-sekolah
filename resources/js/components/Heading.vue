<script setup lang="ts">
import { Separator } from '@/components/ui/kit';

defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <div class="space-y-4">
        <div class="space-y-0.5">
            <h2 class="text-lg font-semibold tracking-tight text-[var(--text-primary)]">{{ title }}</h2>
            <p v-if="description" class="text-[12.5px] text-[var(--text-secondary)]">
                {{ description }}
            </p>
        </div>
        <Separator />
    </div>
</template>
