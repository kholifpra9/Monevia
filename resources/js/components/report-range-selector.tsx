import { router } from '@inertiajs/react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatShortDate } from '@/lib/format';
import type { ReportRangeInfo, ReportRangeKey } from '@/types/finance';

const OPTIONS: { key: Exclude<ReportRangeKey, 'custom'>; label: string }[] = [
    { key: 'period', label: 'Periode Ini' },
    { key: 'previous_period', label: 'Periode Lalu' },
    { key: 'month', label: 'Bulan Ini' },
    { key: 'last_month', label: 'Bulan Lalu' },
];

export function rangeQuery(range: ReportRangeInfo): string {
    const params = new URLSearchParams({ range: range.key });

    if (range.key === 'custom') {
        params.set('from', range.start);
        params.set('to', range.end);
    }

    return params.toString();
}

export function ReportRangeSelector({ range }: { range: ReportRangeInfo }) {
    const [showCustom, setShowCustom] = useState(range.key === 'custom');
    const [from, setFrom] = useState(range.start);
    const [to, setTo] = useState(range.end);

    function go(params: Record<string, string>) {
        router.get('/reports', params, { preserveScroll: true, preserveState: true });
    }

    return (
        <div className="flex flex-col gap-2">
            <div className="flex flex-wrap gap-2">
                {OPTIONS.map((o) => (
                    <Button
                        key={o.key}
                        size="sm"
                        variant={range.key === o.key ? 'default' : 'outline'}
                        onClick={() => {
                            setShowCustom(false);
                            go({ range: o.key });
                        }}
                    >
                        {o.label}
                    </Button>
                ))}
                <Button
                    size="sm"
                    variant={showCustom || range.key === 'custom' ? 'default' : 'outline'}
                    onClick={() => setShowCustom(true)}
                >
                    Kustom
                </Button>
            </div>

            {showCustom && (
                <div className="flex flex-wrap items-center gap-2">
                    <Input type="date" className="w-40" value={from} onChange={(e) => setFrom(e.target.value)} />
                    <span className="text-sm text-muted-foreground">sampai</span>
                    <Input type="date" className="w-40" min={from} value={to} onChange={(e) => setTo(e.target.value)} />
                    <Button size="sm" disabled={!from || !to} onClick={() => go({ range: 'custom', from, to })}>
                        Terapkan
                    </Button>
                </div>
            )}

            <p className="text-xs text-muted-foreground">
                {formatShortDate(range.start)} – {formatShortDate(range.end)}
            </p>
        </div>
    );
}