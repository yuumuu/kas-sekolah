<script setup lang="ts">
import { X } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted } from 'vue';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        description?: string;
        size?: 'sm' | 'md' | 'lg';
    }>(),
    {
        size: 'md',
    },
);

const emit = defineEmits<{
    (e: 'close'): void;
}>();

function onKeydown(event: KeyboardEvent) {
    if (event.key === 'Escape' && props.open) {
        emit('close');
    }
}

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <div
        v-if="open"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        :aria-label="title"
    >
        <div class="absolute inset-0 bg-black/45" @click="emit('close')" />
        <div
            class="relative w-full rounded-[var(--radius-xl)] border border-[var(--border-default)] bg-[var(--bg-surface)] shadow-attio-modal overflow-hidden"
            :class="{
                'max-w-sm': size === 'sm',
                'max-w-lg': size === 'md',
                'max-w-2xl': size === 'lg',
            }"
        >
            <div class="flex items-start justify-between gap-3 px-5 py-4 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                <div>
                    <h3 class="text-[15px] font-semibold text-[var(--text-primary)]">{{ title }}</h3>
                    <p v-if="description" class="mt-0.5 text-[12.5px] text-[var(--text-secondary)]">{{ description }}</p>
                </div>
                <button
                    type="button"
                    class="w-8 h-8 rounded-[var(--radius-sm)] grid place-items-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]"
                    aria-label="Tutup dialog"
                    @click="emit('close')"
                >
                    <X class="w-4 h-4" aria-hidden="true" />
                </button>
            </div>
            <div class="p-5">
                <slot />
            </div>
            <div v-if="$slots.footer" class="px-5 py-3 border-t border-[var(--border-default)] bg-[var(--bg-sidebar)] flex justify-end gap-2">
                <slot name="footer" />
            </div>
        </div>
    </div>
</template>
