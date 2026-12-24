<script setup lang="ts">
import {
    AccountingNumber,
    AlertDialog,
    Badge,
    Button,
    Card,
    CurrencyInput,
    DataTable,
    FiscalPeriodSelector,
    Input,
    Modal,
    StatCard,
    Tabs,
    UiAlert,
    UiProgress,
    UiSelect,
    type DataTableColumn,
    type FiscalPeriodValue,
} from '@/components/ui/kit';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BudgetPeriodType, BudgetRow, BudgetSummary, CategoryOption, SharedData } from '@/types';
import { formatRupiah } from '@/utils/format';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Plus } from 'lucide-vue-next';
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
const isBendahara = computed(() => page.props.auth.user?.role === 'bendahara');

const modeTabs = [
    { key: 'monthly', label: 'Bulanan' },
    { key: 'yearly', label: 'Tahunan' },
];

const columns = computed<DataTableColumn[]>(() => {
    const base: DataTableColumn[] = [
        { key: 'category_name', label: 'Kategori', sortable: true },
        { key: 'budget_amount', label: 'Anggaran', align: 'right', sortable: true },
        { key: 'realized_amount', label: 'Realisasi', align: 'right', sortable: true },
        { key: 'remaining_amount', label: 'Sisa', align: 'right' },
        { key: 'usage_pct', label: 'Serapan', width: '190px' },
        { key: 'status', label: 'Status', width: '145px' },
    ];
    if (isBendahara.value) {
        base.push({ key: 'actions', label: 'Aksi', align: 'right', width: '130px' });
    }
    return base;
});

const tableRows = computed(() => props.summary.rows as unknown as Record<string, unknown>[]);
const asBudgetRow = (row: Record<string, unknown>) => row as unknown as BudgetRow;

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
    router.get('/anggaran', { period_type: nextType, period_key: nextKey }, { preserveState: true, preserveScroll: true });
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

                <Button v-if="isBendahara" variant="primary" size="sm" @click="openCreate()">
                    <template #icon-left>
                        <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                    </template>
                    Atur Anggaran
                </Button>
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

            <!-- 4 Kartu KPI -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                <StatCard
                    title="Total Anggaran"
                    :value="formatRupiah(summary.total_budget)"
                    tone="brand"
                    sticker="safe"
                />
                <StatCard
                    title="Realisasi"
                    :value="formatRupiah(summary.total_realized)"
                    tone="danger"
                    sticker="minus-circle"
                />
                <StatCard
                    title="Sisa Anggaran"
                    :value="formatRupiah(summary.total_remaining)"
                    :tone="summary.total_remaining < 0 ? 'danger' : 'success'"
                    sticker="wallet"
                />
                <StatCard
                    title="Serapan Total"
                    :value="`${summary.overall_pct}%`"
                    :tone="summary.overall_pct >= 100 ? 'danger' : summary.overall_pct >= 80 ? 'warning' : 'neutral'"
                    sticker="dashboard"
                />
            </div>

            <!-- Tabel Anggaran vs Realisasi -->
            <DataTable
                :columns="columns"
                :rows="tableRows"
                row-key="id"
                :searchable="false"
                empty-title="Belum ada anggaran pada periode ini"
                empty-description="Atur pagu anggaran per kategori pengeluaran agar realisasi dan peringatan serapan terpantau otomatis."
                empty-sticker="safe"
            >
                <template v-if="isBendahara" #empty>
                    <Button variant="primary" size="sm" @click="openCreate()">
                        <template #icon-left>
                            <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                        </template>
                        Atur Anggaran Pertama
                    </Button>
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
                        />
                    </div>
                </template>

                <template #cell-status="{ row }">
                    <Badge :variant="statusMeta(asBudgetRow(row).status).badge" size="sm" dot>
                        {{ statusMeta(asBudgetRow(row).status).label }}
                    </Badge>
                </template>

                <template #cell-actions="{ row }">
                    <div class="inline-flex items-center justify-end gap-1.5 whitespace-nowrap">
                        <Button size="xs" variant="secondary" @click="openEdit(asBudgetRow(row))">Ubah</Button>
                        <Button size="xs" variant="danger" @click="deletingRow = asBudgetRow(row)">Hapus</Button>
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
