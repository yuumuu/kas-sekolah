<script setup lang="ts">
import {
    Badge,
    Button,
    Card,
    Tabs,
    Tooltip,
    UiEmptyState,
    UiPagination,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { AppNotificationItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Check, CheckCheck, ExternalLink } from 'lucide-vue-next';

const props = defineProps<{
    notifications: {
        data: AppNotificationItem[];
        current_page: number;
        last_page: number;
        total: number;
    };
    unreadCount: number;
    filter: 'all' | 'unread';
}>();

const filterTabs = [
    { key: 'all', label: 'Semua' },
    { key: 'unread', label: 'Belum Dibaca' },
];

function switchFilter(next: string) {
    router.get('/notifikasi', next === 'unread' ? { filter: 'unread' } : {}, {
        preserveState: true,
        preserveScroll: true,
    });
}

function goToPage(pageNumber: number) {
    const query: Record<string, string | number> = {};
    if (props.filter === 'unread') query.filter = 'unread';
    if (pageNumber > 1) query.page = pageNumber;
    router.get('/notifikasi', query, { preserveState: true, preserveScroll: false });
}

function markOneRead(item: AppNotificationItem, redirect = false) {
    router.post(
        `/notifikasi/${item.id}/read`,
        redirect && item.link_url ? { redirect_to: item.link_url } : {},
        { preserveScroll: true },
    );
}

function markAllRead() {
    router.post('/notifikasi/read-all', {}, { preserveScroll: true });
}

function badgeVariant(severity: AppNotificationItem['severity']): 'info' | 'success' | 'warning' | 'danger' {
    return severity;
}

function severityLabel(severity: AppNotificationItem['severity']): string {
    if (severity === 'danger') return 'Penting';
    if (severity === 'warning') return 'Peringatan';
    if (severity === 'success') return 'Selesai';
    return 'Info';
}

function formatDateTimeWib(iso: string | null): string {
    if (!iso) return '—';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return iso;
    return (
        new Intl.DateTimeFormat('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            timeZone: 'Asia/Jakarta',
        }).format(d) + ' WIB'
    );
}
</script>

<template>
    <Head title="Notifikasi · Buku Kas Sekolah" />

    <AppLayout
        title="Notifikasi"
        icon="audit"
        :breadcrumbs="[{ label: 'Notifikasi' }]"
    >
        <div class="p-4 md:p-5 max-w-4xl mx-auto w-full flex-1 flex flex-col space-y-4">
            <!-- Page Header & Action Bar -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-[16px] font-semibold text-[var(--text-primary)]">Pusat Notifikasi</h1>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">
                        <template v-if="unreadCount > 0">
                            Anda memiliki <strong class="font-sans tabular-nums">{{ unreadCount }}</strong> notifikasi belum dibaca.
                        </template>
                        <template v-else>
                            Semua notifikasi sudah dibaca.
                        </template>
                    </p>
                </div>

                <Button
                    v-if="unreadCount > 0"
                    variant="secondary"
                    size="sm"
                    @click="markAllRead"
                >
                    <template #icon-left>
                        <CheckCheck class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    Tandai Semua Dibaca
                </Button>
            </div>

            <Tabs
                :model-value="filter"
                variant="pills"
                :items="filterTabs"
                @update:model-value="switchFilter"
            />

            <Card v-if="notifications.data.length === 0" variant="bordered" padding="lg">
                <UiEmptyState
                    sticker="audit"
                    :title="filter === 'unread' ? 'Tidak ada notifikasi belum dibaca' : 'Belum ada notifikasi'"
                    description="Pemberitahuan anggaran, tutup periode, dan hasil pindai OCR akan muncul di sini."
                />
            </Card>

            <div v-else class="space-y-2.5 flex-1">
                <Card
                    v-for="item in notifications.data"
                    :key="item.id"
                    variant="bordered"
                    padding="md"
                    :class="!item.is_read ? 'border-[var(--brand-accent-border)] bg-[var(--brand-accent-soft)]/25' : ''"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1 min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    v-if="!item.is_read"
                                    class="w-2 h-2 rounded-full bg-[var(--brand-accent)] shrink-0"
                                    aria-label="Belum dibaca"
                                />
                                <Badge :variant="badgeVariant(item.severity)" size="sm">
                                    {{ severityLabel(item.severity) }}
                                </Badge>
                                <span class="text-[11.5px] text-[var(--text-muted)] font-sans tabular-nums">
                                    {{ formatDateTimeWib(item.created_at) }}
                                </span>
                            </div>
                            <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">
                                {{ item.title }}
                            </h2>
                            <p class="text-[12.5px] text-[var(--text-secondary)] leading-relaxed">
                                {{ item.message }}
                            </p>
                        </div>

                        <div class="flex items-center gap-1 shrink-0">
                            <Tooltip v-if="!item.is_read" text="Tandai sudah dibaca">
                                <Button
                                    size="icon"
                                    variant="ghost"
                                    class="!h-7 !w-7"
                                    aria-label="Tandai sudah dibaca"
                                    @click="markOneRead(item, false)"
                                >
                                    <Check class="w-3.5 h-3.5" aria-hidden="true" />
                                </Button>
                            </Tooltip>
                            <Tooltip v-if="item.link_url" text="Buka halaman terkait">
                                <Button
                                    size="icon"
                                    variant="secondary"
                                    class="!h-7 !w-7"
                                    aria-label="Buka halaman terkait"
                                    @click="markOneRead(item, true)"
                                >
                                    <ExternalLink class="w-3.5 h-3.5" aria-hidden="true" />
                                </Button>
                            </Tooltip>
                        </div>
                    </div>
                </Card>
            </div>

            <div v-if="notifications.last_page > 1" class="pt-2">
                <UiPagination
                    :current-page="notifications.current_page"
                    :total-pages="notifications.last_page"
                    :total-items="notifications.total"
                    @update:current-page="goToPage"
                />
            </div>
        </div>
    </AppLayout>
</template>
