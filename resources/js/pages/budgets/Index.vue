<script setup lang="ts">
import {
    AccountingNumber,
    AlertDialog,
    Badge,
    Button,
    Card,
    CurrencyInput,
    DataTable,
    DonutChart,
    FiscalPeriodSelector,
    GroupedBarChart,
    Input,
    Modal,
    StatCard,
    Tabs,
    Tooltip,
    UiAlert,
    UiProgress,
    UiSelect,
    type DataTableColumn,
    type FiscalPeriodValue,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BudgetPeriodType, BudgetRow, BudgetSummary, CategoryOption, SharedData } from '@/types';
import { formatRupiah, formatRupiahCompact } from '@/utils/format';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Copy, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    summary: BudgetSummary;
    categories: CategoryOption[];
    filters: {
        period_type: BudgetPeriodType;
        period_key: string;
    };
}>();

const page = usePage<SharedData>();
const isBendahara = computed(() => page.props.auth.user?.role === 'bendahara' || page.props.auth.user?.role === 'admin');
const isNavigating = ref(false);
const copyingPrevious = ref(false);
const sortBy = ref<string | null>('usage_pct');
const sortDir = ref<'asc' | 'desc'>('desc');

const okCount = computed(() =>
    props.summary.ok_count ?? Math.max(0, props.summary.rows.length - props.summary.warning_count - props.summary.exceeded_count),
);

const totalBudgetSubtitle = computed(() => {
    const unbudgetedCount = props.summary.unbudgeted_count ?? props.summary.unbudgeted.length;
    if (unbudgetedCount > 0) {
        return `${props.summary.rows.length} kategori berpagu · ${unbudgetedCount} belum dianggarkan`;
    }
    return `${props.summary.rows.length} kategori berpagu`;
});

const remainingBudgetSubtitle = computed(() => {
    if (props.summary.total_remaining < 0) {
        return `Terlampaui ${formatRupiah(Math.abs(props.summary.total_remaining))}`;
    }
    if (
        props.summary.daily_remaining_allowance !== null &&
        props.summary.daily_remaining_allowance !== undefined &&
        props.summary.remaining_days
    ) {
        return `±${formatRupiah(props.summary.daily_remaining_allowance)}/hari (${props.summary.remaining_days} hari tersisa)`;
    }
    return undefined;
});

const usagePctSubtitle = computed(() => {
    const parts = [
        `${okCount.value} aman`,
        `${props.summary.warning_count} mendekati`,
        `${props.summary.exceeded_count} terlampaui`,
    ];
    if (props.summary.month_progress_pct !== null && props.summary.month_progress_pct !== undefined) {
        parts.push(`Waktu bulan ${props.summary.month_progress_pct}%`);
    }
    return parts.join(' · ');
});

const canCopyPrevious = computed(
    () => isBendahara.value && (props.summary.prev_budget_count ?? 0) > 0,
);

const modeTabs = [
    { key: 'monthly', label: 'Bulanan' },
    { key: 'yearly', label: 'Tahunan' },
];

const columns = computed<DataTableColumn[]>(() => {
    const base: DataTableColumn[] = [
        { key: 'category_name', label: 'Kategori', sortable: true },
        { key: 'budget_amount', label: 'Anggaran', align: 'right', sortable: true },
        { key: 'realized_amount', label: 'Realisasi', align: 'right', sortable: true },
        { key: 'remaining_amount', label: 'Sisa', align: 'right', sortable: true },
        { key: 'usage_pct', label: 'Serapan', width: '190px', sortable: true },
        { key: 'status', label: 'Status', width: '145px', sortable: true },
    ];
    if (isBendahara.value) {
        base.push({ key: 'actions', label: 'Aksi', align: 'right', width: '130px' });
    }
    return base;
});

const tableRows = computed(() => props.summary.rows as unknown as Record<string, unknown>[]);
const asBudgetRow = (row: Record<string, unknown>) => row as unknown as BudgetRow;

const budgetBarCategories = computed(() =>
    props.summary.rows.map((item) => item.category_name),
);
const budgetBarSeries = computed(() => [
    { name: 'Pagu Anggaran', data: props.summary.rows.map((item) => item.budget_amount), color: '#266df0' },
    { name: 'Realisasi', data: props.summary.rows.map((item) => item.realized_amount), color: '#f43f5e' },
]);
const realizedDonutItems = computed(() =>
    props.summary.rows
        .filter((item) => item.realized_amount > 0)
        .map((item) => ({
            label: item.category_name,
            value: item.realized_amount,
            sublabel: `${item.usage_pct}% dari pagu`,
        })),
);
const exceededItems = computed(() => props.summary.rows.filter((item) => item.usage_pct > 100));

const fiscalValue = computed<FiscalPeriodValue>(() => {
    if (props.filters.period_type === 'monthly') {
        const [yearStr, monthStr] = props.filters.period_key.split('-');
        return { year: Number(yearStr) || new Date().getFullYear(), month: Number(monthStr) || 1 };
    }
    return { year: Number(props.filters.period_key) || new Date().getFullYear(), month: 1 };
});

const currentYear = computed(() => Number(props.filters.period_key.slice(0, 4)) || new Date().getFullYear());

const categoryOptions = computed(() =>
    props.categories.map((cat) => ({
        value: String(cat.id),
        label: cat.name,
    })),
);

function navigatePeriod(nextType: BudgetPeriodType, nextKey: string) {
    router.get(
        '/anggaran',
        { period_type: nextType, period_key: nextKey },
        {
            preserveState: true,
            preserveScroll: true,
            onStart: () => { isNavigating.value = true; },
            onFinish: () => { isNavigating.value = false; },
        },
    );
}

function copyFromPrevious() {
    copyingPrevious.value = true;
    router.post(
        route('budgets.copy-previous'),
        {
            period_type: props.filters.period_type,
            period_key: props.filters.period_key,
        },
        {
            preserveScroll: true,
            onFinish: () => { copyingPrevious.value = false; },
        },
    );
}

function onModeChange(next: string) {
    const type = next as BudgetPeriodType;
    const now = new Date();
    const key = type === 'yearly'
        ? String(currentYear.value)
        : `${currentYear.value}-${String(now.getMonth() + 1).padStart(2, '0')}`;
    navigatePeriod(type, key);
}

function onMonthChange(val: FiscalPeriodValue) {
    const m = String(val.month ?? 1).padStart(2, '0');
    navigatePeriod('monthly', `${val.year}-${m}`);
}

function shiftYear(delta: number) {
    navigatePeriod('yearly', String(currentYear.value + delta));
}

function statusMeta(status: BudgetRow['status']): { label: string; badge: 'success' | 'warning' | 'danger'; progress: 'success' | 'warning' | 'danger' } {
    if (status === 'exceeded') return { label: 'Melebihi Anggaran', badge: 'danger', progress: 'danger' };
    if (status === 'warning') return { label: 'Mendekati Batas', badge: 'warning', progress: 'warning' };
    return { label: 'Aman', badge: 'success', progress: 'success' };
}

const showModal = ref(false);
const editingRow = ref<BudgetRow | null>(null);
const deletingRow = ref<BudgetRow | null>(null);

const form = useForm({
    category_id: '' as number | '',
    period_type: props.filters.period_type as BudgetPeriodType,
    period_key: props.filters.period_key,
    amount: 0,
    notes: '',
});

function openCreate(prefillCategoryId?: number) {
    editingRow.value = null;
    form.clearErrors();
    form.category_id = prefillCategoryId ?? props.categories[0]?.id ?? '';
    form.period_type = props.filters.period_type;
    form.period_key = props.filters.period_key;
    form.amount = 0;
    form.notes = '';
    showModal.value = true;
}

function openEdit(row: BudgetRow) {
    editingRow.value = row;
    form.clearErrors();
    form.category_id = row.category_id;
    form.period_type = props.filters.period_type;
    form.period_key = props.filters.period_key;
    form.amount = row.budget_amount;
    form.notes = row.notes ?? '';
    showModal.value = true;
}

function submitBudget() {
    form.period_type = props.filters.period_type;
    form.period_key = props.filters.period_key;
    form.post(route('budgets.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false;
        },
    });
}

function confirmDelete() {
    if (!deletingRow.value) return;
    const id = deletingRow.value.id;
    deletingRow.value = null;
    router.delete(route('budgets.destroy', { budget: id }), { preserveScroll: true });
}
</script>

<template>
    <Head :title="`Anggaran & Realisasi ${summary.period_label} · Buku Kas Sekolah`" />

    <AppLayout
        title="Anggaran & Realisasi"
        icon="safe"
        :breadcrumbs="[{ label: 'Anggaran & Realisasi' }]"
    >
        <div class="p-4 md:p-5 space-y-5">
            <!-- Page Header & Action Bar -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-[16px] font-semibold text-[var(--text-primary)]">
                        Anggaran vs Realisasi · {{ summary.period_label }}
                    </h1>
                    <p class="text-[12.5px] text-[var(--text-secondary)]">
                        Realisasi dihitung dari pengeluaran aktif (tidak termasuk transaksi batal dan transfer antar akun).
                    </p>
                </div>

                <div v-if="isBendahara" class="flex flex-wrap items-center gap-2">
                    <Button
                        v-if="canCopyPrevious"
                        variant="secondary"
                        size="sm"
                        :loading="copyingPrevious"
                        @click="copyFromPrevious"
                    >
                        <template #icon-left>
                            <Copy class="w-3.5 h-3.5" aria-hidden="true" />
                        </template>
                        Salin Pagu {{ summary.prev_period_label }}
                    </Button>
                    <Button variant="primary" size="sm" @click="openCreate()">
                        <template #icon-left>
                            <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                        </template>
                        Atur Anggaran
                    </Button>
                </div>
            </div>

            <!-- Filter Strip: Mode Bulanan / Tahunan & Pemilih Periode -->
            <div class="flex flex-wrap items-center justify-between gap-3 p-3 rounded-[var(--radius-md)] border border-[var(--border-default)] bg-[var(--bg-surface)]">
                <Tabs
                    :model-value="filters.period_type"
                    variant="pills"
                    :items="modeTabs"
                    @update:model-value="onModeChange"
                />

                <FiscalPeriodSelector
                    v-if="filters.period_type === 'monthly'"
                    :model-value="fiscalValue"
                    mode="month"
                    hide-open-status
                    locked-label="Bulan Dikunci"
                    @update:model-value="onMonthChange"
                />

                <div v-else class="inline-flex items-center gap-2">
                    <Button variant="secondary" size="sm" aria-label="Tahun sebelumnya" @click="shiftYear(-1)">
                        <ChevronLeft class="w-4 h-4" aria-hidden="true" />
                    </Button>
                    <span class="min-w-[90px] text-center text-[13.5px] font-semibold font-sans tabular-nums">
                        Tahun {{ currentYear }}
                    </span>
                    <Button variant="secondary" size="sm" aria-label="Tahun berikutnya" @click="shiftYear(1)">
                        <ChevronRight class="w-4 h-4" aria-hidden="true" />
                    </Button>
                </div>
            </div>

            <!-- Peringatan Cepat bila ada kategori mendekati/melebihi batas -->
            <UiAlert v-if="summary.exceeded_count > 0" variant="danger" title="Ada Kategori Melebihi Anggaran">
                Terdapat <strong>{{ summary.exceeded_count }}</strong> kategori yang realisasinya sudah mencapai atau melampaui 100% anggaran pada {{ summary.period_label }}.
            </UiAlert>
            <UiAlert v-else-if="summary.warning_count > 0" variant="warning" title="Ada Kategori Mendekati Batas">
                Terdapat <strong>{{ summary.warning_count }}</strong> kategori yang serapan anggarannya sudah mencapai 80% atau lebih pada {{ summary.period_label }}.
            </UiAlert>

            <!-- 4 Kartu KPI Kontekstual Anggaran -->
            <div
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 transition-opacity duration-150"
                :class="isNavigating ? 'opacity-60 pointer-events-none' : ''"
            >
                <StatCard
                    title="Total Anggaran"
                    :value="formatRupiah(summary.total_budget)"
                    :numeric-value="summary.total_budget"
                    :format-numeric="formatRupiah"
                    :subtitle="totalBudgetSubtitle"
                    tone="brand"
                    sticker="safe"
                />
                <StatCard
                    title="Realisasi"
                    :value="formatRupiah(summary.total_realized)"
                    :numeric-value="summary.total_realized"
                    :format-numeric="formatRupiah"
                    :trend="summary.realized_change_pct ?? undefined"
                    :trend-label="summary.prev_period_label && summary.realized_change_pct !== null && summary.realized_change_pct !== undefined ? `dari ${summary.prev_period_label}` : undefined"
                    :sparkline="summary.realized_sparkline"
                    invert-trend
                    tone="danger"
                    sticker="minus-circle"
                />
                <StatCard
                    title="Sisa Anggaran"
                    :value="formatRupiah(summary.total_remaining)"
                    :numeric-value="summary.total_remaining"
                    :format-numeric="formatRupiah"
                    :subtitle="remainingBudgetSubtitle"
                    :tone="summary.total_remaining < 0 ? 'danger' : 'success'"
                    sticker="wallet"
                />
                <StatCard
                    title="Serapan Total"
                    :value="`${summary.overall_pct}%`"
                    :numeric-value="summary.overall_pct"
                    :format-numeric="(val) => `${Number(val.toFixed(1)).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 1 })}%`"
                    :subtitle="usagePctSubtitle"
                    :tone="summary.overall_pct >= 100 ? 'danger' : summary.overall_pct >= 80 ? 'warning' : 'neutral'"
                    sticker="dashboard"
                />
            </div>

            <!-- Visualisasi Anggaran vs Realisasi & Distribusi -->
            <div v-if="summary.rows.length > 0" class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <section class="lg:col-span-2 border border-[var(--border-default)] rounded-[var(--radius-lg)] bg-[var(--bg-surface)] p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">Perbandingan Pagu vs Realisasi</h2>
                            <p class="text-[11.5px] text-[var(--text-muted)]">Arahkan kursor ke batang untuk melihat nominal pagu, realisasi, dan sisa pagu.</p>
                        </div>
                    </div>

                    <GroupedBarChart
                        :categories="budgetBarCategories"
                        :series="budgetBarSeries"
                        :height="210"
                        :format-value="formatRupiah"
                        :format-axis="formatRupiahCompact"
                        show-net-diff
                        empty-text="Belum ada kategori anggaran pada periode ini."
                    />

                    <div v-if="exceededItems.length > 0" class="pt-2 border-t border-[var(--border-subtle)] flex flex-wrap items-center gap-2 text-[11.5px] text-[var(--danger-fg)]">
                        <span class="font-medium">Melebihi 100%:</span>
                        <span
                            v-for="item in exceededItems"
                            :key="`over-${item.id}`"
                            class="inline-flex items-center gap-1 rounded-[var(--radius-sm)] border border-[var(--danger-border)] bg-[var(--danger-bg)] px-2 py-0.5 font-sans tabular-nums"
                        >
                            {{ item.category_name }}: <strong>{{ item.usage_pct }}%</strong>
                        </span>
                    </div>
                </section>

                <section class="border border-[var(--border-default)] rounded-[var(--radius-lg)] bg-[var(--bg-surface)] p-4 space-y-3">
                    <div>
                        <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">Distribusi Realisasi</h2>
                        <p class="text-[11.5px] text-[var(--text-muted)]">Porsi pengeluaran aktual tiap kategori berpagu.</p>
                    </div>

                    <DonutChart
                        :items="realizedDonutItems"
                        center-label="Realisasi"
                        :format-value="formatRupiah"
                        :size="152"
                        :thickness="20"
                        empty-text="Belum ada realisasi anggaran pada periode ini."
                    />
                </section>
            </div>

            <!-- Tabel Anggaran vs Realisasi -->
            <DataTable
                v-model:sort-by="sortBy"
                v-model:sort-dir="sortDir"
                :columns="columns"
                :rows="tableRows"
                row-key="id"
                client-side
                :searchable="false"
                empty-title="Belum ada anggaran pada periode ini"
                empty-description="Atur pagu anggaran per kategori pengeluaran agar realisasi dan peringatan serapan terpantau otomatis."
                empty-sticker="safe"
            >
                <template v-if="isBendahara" #empty>
                    <div class="flex flex-wrap items-center justify-center gap-2">
                        <Button
                            v-if="canCopyPrevious"
                            variant="secondary"
                            size="sm"
                            :loading="copyingPrevious"
                            @click="copyFromPrevious"
                        >
                            <template #icon-left>
                                <Copy class="w-3.5 h-3.5" aria-hidden="true" />
                            </template>
                            Salin Pagu {{ summary.prev_period_label }}
                        </Button>
                        <Button variant="primary" size="sm" @click="openCreate()">
                            <template #icon-left>
                                <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                            </template>
                            Atur Anggaran Pertama
                        </Button>
                    </div>
                </template>

                <template #cell-category_name="{ row }">
                    <div>
                        <span class="font-medium text-[var(--text-primary)]">{{ asBudgetRow(row).category_name }}</span>
                        <span v-if="asBudgetRow(row).notes" class="block text-[11px] text-[var(--text-muted)]">
                            {{ asBudgetRow(row).notes }}
                        </span>
                    </div>
                </template>

                <template #cell-budget_amount="{ row }">
                    <AccountingNumber :value="asBudgetRow(row).budget_amount" bold class="w-full" />
                </template>

                <template #cell-realized_amount="{ row }">
                    <AccountingNumber :value="asBudgetRow(row).realized_amount" color-mode="expense" bold class="w-full" />
                </template>

                <template #cell-remaining_amount="{ row }">
                    <AccountingNumber
                        :value="asBudgetRow(row).remaining_amount"
                        negative-format="minus"
                        :color-mode="asBudgetRow(row).remaining_amount < 0 ? 'expense' : 'income'"
                        bold
                        class="w-full"
                    />
                </template>

                <template #cell-usage_pct="{ row }">
                    <div class="min-w-[150px]">
                        <UiProgress
                            :value="asBudgetRow(row).usage_pct"
                            :variant="statusMeta(asBudgetRow(row).status).progress"
                            show-actual-value
                            :max-decimals="1"
                        />
                    </div>
                </template>

                <template #cell-status="{ row }">
                    <Badge :variant="statusMeta(asBudgetRow(row).status).badge" size="sm" dot>
                        {{ statusMeta(asBudgetRow(row).status).label }}
                    </Badge>
                </template>

                <template #cell-actions="{ row }">
                    <div class="inline-flex items-center justify-end gap-1 whitespace-nowrap">
                        <Tooltip text="Ubah anggaran">
                            <Button size="icon" variant="ghost" class="!h-7 !w-7" aria-label="Ubah anggaran" @click="openEdit(asBudgetRow(row))">
                                <Pencil class="w-3.5 h-3.5" aria-hidden="true" />
                            </Button>
                        </Tooltip>
                        <Tooltip text="Hapus anggaran">
                            <Button size="icon" variant="ghost" class="!h-7 !w-7 text-[var(--danger-fg)] hover:bg-[var(--danger-bg)]" aria-label="Hapus anggaran" @click="deletingRow = asBudgetRow(row)">
                                <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
                            </Button>
                        </Tooltip>
                    </div>
                </template>
            </DataTable>

            <!-- Kategori Pengeluaran Tanpa Anggaran -->
            <Card v-if="summary.unbudgeted.length > 0" variant="bordered" padding="md">
                <template #header>
                    <div>
                        <h2 class="text-[13.5px] font-semibold text-[var(--text-primary)]">
                            Pengeluaran Tanpa Anggaran ({{ summary.unbudgeted.length }})
                        </h2>
                        <p class="text-[11.5px] text-[var(--text-secondary)]">
                            Kategori berikut sudah mencatat pengeluaran pada {{ summary.period_label }}, namun belum memiliki batas anggaran.
                        </p>
                    </div>
                </template>

                <div class="divide-y divide-[var(--border-subtle)] -my-1">
                    <div
                        v-for="item in summary.unbudgeted"
                        :key="item.category_id"
                        class="py-2.5 flex flex-wrap items-center justify-between gap-2 text-[13px]"
                    >
                        <span class="font-medium text-[var(--text-primary)]">{{ item.category_name }}</span>
                        <div class="flex items-center gap-3">
                            <AccountingNumber :value="item.realized_amount" color-mode="expense" bold />
                            <Button
                                v-if="isBendahara"
                                size="xs"
                                variant="secondary"
                                @click="openCreate(item.category_id)"
                            >
                                Buat Anggaran
                            </Button>
                        </div>
                    </div>
                </div>
            </Card>
        </div>

        <!-- Modal Atur Anggaran -->
        <Modal
            :open="showModal"
            :title="editingRow ? `Ubah Anggaran · ${editingRow.category_name}` : `Atur Anggaran (${summary.period_label})`"
            size="sm"
            @close="showModal = false"
        >
            <form id="budget-form" class="space-y-4" @submit.prevent="submitBudget">
                <UiSelect
                    id="budget-category"
                    :model-value="String(form.category_id)"
                    :options="categoryOptions"
                    label="Kategori Pengeluaran"
                    required
                    searchable
                    :disabled="editingRow !== null"
                    :error="form.errors.category_id"
                    @update:model-value="(val) => (form.category_id = val ? Number(val) : '')"
                />

                <CurrencyInput
                    id="budget-amount"
                    v-model="form.amount"
                    label="Batas Anggaran (Rp)"
                    required
                    :min="0"
                    :error="form.errors.amount"
                />

                <Input
                    id="budget-notes"
                    v-model="form.notes"
                    label="Catatan (Opsional)"
                    :maxlength="300"
                    placeholder="Contoh: Alokasi RKAS Triwulan IV"
                    :error="form.errors.notes"
                />
            </form>

            <template #footer>
                <Button variant="secondary" @click="showModal = false">Batal</Button>
                <Button type="submit" form="budget-form" variant="primary" :loading="form.processing">
                    Simpan Anggaran
                </Button>
            </template>
        </Modal>

        <AlertDialog
            :open="deletingRow !== null"
            title="Hapus Anggaran Kategori?"
            :description="deletingRow ? `Anggaran untuk &quot;${deletingRow.category_name}&quot; pada ${summary.period_label} akan dihapus. Transaksi tetap aman.` : ''"
            confirm-label="Ya, Hapus"
            @cancel="deletingRow = null"
            @confirm="confirmDelete"
        />
    </AppLayout>
</template>
