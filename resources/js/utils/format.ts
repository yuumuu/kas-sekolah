/**
 * NFR-14: Utilitas format lokalisasi Bahasa Indonesia, Rupiah bulat, zona Asia/Jakarta (WIB).
 */

const rupiahFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

const dateShortFormatter = new Intl.DateTimeFormat('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    timeZone: 'Asia/Jakarta',
});

const dateLongFormatter = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    timeZone: 'Asia/Jakarta',
});

const periodFormatter = new Intl.DateTimeFormat('id-ID', {
    month: 'long',
    year: 'numeric',
    timeZone: 'Asia/Jakarta',
});

export function formatRupiah(amount: number): string {
    const safe = Number.isFinite(amount) ? Math.trunc(amount) : 0;
    return rupiahFormatter.format(safe).replace(/\s+/g, '');
}

export function formatRupiahCompact(amount: number): string {
    const safe = Number.isFinite(amount) ? amount : 0;
    const abs = Math.abs(safe);
    const sign = safe < 0 ? '-' : '';
    const fmt = (val: number) =>
        val.toLocaleString('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: val >= 10 ? 0 : 1,
        });

    if (abs >= 1_000_000_000) return `${sign}Rp${fmt(abs / 1_000_000_000)} M`;
    if (abs >= 1_000_000) return `${sign}Rp${fmt(abs / 1_000_000)} jt`;
    if (abs >= 1_000) return `${sign}Rp${fmt(abs / 1_000)} rb`;
    return `${sign}Rp${Math.round(abs)}`;
}

export function formatDateId(isoDate: string | null | undefined, style: 'short' | 'long' = 'short'): string {
    if (!isoDate) return '—';
    const normalized = isoDate.length === 10 ? `${isoDate}T00:00:00+07:00` : isoDate;
    const date = new Date(normalized);
    if (Number.isNaN(date.getTime())) return isoDate;
    return style === 'long' ? dateLongFormatter.format(date) : dateShortFormatter.format(date);
}

export function formatPeriodLabel(period: string): string {
    if (!/^\d{4}-\d{2}$/.test(period)) return period;
    const date = new Date(`${period}-01T00:00:00+07:00`);
    if (Number.isNaN(date.getTime())) return period;
    return periodFormatter.format(date);
}
