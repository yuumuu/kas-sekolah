<script setup lang="ts">
import { Button } from '@/components/ui/kit';
import { useAppearance } from '@/composables/useAppearance';
import { useTheme } from '@/composables/useTheme';
import { Monitor, Moon, Sun } from 'lucide-vue-next';

withDefaults(
    defineProps<{
        class?: string;
    }>(),
    {
        class: '',
    },
);

const { appearance, updateAppearance } = useAppearance();
const { setTheme } = useTheme();

const tabs = [
    { value: 'light', Icon: Sun, label: 'Terang' },
    { value: 'dark', Icon: Moon, label: 'Gelap' },
    { value: 'system', Icon: Monitor, label: 'Sistem' },
] as const;

function selectMode(value: 'light' | 'dark' | 'system') {
    updateAppearance(value);
    if (value === 'light' || value === 'dark') {
        setTheme(value);
    } else if (typeof window !== 'undefined' && typeof window.matchMedia === 'function') {
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        setTheme(prefersDark ? 'dark' : 'light');
    }
}
</script>

<template>
    <div
        class="inline-flex flex-wrap gap-1 rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-subtle)] p-1"
        :class="$props.class"
    >
        <Button
            v-for="{ value, Icon, label } in tabs"
            :key="value"
            size="sm"
            :variant="appearance === value ? 'secondary' : 'ghost'"
            :class="appearance === value ? 'shadow-attio-xs !text-[var(--text-primary)]' : ''"
            @click="selectMode(value)"
        >
            <template #icon-left>
                <component :is="Icon" class="w-3.5 h-3.5" aria-hidden="true" />
            </template>
            {{ label }}
        </Button>
    </div>
</template>
