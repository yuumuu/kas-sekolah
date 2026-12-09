<script setup lang="ts">
import { X } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted } from 'vue';

const props = withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        side?: 'left' | 'right';
    }>(),
    {
        side: 'right',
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
    <div v-if="open" class="fixed inset-0 z-50 flex" :class="side === 'right' ? 'justify-end' : 'justify-start'" role="dialog" aria-modal="true" :aria-label="title">
        <div class="fixed inset-0 bg-black/40" @click="emit('close')" />
        <aside
            class="relative h-full w-full max-w-[340px] bg-[var(--bg-surface)] border-[var(--border-default)] shadow-attio-modal flex flex-col"
            :class="side === 'right' ? 'border-l' : 'border-r'"
        >
            <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-[var(--border-default)] bg-[var(--bg-sidebar)]">
                <h3 class="text-[14px] font-semibold text-[var(--text-primary)] truncate">{{ title }}</h3>
                <button
                    type="button"
                    class="w-8 h-8 rounded-[var(--radius-sm)] grid place-items-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]"
                    aria-label="Tutup panel"
                    @click="emit('close')"
                >
                    <X class="w-4 h-4" aria-hidden="true" />
                </button>
            </div>
            <div class="flex-1 overflow-y-auto p-4">
                <slot />
            </div>
            <div v-if="$slots.footer" class="px-4 py-3 border-t border-[var(--border-default)] bg-[var(--bg-sidebar)] flex justify-end gap-2">
                <slot name="footer" />
            </div>
        </aside>
    </div>
</template>
