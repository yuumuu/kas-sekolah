/**
 * Aturan murni transaksi & tampilan ringkas (BR-13, FR-TRX-05, BR-10).
 */

export function isReceiptRequired(
    type: 'in' | 'out',
    amount: number,
    threshold: number,
): boolean {
    if (type !== 'out') return false;
    if (!Number.isFinite(threshold) || threshold <= 0) return false;
    if (!Number.isFinite(amount) || amount <= 0) return false;
    return Math.trunc(amount) >= Math.trunc(threshold);
}

export function formatFileSize(bytes: number): string {
    if (!Number.isFinite(bytes) || bytes <= 0) return '0 B';
    if (bytes < 1024) return `${Math.trunc(bytes)} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

export function getFundSourcePillClass(name: string | null | undefined): string {
    const key = (name ?? '').trim().toLowerCase();
    if (key.includes('bos')) {
        return 'border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-800/60 dark:bg-blue-500/15 dark:text-blue-300';
    }
    if (key.includes('spp')) {
        return 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800/60 dark:bg-emerald-500/15 dark:text-emerald-300';
    }
    if (key.includes('komite')) {
        return 'border-violet-200 bg-violet-50 text-violet-700 dark:border-violet-800/60 dark:bg-violet-500/15 dark:text-violet-300';
    }
    if (key.includes('donasi')) {
        return 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-700/60 dark:bg-amber-500/15 dark:text-amber-300';
    }
    return 'border-[var(--border-default)] bg-[var(--bg-subtle)] text-[var(--text-secondary)]';
}

export function isSppRelated(categoryName?: string | null, fundSourceName?: string | null): boolean {
    const c = (categoryName ?? '').toLowerCase();
    const f = (fundSourceName ?? '').toLowerCase();
    return c.includes('spp') || f.includes('spp');
}

export function shiftPeriod(period: string, deltaMonths: number): string {
    if (!/^\d{4}-\d{2}$/.test(period)) return period;
    const [yearStr, monthStr] = period.split('-');
    const year = Number(yearStr);
    const monthIndex = Number(monthStr) - 1 + deltaMonths;
    const date = new Date(Date.UTC(year, monthIndex, 1));
    const y = date.getUTCFullYear();
    const m = String(date.getUTCMonth() + 1).padStart(2, '0');
    return `${y}-${m}`;
}
