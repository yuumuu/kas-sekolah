<script setup lang="ts">
import {
    AuditDiffViewer,
    Badge,
    Button,
    DatePicker,
    ExpandableDataTable,
    UiSelect,
    type ExpandableColumn,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { RotateCcw } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface AuditRow {
    id: number;
    actor_name: string;
    actor_role: string | null;
    entity_type: string;
    entity_label: string;
    entity_id: number;
    action: string;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    ip: string | null;
    created_at: string | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

const props = defineProps<{
    logs: {
        data: AuditRow[];
        links: PaginationLink[];
        total: number;
        from: number | null;
        to: number | null;
    };
    users: Array<{ id: number; name: string }>;
    entityTypes: Array<{ value: string; label: string }>;
    actions: string[];
    filters: {
        user_id: number | null;
        entity_type: string;
        action: string;
        date_from: string;
        date_to: string;
    };
}>();

const userId = ref<string>(props.filters.user_id ? String(props.filters.user_id) : '');
const entityType = ref(props.filters.entity_type);
const action = ref(props.filters.action);
const dateFrom = ref(props.filters.date_from);
const dateTo = ref(props.filters.date_to);
const expandedKeys = ref<Array<string | number>>([]);

const columns: ExpandableColumn[] = [
    { key: 'created_at', label: 'Waktu (WIB)', width: '165px' },
    { key: 'actor_name', label: 'Pelaku', width: '150px' },
    { key: 'entity_label', label: 'Entitas', width: '150px' },
    { key: 'action', label: 'Aksi', width: '200px' },
    { key: 'ip', label: 'IP', width: '110px' },
];

const auditRows = computed(() => props.logs.data as unknown as Record<string, unknown>[]);
const asAuditRow = (row: Record<string, unknown>) => row as unknown as AuditRow;

function toggleExpanded(id: number) {
    expandedKeys.value = expandedKeys.value.includes(id) ? [] : [id];
}

const userOptions = computed(() => [
    { value: '', label: 'Semua Pengguna' },
    ...props.users.map((u) => ({ value: String(u.id), label: u.name })),
]);

const entityOptions = computed(() => [
    { value: '', label: 'Semua Entitas' },
    ...props.entityTypes.map((e) => ({ value: e.value, label: e.label })),
]);

const actionOptions = computed(() => [
    { value: '', label: 'Semua Aksi' },
    ...props.actions.map((act) => ({ value: act, label: act })),
]);

function applyFilter() {
    const query: Record<string, string> = {};
    if (userId.value) query.user_id = userId.value;
    if (entityType.value) query.entity_type = entityType.value;
    if (action.value) query.action = action.value;
    if (dateFrom.value) query.date_from = dateFrom.value;
    if (dateTo.value) query.date_to = dateTo.value;
    router.get('/audit-log', query, { preserveState: true, preserveScroll: true });
}

function resetFilter() {
    userId.value = '';
    entityType.value = '';
    action.value = '';
    dateFrom.value = '';
    dateTo.value = '';
    router.get('/audit-log');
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
    <Head title="Audit Log — Buku Kas Sekolah" />

    <AppLayout title="Audit Log" icon="audit">
        <!-- Strip Filter Attio (FR-AUD-04) -->
        <form
            class="flex flex-wrap items-end gap-2.5 px-4 py-3 border-b border-[var(--border-default)] bg-[var(--bg-canvas)] text-[12px]"
            @submit.prevent="applyFilter"
        >
            <div class="min-w-[155px]">
                <UiSelect id="audit-user" v-model="userId" :options="userOptions" label="Pelaku" />
            </div>
            <div class="min-w-[155px]">
                <UiSelect id="audit-entity" v-model="entityType" :options="entityOptions" label="Entitas" />
            </div>
            <div class="min-w-[180px]">
                <UiSelect id="audit-action" v-model="action" :options="actionOptions" label="Aksi" />
            </div>
            <div class="min-w-[155px]">
                <DatePicker
                    id="audit-from"
                    :model-value="dateFrom || null"
                    label="Dari Tanggal"
                    placeholder="Semua tanggal"
                    clearable
                    @update:model-value="(val) => (dateFrom = val ?? '')"
                />
            </div>
            <div class="min-w-[155px]">
                <DatePicker
                    id="audit-to"
                    :model-value="dateTo || null"
                    label="Sampai Tanggal"
                    placeholder="Semua tanggal"
                    clearable
                    :min-date="dateFrom || undefined"
                    @update:model-value="(val) => (dateTo = val ?? '')"
                />
            </div>
            <div class="flex items-center gap-1.5 pb-0.5">
                <Button type="submit" variant="primary" size="md">Terapkan</Button>
                <Button type="button" variant="secondary" size="md" @click="resetFilter">
                    <template #icon-left>
                        <RotateCcw class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    Reset
                </Button>
            </div>
        </form>

        <!-- Tabel Audit Log (ExpandableDataTable UI-Kit) -->
        <div class="flex-1 p-4 md:p-5 bg-[var(--bg-canvas)]">
            <ExpandableDataTable
                v-model:expanded-keys="expandedKeys"
                :columns="columns"
                :rows="auditRows"
                row-key="id"
                accordion
                sticky-actions
                actions-label="Perubahan"
                empty-title="Tidak ada catatan audit"
                empty-description="Tidak ada catatan audit yang cocok dengan filter yang dipilih."
                empty-sticker="audit"
            >
                <template #cell-created_at="{ row }">
                    <span class="font-sans tabular-nums whitespace-nowrap text-[12px]">
                        {{ formatDateTimeWib(asAuditRow(row).created_at) }}
                    </span>
                </template>

                <template #cell-actor_name="{ row }">
                    <div class="font-medium">
                        {{ asAuditRow(row).actor_name }}
                        <span v-if="asAuditRow(row).actor_role" class="block text-[11px] text-[var(--text-muted)] font-normal">
                            {{ asAuditRow(row).actor_role === 'bendahara' ? 'Bendahara' : 'Pembaca' }}
                        </span>
                    </div>
                </template>

                <template #cell-entity_label="{ row }">
                    <span class="font-sans tabular-nums text-[12px] text-[var(--text-secondary)]">
                        {{ asAuditRow(row).entity_label }} #{{ asAuditRow(row).entity_id }}
                    </span>
                </template>

                <template #cell-action="{ row }">
                    <Badge variant="neutral" size="sm">
                        {{ asAuditRow(row).action }}
                    </Badge>
                </template>

                <template #cell-ip="{ row }">
                    <span class="font-sans tabular-nums text-[11.5px] text-[var(--text-muted)]">
                        {{ asAuditRow(row).ip || '—' }}
                    </span>
                </template>

                <template #actions="{ row, expanded }">
                    <Button
                        size="xs"
                        variant="secondary"
                        @click="toggleExpanded(asAuditRow(row).id)"
                    >
                        {{ expanded ? 'Tutup' : 'Lihat Detail' }}
                    </Button>
                </template>

                <template #expanded="{ row }">
                    <AuditDiffViewer
                        :before="asAuditRow(row).old_values"
                        :after="asAuditRow(row).new_values"
                        :only-changed="false"
                    />
                </template>
            </ExpandableDataTable>
        </div>

        <!-- Paginasi -->
        <footer class="sticky bottom-0 z-10 min-h-[40px] flex flex-wrap items-center justify-between gap-2 px-4 py-1.5 border-t border-[var(--border-strong)] bg-[var(--bg-sidebar)] text-[12px]">
            <span class="text-[var(--text-secondary)] font-sans tabular-nums">
                Menampilkan {{ logs.from ?? 0 }}–{{ logs.to ?? 0 }} dari {{ logs.total }} catatan
            </span>
            <div class="flex flex-wrap items-center gap-1">
                <template v-for="(link, idx) in logs.links" :key="idx">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="px-2.5 py-1 rounded-[var(--radius-xs)] border text-[11.5px] font-sans tabular-nums transition"
                        :class="link.active
                            ? 'border-[var(--brand-accent)] bg-[var(--brand-accent-soft)] text-[var(--link-fg)] font-semibold'
                            : 'border-[var(--border-default)] bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)]'"
                    >
                        <span v-html="link.label" />
                    </Link>
                    <span
                        v-else
                        class="px-2.5 py-1 rounded-[var(--radius-xs)] border border-[var(--border-subtle)] text-[11.5px] font-sans tabular-nums text-[var(--text-muted)] opacity-60"
                        v-html="link.label"
                    />
                </template>
            </div>
        </footer>
    </AppLayout>
</template>
