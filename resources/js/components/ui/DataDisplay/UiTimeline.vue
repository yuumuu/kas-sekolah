<script setup lang="ts">
export interface UiTimelineItem {
    id: string | number;
    title: string;
    actor: string;
    timestamp: string;
    description?: string;
    tone?: 'neutral' | 'brand' | 'success' | 'warning' | 'danger';
}

defineProps<{
    items: UiTimelineItem[];
}>();

function dotTone(tone?: UiTimelineItem['tone']): string {
    return {
        neutral: 'bg-[var(--text-muted)]',
        brand: 'bg-[var(--brand-accent)]',
        success: 'bg-emerald-500',
        warning: 'bg-amber-500',
        danger: 'bg-rose-500',
    }[tone ?? 'neutral'];
}
</script>

<template>
    <ol class="relative border-l border-[var(--border-default)] ml-2 space-y-4">
        <li v-for="item in items" :key="item.id" class="pl-5 relative">
            <span
                class="w-2.5 h-2.5 rounded-full absolute -left-[5.5px] top-1.5 ring-4 ring-[var(--bg-surface)]"
                :class="dotTone(item.tone)"
                aria-hidden="true"
            />
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-[13px] font-semibold text-[var(--text-primary)]">{{ item.title }}</span>
                <span class="text-[11.5px] text-[var(--text-muted)] tabular-nums">{{ item.timestamp }}</span>
            </div>
            <p class="text-[12px] text-[var(--text-secondary)] mt-0.5">Oleh {{ item.actor }}</p>
            <p v-if="item.description" class="text-[12px] text-[var(--text-muted)] mt-1">{{ item.description }}</p>
        </li>
    </ol>
</template>
