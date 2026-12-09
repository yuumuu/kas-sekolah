<script setup lang="ts">
import { AlertCircle, AlertTriangle, CheckCircle2, Info, X } from 'lucide-vue-next';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        open: boolean;
        variant?: 'info' | 'success' | 'warning' | 'danger';
        title: string;
        message?: string;
    }>(),
    {
        variant: 'info',
    },
);

const emit = defineEmits<{
    (e: 'close'): void;
}>();

const accentClass = computed(() => ({
    info: 'text-[var(--info-fg)]',
    success: 'text-[var(--success-fg)]',
    warning: 'text-[var(--warn-fg)]',
    danger: 'text-[var(--danger-fg)]',
}[props.variant]));

const iconComponent = computed(() => ({
    info: Info,
    success: CheckCircle2,
    warning: AlertTriangle,
    danger: AlertCircle,
}[props.variant]));
</script>

<template>
    <div
        v-if="open"
        role="status"
        aria-live="polite"
        class="fixed bottom-4 right-4 z-50 w-full max-w-sm flex items-start gap-2.5 rounded-[var(--radius-lg)] border border-[var(--border-strong)] bg-[var(--bg-surface)] p-3.5 shadow-attio-popover"
    >
        <component :is="iconComponent" class="w-4 h-4 shrink-0 mt-0.5" :class="accentClass" aria-hidden="true" />
        <div class="flex-1 min-w-0">
            <div class="text-[13px] font-semibold text-[var(--text-primary)]">{{ title }}</div>
            <p v-if="message" class="text-[12px] text-[var(--text-secondary)] mt-0.5">{{ message }}</p>
        </div>
        <button
            type="button"
            class="p-1 rounded text-[var(--text-muted)] hover:bg-[var(--bg-hover)] hover:text-[var(--text-primary)]"
            aria-label="Tutup notifikasi"
            @click="emit('close')"
        >
            <X class="w-3.5 h-3.5" aria-hidden="true" />
        </button>
    </div>
</template>
