import { router } from '@inertiajs/react';
import { useState } from 'react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatShortDate } from '@/lib/format';
import type { SelectedPeriod } from '@/types/finance';

interface Props {
    selected: SelectedPeriod;
    path?: string;
    allowCustom?: boolean;
}

export function PeriodSelector({ selected, path = '/dashboard', allowCustom = true }: Props) {
    const [showCustom, setShowCustom] = useState(selected.key === 'custom');
    const [from, setFrom] = useState(selected.start);
    const [to, setTo] = useState(selected.end);

    function go(params: Record<string, string>) {
        router.get(path, params, { preserveScroll: true, preserveState: true });
    }

    return (
        <div className="flex flex-col gap-2">
            <div className="flex flex-wrap items-center gap-2">
                <Button
                    size="sm"
                    variant={selected.key === 'current' ? 'default' : 'outline'}
                    onClick={() => {
                        setShowCustom(false);
                        go({ period: 'current' });
                    }}
                >
                    Periode Ini
                </Button>
                <Button
                    size="sm"
                    variant={selected.key === 'previous' ? 'default' : 'outline'}
                    onClick={() => {
                        setShowCustom(false);
                        go({ period: 'previous' });
                    }}
                >
                    Periode Lalu
                </Button>
                {allowCustom && (
                    <Button
                        size="sm"
                        variant={showCustom || selected.key === 'custom' ? 'default' : 'outline'}
                        onClick={() => setShowCustom(true)}
                    >
                        Kustom
                    </Button>
                )}
            </div>

            {allowCustom && showCustom && (
                <div className="flex flex-wrap items-center gap-2">
                    <Input type="date" className="w-40" value={from} onChange={(e) => setFrom(e.target.value)} />
                    <span className="text-sm text-muted-foreground">sampai</span>
                    <Input type="date" className="w-40" value={to} min={from} onChange={(e) => setTo(e.target.value)} />
                    <Button size="sm" disabled={!from || !to} onClick={() => go({ period: 'custom', from, to })}>
                        Terapkan
                    </Button>
                </div>
            )}

            <p className="text-xs text-muted-foreground">
                {formatShortDate(selected.start)} – {formatShortDate(selected.end)}
            </p>
        </div>
    );
}