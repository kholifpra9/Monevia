const rupiah = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

export function formatRupiah(amount: number): string {
    return rupiah.format(amount);
}

export function formatShortDate(isoDate: string): string {
    return new Date(`${isoDate}T00:00:00`).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
    });
}

export function formatLongDate(isoDate: string): string {
    return new Date(`${isoDate}T00:00:00`).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

// Tanggal lokal perangkat, format YYYY-MM-DD
export function todayIso(): string {
    return new Date().toLocaleDateString('en-CA');
}