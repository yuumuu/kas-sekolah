<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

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
const expandedId = ref<number | null>(null);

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
    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        timeZone: 'Asia/Jakarta',
    }).format(d) + ' WIB';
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
            <div>
                <label for="audit-user" class="block text-[11px] font-medium text-[var(--text-muted)] mb-1">Pelaku</label>
                <select id="audit-user" v-model="userId" class="attio-input min-h-[32px] py-1 min-w-[140px]">
                    <option value="">Semua Pengguna</option>
                    <option v-for="u in users" :key="u.id" :value="String(u.id)">{{ u.name }}</option>
                </select>
            </div>
            <div>
                <label for="audit-entity" class="block text-[11px] font-medium text-[var(--text-muted)] mb-1">Entitas</label>
                <select id="audit-entity" v-model="entityType" class="attio-input min-h-[32px] py-1 min-w-[140px]">
                    <option value="">Semua Entitas</option>
                    <option v-for="e in entityTypes" :key="e.value" :value="e.value">{{ e.label }}</option>
                </select>
            </div>
            <div>
                <label for="audit-action" class="block text-[11px] font-medium text-[var(--text-muted)] mb-1">Aksi</label>
                <select id="audit-action" v-model="action" class="attio-input min-h-[32px] py-1 min-w-[170px]">
                    <option value="">Semua Aksi</option>
                    <option v-for="act in actions" :key="act" :value="act">{{ act }}</option>
                </select>
            </div>
            <div>
                <label for="audit-from" class="block text-[11px] font-medium text-[var(--text-muted)] mb-1">Dari Tanggal</label>
                <input id="audit-from" v-model="dateFrom" type="date" class="attio-input min-h-[32px] py-1 tabular-nums" />
            </div>
            <div>
                <label for="audit-to" class="block text-[11px] font-medium text-[var(--text-muted)] mb-1">Sampai Tanggal</label>
                <input id="audit-to" v-model="dateTo" type="date" class="attio-input min-h-[32px] py-1 tabular-nums" />
            </div>
            <div class="flex items-center gap-1.5">
                <button type="submit" class="attio-btn-primary">Terapkan</button>
                <button type="button" class="attio-btn-secondary" @click="resetFilter">Reset</button>
            </div>
        </form>

        <!-- Tabel Audit Log -->
        <div class="flex-1 overflow-x-auto bg-[var(--bg-canvas)]">
            <table class="attio-grid">
                <thead>
                    <tr>
                        <th class="w-[165px]">Waktu (WIB)</th>
                        <th class="w-[150px]">Pelaku</th>
                        <th class="w-[150px]">Entitas</th>
                        <th class="w-[200px]">Aksi</th>
                        <th class="w-[110px]">IP</th>
                        <th class="w-[110px] text-right">Perubahan</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="logs.data.length === 0">
                        <td colspan="6" class="py-12 text-center text-[var(--text-muted)]">
                            Tidak ada catatan audit yang cocok dengan filter.
                        </td>
                    </tr>
                    <template v-for="row in logs.data" :key="row.id">
                        <tr>
                            <td class="tabular-nums whitespace-nowrap text-[12px]">{{ formatDateTimeWib(row.created_at) }}</td>
                            <td class="font-medium">
                                {{ row.actor_name }}
                                <span v-if="row.actor_role" class="block text-[11px] text-[var(--text-muted)] font-normal">
                                    {{ row.actor_role === 'bendahara' ? 'Bendahara' : 'Pembaca' }}
                                </span>
                            </td>
                            <td class="font-mono text-[12px] text-[var(--text-secondary)]">
                                {{ row.entity_label }} #{{ row.entity_id }}
                            </td>
                            <td>
                                <span class="inline-flex items-center rounded border border-[var(--border-default)] bg-[var(--bg-subtle)] px-2 py-0.5 font-mono text-[11.5px]">
                                    {{ row.action }}
                                </span>
                            </td>
                            <td class="font-mono text-[11.5px] text-[var(--text-muted)]">{{ row.ip || '—' }}</td>
                            <td class="text-right">
                                <button
                                    type="button"
                                    class="attio-btn-secondary min-h-[26px] py-0.5 px-2 text-[11.5px]"
                                    @click="expandedId = expandedId === row.id ? null : row.id"
                                >
                                    {{ expandedId === row.id ? 'Tutup' : 'Lihat Detail' }}
                                </button>
                            </td>
                        </tr>
                        <tr v-if="expandedId === row.id" class="bg-[var(--bg-subtle)]/60">
                            <td colspan="6" class="p-3">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 font-mono text-[11.5px]">
                                    <div class="rounded border border-[var(--border-default)] bg-[var(--bg-surface)] p-2.5 overflow-x-auto">
                                        <div class="font-sans text-[11px] font-semibold text-[var(--text-muted)] mb-1">Nilai Lama</div>
                                        <pre v-if="row.old_values" class="whitespace-pre-wrap break-all">{{ JSON.stringify(row.old_values, null, 2) }}</pre>
                                        <span v-else class="font-sans text-[var(--text-muted)]">—</span>
                                    </div>
                                    <div class="rounded border border-[var(--border-default)] bg-[var(--bg-surface)] p-2.5 overflow-x-auto">
                                        <div class="font-sans text-[11px] font-semibold text-[var(--text-muted)] mb-1">Nilai Baru</div>
                                        <pre v-if="row.new_values" class="whitespace-pre-wrap break-all">{{ JSON.stringify(row.new_values, null, 2) }}</pre>
                                        <span v-else class="font-sans text-[var(--text-muted)]">—</span>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <!-- Paginasi -->
        <footer class="sticky bottom-0 z-10 min-h-[40px] flex flex-wrap items-center justify-between gap-2 px-4 py-1.5 border-t border-[var(--border-strong)] bg-[var(--bg-sidebar)] text-[12px]">
            <span class="text-[var(--text-secondary)] tabular-nums">
                Menampilkan {{ logs.from ?? 0 }}–{{ logs.to ?? 0 }} dari {{ logs.total }} catatan
            </span>
            <div class="flex flex-wrap items-center gap-1">
                <template v-for="(link, idx) in logs.links" :key="idx">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="px-2.5 py-1 rounded border text-[11.5px] transition"
                        :class="link.active
                            ? 'border-[var(--brand-accent)] bg-[var(--brand-accent-soft)] text-[var(--link-fg)] font-semibold'
                            : 'border-[var(--border-default)] bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:bg-[var(--bg-hover)]'"
                    >
                        <span v-html="link.label" />
                    </Link>
                    <span
                        v-else
                        class="px-2.5 py-1 rounded border border-[var(--border-subtle)] text-[11.5px] text-[var(--text-muted)] opacity-60"
                        v-html="link.label"
                    />
                </template>
            </div>
        </footer>
    </AppLayout>
</template>
