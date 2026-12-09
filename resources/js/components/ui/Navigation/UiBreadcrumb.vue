<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';

export interface UiBreadcrumbEntry {
    label: string;
    href?: string;
}

defineProps<{
    items: UiBreadcrumbEntry[];
}>();
</script>

<template>
    <nav aria-label="Breadcrumb" class="flex items-center flex-wrap gap-1 text-[12.5px]">
        <template v-for="(item, idx) in items" :key="`${item.label}-${idx}`">
            <ChevronRight v-if="idx > 0" class="w-3.5 h-3.5 text-[var(--text-muted)] shrink-0" aria-hidden="true" />
            <Link
                v-if="item.href && idx < items.length - 1"
                :href="item.href"
                class="text-[var(--text-secondary)] hover:text-[var(--text-primary)] transition"
            >
                {{ item.label }}
            </Link>
            <span
                v-else
                :aria-current="idx === items.length - 1 ? 'page' : undefined"
                :class="idx === items.length - 1 ? 'font-semibold text-[var(--text-primary)]' : 'text-[var(--text-secondary)]'"
            >
                {{ item.label }}
            </span>
        </template>
    </nav>
</template>
