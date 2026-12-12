import { Head, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { formatLongDate, todayIso } from '@/lib/format';
import { CYCLE_TYPE_LABELS, type CycleHistoryItem, type CycleType } from '@/types/finance';

interface Props {
    current_period: { start: string; end: string };
    active_rule: { cycle_type: CycleType; anchor_day: number | null };
    history: CycleHistoryItem[];
}

function FieldError({ message }: { message?: string }) {
    return message ? <p className="text-sm text-destructive">{message}</p> : null;
}

function describe(type: CycleType, anchor: number | null): string {
    return type === 'calendar_monthly' ? CYCLE_TYPE_LABELS[type] : `${CYCLE_TYPE_LABELS[type]} · tanggal ${anchor}`;
}

export default function FinancialCycleSettings({ current_period, active_rule, history }: Props) {
    const { data, setData, put, processing, errors } = useForm({
        cycle_type: active_rule.cycle_type,
        anchor_day: active_rule.anchor_day ? String(active_rule.anchor_day) : '',
        effective_from: todayIso(),
        cycle_label: '',
        confirm: false,
    });

    // ISO date bisa dibandingkan sebagai string. Backend tetap yang memutuskan.
    const touchesCurrentPeriod = data.effective_from !== '' && data.effective_from <= current_period.end;

    function submit(e: FormEvent) {
        e.preventDefault();
        put('/settings/financial-cycle', {
            preserveScroll: true,
            onSuccess: () => setData('confirm', false),
        });
    }

    return (
        <>
            <Head title="Periode Keuangan" />

            <div className="mx-auto flex w-full max-w-xl flex-col gap-6 p-4">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-sm font-medium text-muted-foreground">Periode berjalan</CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-1">
                        <p className="text-lg font-semibold">
                            {formatLongDate(current_period.start)} – {formatLongDate(current_period.end)}
                        </p>
                        <p className="text-sm text-muted-foreground">
                            {describe(active_rule.cycle_type, active_rule.anchor_day)}
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Ubah Periode Keuangan</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="flex flex-col gap-4">
                            <div className="grid gap-2">
                                <Label>Jenis Periode</Label>
                                <Select
                                    value={data.cycle_type}
                                    onValueChange={(v) => setData('cycle_type', v as CycleType)}
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {Object.entries(CYCLE_TYPE_LABELS).map(([value, label]) => (
                                            <SelectItem key={value} value={value}>
                                                {label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <FieldError message={errors.cycle_type} />
                            </div>

                            {data.cycle_type !== 'calendar_monthly' && (
                                <div className="grid gap-2">
                                    <Label htmlFor="anchor_day">
                                        {data.cycle_type === 'payday' ? 'Tanggal gajian' : 'Tanggal mulai periode'}
                                    </Label>
                                    <Input
                                        id="anchor_day"
                                        type="number"
                                        min={1}
                                        max={31}
                                        value={data.anchor_day}
                                        onChange={(e) => setData('anchor_day', e.target.value)}
                                        placeholder="1 – 31"
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        Jika bulan tidak punya tanggal tersebut, dipakai hari terakhir bulan itu.
                                    </p>
                                    <FieldError message={errors.anchor_day} />
                                </div>
                            )}

                            <div className="grid gap-2">
                                <Label htmlFor="effective_from">Berlaku mulai</Label>
                                <Input
                                    id="effective_from"
                                    type="date"
                                    min={current_period.start}
                                    value={data.effective_from}
                                    onChange={(e) => setData('effective_from', e.target.value)}
                                />
                                <FieldError message={errors.effective_from} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="cycle_label">Label (opsional)</Label>
                                <Input
                                    id="cycle_label"
                                    value={data.cycle_label}
                                    onChange={(e) => setData('cycle_label', e.target.value)}
                                    placeholder="Contoh: Periode gajian"
                                />
                            </div>

                            {touchesCurrentPeriod && (
                                <div className="flex flex-col gap-2 rounded-md border border-amber-500/50 bg-amber-500/10 p-3">
                                    <p className="text-sm">
                                        Perubahan ini memengaruhi periode berjalan. Periode yang sedang berjalan akan
                                        dipotong, dan transaksi pada atau setelah tanggal berlaku dipindahkan ke
                                        periode barunya. Periode sebelumnya tidak berubah.
                                    </p>
                                    <div className="flex items-center gap-2">
                                        <Checkbox
                                            id="confirm"
                                            checked={data.confirm}
                                            onCheckedChange={(checked) => setData('confirm', checked === true)}
                                        />
                                        <Label htmlFor="confirm">Saya mengerti dan ingin melanjutkan</Label>
                                    </div>
                                    <FieldError message={errors.confirm} />
                                </div>
                            )}

                            <Button type="submit" disabled={processing || (touchesCurrentPeriod && !data.confirm)}>
                                Simpan Perubahan
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <section className="flex flex-col gap-2">
                    <h2 className="text-lg font-semibold">Riwayat Pengaturan</h2>
                    {history.map((item) => (
                        <Card key={item.id}>
                            <CardContent className="flex items-center justify-between gap-3 py-3">
                                <div>
                                    <p className="font-medium">
                                        {describe(item.cycle_type, item.anchor_day)}
                                        {item.cycle_label ? ` · ${item.cycle_label}` : ''}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {item.is_initial ? 'Sejak awal' : `Berlaku ${formatLongDate(item.effective_from)}`}
                                    </p>
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </section>
            </div>
        </>
    );
}

FinancialCycleSettings.layout = {
    breadcrumbs: [
        {
            title: 'Pengaturan',
            href: '/settings/financial-cycle',
        },
        {
            title: 'Periode Keuangan',
            href: '/settings/financial-cycle',
        },
    ],
};