<script setup lang="ts">
import { Button } from '@/components/ui/kit';
import { useTheme, type AppearanceMode } from '@/composables/useTheme';
import { Monitor, Moon, Sun } from 'lucide-vue-next';

withDefaults(
    defineProps<{
        class?: string;
    }>(),
    {
        class: '',
    },
);

const { appearance, setAppearance } = useTheme();

const tabs: ReadonlyArray<{ value: AppearanceMode; Icon: typeof Sun; label: string }> = [
    { value: 'light', Icon: Sun, label: 'Terang' },
    { value: 'dark', Icon: Moon, label: 'Gelap' },
    { value: 'system', Icon: Monitor, label: 'Sistem' },
];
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
            @click="setAppearance(value)"
        >
            <template #icon-left>
                <component :is="Icon" class="w-3.5 h-3.5" aria-hidden="true" />
            </template>
            {{ label }}
        </Button>
    </div>
</template>
