<script setup lang="ts">
import { useClickOutside } from '@/composables/useClickOutside';
import { useEscapeKey } from '@/composables/useEscapeKey';
import { useFloatingPosition } from '@/composables/useFloatingPosition';
import { Calendar, ChevronLeft, ChevronRight, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import {
    buildCalendarMatrix,
    DAY_NAMES_SHORT_ID,
    formatIsoShortId,
    getTodayIso,
    MONTH_NAMES_ID,
    parseIsoDate,
} from './calendarUtils';

const props = withDefaults(
    defineProps<{
        modelValue: string | null;
        id?: string;
        label?: string;
        placeholder?: string;
        hint?: string;
        error?: string;
        disabled?: boolean;
        required?: boolean;
        clearable?: boolean;
        minDate?: string;
        maxDate?: string;
        disabledDates?: (iso: string) => boolean;
    }>(),
    {
        placeholder: 'Pilih tanggal...',
        disabled: false,
        required: false,
        clearable: true,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: string | null): void;
}>();

const open = ref(false);
const initial = parseIsoDate(props.modelValue) ?? parseIsoDate(getTodayIso())!;
const viewYear = ref(initial.year);
const viewMonth = ref(initial.month);
const triggerRef = ref<HTMLElement | null>(null);
const floatingRef = ref<HTMLElement | null>(null);

const { style } = useFloatingPosition({
    triggerRef,
    floatingRef,
    open,
    placement: 'bottom',
    align: 'start',
    offset: 6,
});

const cells = computed(() => buildCalendarMatrix(viewYear.value, viewMonth.value));
const yearOptions = computed(() => {
    const base = new Date().getFullYear();
    const years: number[] = [];
    for (let y = base - 10; y <= base + 10; y++) years.push(y);
    return years;
});

function isDateDisabled(iso: string): boolean {
    if (props.minDate && iso < props.minDate) return true;
    if (props.maxDate && iso > props.maxDate) return true;
    if (props.disabledDates && props.disabledDates(iso)) return true;
    return false;
}

function shiftMonth(delta: number) {
    const d = new Date(viewYear.value, viewMonth.value + delta, 1);
    viewYear.value = d.getFullYear();
    viewMonth.value = d.getMonth();
}

function pick(iso: string) {
    if (isDateDisabled(iso)) return;
    emit('update:modelValue', iso);
    open.value = false;
}

function openPicker() {
    if (props.disabled) return;
    const parsed = parseIsoDate(props.modelValue);
    if (parsed) {
        viewYear.value = parsed.year;
        viewMonth.value = parsed.month;
    }
    open.value = !open.value;
}

useClickOutside([triggerRef, floatingRef], () => (open.value = false), open);
useEscapeKey(() => (open.value = false), open);
</script>

<template>
    <div class="space-y-1">
        <label v-if="label" :for="id" class="block text-[12px] font-medium text-[var(--text-secondary)]">
            {{ label }}<span v-if="required" class="ml-0.5 text-[var(--danger-fg)]" aria-hidden="true">*</span>
        </label>

        <div ref="triggerRef" class="relative">
            <button
                :id="id"
                type="button"
                :disabled="disabled"
                :aria-expanded="open"
                :aria-invalid="error ? 'true' : undefined"
                class="w-full h-[var(--control-md)] flex items-center justify-between gap-2 rounded-[var(--radius-sm)] border bg-[var(--bg-surface)] px-3 text-[13px] transition focus-visible:outline-none focus-visible:ring-2 disabled:bg-[var(--bg-subtle)] disabled:text-[var(--text-secondary)] disabled:cursor-not-allowed"
                :class="error
                    ? 'border-[var(--danger-border)] focus-visible:ring-[var(--danger-fg)]/25'
                    : 'border-[var(--border-strong)] focus-visible:border-[var(--brand-accent)] focus-visible:ring-[var(--brand-accent)]/20'"
                @click="openPicker"
            >
                <span class="inline-flex items-center gap-2 truncate">
                    <Calendar class="w-3.5 h-3.5 text-[var(--text-muted)] shrink-0" aria-hidden="true" />
                    <span class="tabular-nums" :class="modelValue ? 'text-[var(--text-primary)] font-medium' : 'text-[var(--text-muted)]'">
                        {{ modelValue ? formatIsoShortId(modelValue) : placeholder }}
                    </span>
                </span>
                <span
                    v-if="clearable && modelValue && !disabled"
                    role="button"
                    tabindex="-1"
                    aria-label="Hapus tanggal"
                    class="p-0.5 rounded hover:bg-[var(--bg-hover)] text-[var(--text-muted)]"
                    @click.stop="emit('update:modelValue', null)"
                >
                    <X class="w-3.5 h-3.5" aria-hidden="true" />
                </span>
            </button>

            <Teleport to="body">
                <div
                    v-if="open"
                    ref="floatingRef"
                    :style="style"
                    class="z-50 w-[280px] rounded-[var(--radius-lg)] border border-[var(--border-default)] bg-[var(--bg-surface)] p-3 shadow-attio-popover space-y-3"
                >
                    <!-- Header Bulan/Tahun -->
                    <div class="flex items-center justify-between gap-1">
                        <button
                            type="button"
                            aria-label="Bulan sebelumnya"
                            class="w-7 h-7 rounded-[var(--radius-xs)] grid place-items-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)]"
                            @click="shiftMonth(-1)"
                        >
                            <ChevronLeft class="w-4 h-4" aria-hidden="true" />
                        </button>
                        <div class="flex items-center gap-1">
                            <select
                                v-model.number="viewMonth"
                                aria-label="Pilih bulan"
                                class="h-7 rounded-[var(--radius-xs)] border border-[var(--border-default)] bg-[var(--bg-subtle)] px-1.5 text-[12px] font-semibold text-[var(--text-primary)]"
                            >
                                <option v-for="(name, idx) in MONTH_NAMES_ID" :key="name" :value="idx">{{ name }}</option>
                            </select>
                            <select
                                v-model.number="viewYear"
                                aria-label="Pilih tahun"
                                class="h-7 rounded-[var(--radius-xs)] border border-[var(--border-default)] bg-[var(--bg-subtle)] px-1.5 text-[12px] font-semibold tabular-nums text-[var(--text-primary)]"
                            >
                                <option v-for="y in yearOptions" :key="y" :value="y">{{ y }}</option>
                            </select>
                        </div>
                        <button
                            type="button"
                            aria-label="Bulan berikutnya"
                            class="w-7 h-7 rounded-[var(--radius-xs)] grid place-items-center text-[var(--text-secondary)] hover:bg-[var(--bg-hover)]"
                            @click="shiftMonth(1)"
                        >
                            <ChevronRight class="w-4 h-4" aria-hidden="true" />
                        </button>
                    </div>

                    <!-- Hari -->
                    <div class="grid grid-cols-7 gap-0.5 text-center">
                        <span v-for="day in DAY_NAMES_SHORT_ID" :key="day" class="text-[10.5px] font-semibold text-[var(--text-muted)] py-1">
                            {{ day }}
                        </span>
                        <button
                            v-for="cell in cells"
                            :key="cell.iso"
                            type="button"
                            :disabled="isDateDisabled(cell.iso)"
                            :data-date="cell.iso"
                            class="h-8 rounded-[var(--radius-xs)] text-[12px] tabular-nums transition disabled:opacity-30 disabled:cursor-not-allowed"
                            :class="[
                                cell.iso === modelValue
                                    ? 'bg-[var(--btn-primary-bg)] text-white font-semibold'
                                    : cell.isToday
                                        ? 'border border-[var(--brand-accent)] text-[var(--link-fg)] font-semibold hover:bg-[var(--brand-accent-soft)]'
                                        : cell.inCurrentMonth
                                            ? 'text-[var(--text-primary)] hover:bg-[var(--bg-hover)]'
                                            : 'text-[var(--text-muted)] hover:bg-[var(--bg-hover)]',
                            ]"
                            @click="pick(cell.iso)"
                        >
                            {{ cell.day }}
                        </button>
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t border-[var(--border-subtle)] text-[12px]">
                        <button type="button" class="text-[var(--link-fg)] font-medium hover:underline" @click="pick(getTodayIso())">
                            Hari Ini
                        </button>
                        <button type="button" class="text-[var(--text-secondary)] hover:text-[var(--text-primary)]" @click="emit('update:modelValue', null); open = false">
                            Hapus
                        </button>
                    </div>
                </div>
            </Teleport>
        </div>

        <p v-if="error" role="alert" class="text-[12px] text-[var(--danger-fg)]">{{ error }}</p>
        <p v-else-if="hint" class="text-[11.5px] text-[var(--text-muted)]">{{ hint }}</p>
    </div>
</template>
