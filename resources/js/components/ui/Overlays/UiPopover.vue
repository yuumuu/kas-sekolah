<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';

withDefaults(
    defineProps<{
        align?: 'left' | 'right';
    }>(),
    {
        align: 'left',
    },
);

const isOpen = ref(false);
const containerRef = ref<HTMLElement | null>(null);

function handleOutsideClick(event: MouseEvent) {
    if (isOpen.value && containerRef.value && !containerRef.value.contains(event.target as Node)) {
        isOpen.value = false;
    }
}

onMounted(() => document.addEventListener('mousedown', handleOutsideClick));
onBeforeUnmount(() => document.removeEventListener('mousedown', handleOutsideClick));
</script>

<template>
    <div ref="containerRef" class="relative inline-block">
        <div @click="isOpen = !isOpen">
            <slot name="trigger" :open="isOpen" />
        </div>
        <div
            v-if="isOpen"
            class="absolute z-40 mt-1.5 min-w-[220px] rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-2 shadow-attio-popover"
            :class="align === 'right' ? 'right-0' : 'left-0'"
        >
            <slot :close="() => (isOpen = false)" />
        </div>
    </div>
</template>
