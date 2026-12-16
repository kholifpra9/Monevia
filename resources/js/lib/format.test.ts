import { describe, expect, it } from 'vitest';

import { formatLongDate, formatRupiah, formatShortDate, todayIso } from './format';

// Intl memakai spasi tak-putus antara "Rp" dan angka; samakan agar tes stabil
const plain = (value: string) => value.replace(/\s/g, ' ');

describe('formatRupiah', () => {
    it('formats whole rupiah with dot separators', () => {
        expect(plain(formatRupiah(5_000_000))).toBe('Rp 5.000.000');
        expect(plain(formatRupiah(0))).toBe('Rp 0');
    });

    it('keeps the minus sign for negative amounts', () => {
        expect(plain(formatRupiah(-25_000))).toBe('-Rp 25.000');
    });
});

describe('date helpers', () => {
    it('formats ISO dates without shifting the day', () => {
        expect(formatShortDate('2026-12-26')).toBe('26 Des');
        expect(formatLongDate('2026-12-26')).toBe('26 Desember 2026');
    });

    it('returns today as YYYY-MM-DD', () => {
        expect(todayIso()).toMatch(/^\d{4}-\d{2}-\d{2}$/);
    });
});