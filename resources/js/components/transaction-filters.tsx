import { router } from '@inertiajs/react';
import { FormEvent, useEffect, useState } from 'react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { formatShortDate } from '@/lib/format';
import {
    RANGE_LABELS,
    TRANSACTION_TYPE_LABELS,
    type TransactionFilterOptions,
    type TransactionFilterValues,
    type TransactionRange,
} from '@/types/finance';

interface Props {
    filters: TransactionFilterValues;
    options: TransactionFilterOptions;
    resolvedRange: { start: string; end: string } | null;
    path?: string;
}

const ADVANCED_KEYS = ['type', 'account_id', 'category_id', 'min_amount', 'max_amount', 'q'] as const;

function activeCount(values: TransactionFilterValues): number {
    return ADVANCED_KEYS.filter((key) => values[key] !== '').length;
}

export function TransactionFilters({ filters, options, resolvedRange, path = '/transactions' }: Props) {
    const [draft, setDraft] = useState<TransactionFilterValues>(filters);
    const [showMore, setShowMore] = useState(activeCount(filters) > 0);

    // Selaraskan dengan filter dari server (mis. setelah reset atau pindah halaman)
    useEffect(() => setDraft(filters), [filters]);

    function apply(values: TransactionFilterValues) {
        const params: Record<string, string> = {};

        (Object.keys(values) as (keyof TransactionFilterValues)[]).forEach((key) => {
            const value = values[key];

            if (value === '' || (key === 'range' && value === 'all')) return;
            if ((key === 'from' || key === 'to') && values.range !== 'custom') return;

            params[key] = value;
        });

        router.get(path, params, { preserveState: true, preserveScroll: true, replace: true });
    }

    function pickRange(range: TransactionRange) {
        const next = { ...draft, range };
        setDraft(next);

        // Rentang cepat langsung diterapkan; kustom menunggu tanggal diisi
        if (range !== 'custom') apply(next);
    }

    function submit(e: FormEvent) {
        e.preventDefault();
        apply(draft);
    }

    function reset() {
        router.get(path, {}, { preserveState: true, preserveScroll: true, replace: true });
    }

    const quickRanges = Object.keys(RANGE_LABELS) as Exclude<TransactionRange, 'custom'>[];
    const count = activeCount(filters);
    const isFiltered = count > 0 || filters.range !== 'all';

    return (
        <form onSubmit={submit} className="flex flex-col gap-3">
            <div className="flex flex-wrap gap-2">
                {quickRanges.map((range) => (
                    <Button
                        key={range}
                        type="button"
                        size="sm"
                        variant={draft.range === range ? 'default' : 'outline'}
                        onClick={() => pickRange(range)}
                    >
                        {RANGE_LABELS[range]}
                    </Button>
                ))}
                <Button
                    type="button"
                    size="sm"
                    variant={draft.range === 'custom' ? 'default' : 'outline'}
                    onClick={() => pickRange('custom')}
                >
                    Kustom
                </Button>
            </div>

            {draft.range === 'custom' && (
                <div className="flex flex-wrap items-center gap-2">
                    <Input
                        type="date"
                        className="w-40"
                        value={draft.from}
                        onChange={(e) => setDraft({ ...draft, from: e.target.value })}
                    />
                    <span className="text-sm text-muted-foreground">sampai</span>
                    <Input
                        type="date"
                        className="w-40"
                        min={draft.from}
                        value={draft.to}
                        onChange={(e) => setDraft({ ...draft, to: e.target.value })}
                    />
                    <Button type="submit" size="sm" disabled={!draft.from || !draft.to}>
                        Terapkan
                    </Button>
                </div>
            )}

            {resolvedRange && filters.range !== 'all' && (
                <p className="text-xs text-muted-foreground">
                    {formatShortDate(resolvedRange.start)} – {formatShortDate(resolvedRange.end)}
                </p>
            )}

            <div className="flex items-center gap-2">
                <Button type="button" variant="ghost" size="sm" onClick={() => setShowMore(!showMore)}>
                    {showMore ? 'Sembunyikan filter' : 'Filter lainnya'}
                    {count > 0 ? ` (${count})` : ''}
                </Button>
                {isFiltered && (
                    <Button type="button" variant="ghost" size="sm" onClick={reset}>
                        Reset
                    </Button>
                )}
            </div>

            {showMore && (
                <div className="grid grid-cols-1 gap-3 rounded-md border p-3 sm:grid-cols-2">
                    <div className="grid gap-1 sm:col-span-2">
                        <Label htmlFor="filter-q">Cari</Label>
                        <Input
                            id="filter-q"
                            value={draft.q}
                            onChange={(e) => setDraft({ ...draft, q: e.target.value })}
                            placeholder="Catatan atau nama toko/pihak"
                            maxLength={100}
                        />
                    </div>

                    <div className="grid gap-1">
                        <Label>Jenis</Label>
                        <Select
                            value={draft.type || 'all'}
                            onValueChange={(v) => setDraft({ ...draft, type: v === 'all' ? '' : v })}
                        >
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">Semua jenis</SelectItem>
                                {Object.entries(TRANSACTION_TYPE_LABELS).map(([value, label]) => (
                                    <SelectItem key={value} value={value}>
                                        {label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>

                    <div className="grid gap-1">
                        <Label>Rekening</Label>
                        <Select
                            value={draft.account_id || 'all'}
                            onValueChange={(v) => setDraft({ ...draft, account_id: v === 'all' ? '' : v })}
                        >
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">Semua rekening</SelectItem>
                                {options.accounts.map((a) => (
                                    <SelectItem key={a.id} value={a.id}>
                                        {a.name}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>

                    <div className="grid gap-1 sm:col-span-2">
                        <Label>Kategori</Label>
                        <Select
                            value={draft.category_id || 'all'}
                            onValueChange={(v) => setDraft({ ...draft, category_id: v === 'all' ? '' : v })}
                        >
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">Semua kategori</SelectItem>
                                {options.categories.map((c) => (
                                    <SelectItem key={c.id} value={c.id}>
                                        {c.name} ({c.type === 'income' ? 'pemasukan' : 'pengeluaran'})
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>

                    <div className="grid gap-1">
                        <Label htmlFor="filter-min">Nominal minimum</Label>
                        <Input
                            id="filter-min"
                            inputMode="numeric"
                            value={draft.min_amount}
                            onChange={(e) => setDraft({ ...draft, min_amount: e.target.value.replace(/\D/g, '') })}
                            placeholder="0"
                        />
                    </div>

                    <div className="grid gap-1">
                        <Label htmlFor="filter-max">Nominal maksimum</Label>
                        <Input
                            id="filter-max"
                            inputMode="numeric"
                            value={draft.max_amount}
                            onChange={(e) => setDraft({ ...draft, max_amount: e.target.value.replace(/\D/g, '') })}
                            placeholder="Tanpa batas"
                        />
                    </div>

                    <div className="sm:col-span-2">
                        <Button type="submit" className="w-full sm:w-auto">
                            Terapkan Filter
                        </Button>
                    </div>
                </div>
            )}
        </form>
    );
}