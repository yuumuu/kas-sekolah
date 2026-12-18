<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Card } from '@/components/ui/kit';
import { Link } from '@inertiajs/vue3';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="flex min-h-svh flex-col items-center justify-center gap-6 bg-[var(--bg-sidebar)] p-6 md:p-10">
        <div class="flex w-full max-w-md flex-col gap-6">
            <Link :href="route('home')" class="flex items-center gap-2 self-center font-medium">
                <div class="flex h-9 w-9 items-center justify-center">
                    <AppLogoIcon class="size-9 fill-current text-[var(--text-primary)]" />
                </div>
            </Link>

            <Card variant="elevated" padding="lg">
                <div class="space-y-1 text-center mb-6">
                    <h1 class="text-lg font-semibold text-[var(--text-primary)]">{{ title }}</h1>
                    <p v-if="description" class="text-[12.5px] text-[var(--text-secondary)]">
                        {{ description }}
                    </p>
                </div>
                <slot />
            </Card>
        </div>
    </div>
</template>
