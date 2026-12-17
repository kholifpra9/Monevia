import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

import { ProgressBar } from '@/components/progress-bar';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { formatRupiah, formatShortDate } from '@/lib/format';
import type { AccountOption, SavingsFundSummary } from '@/types/finance';

interface Props {
    period: { start: string; end: string };
    funds: SavingsFundSummary[];
    totals: { liquid: number; protected: number; available: number };
    accounts: AccountOption[];
    archived_funds: SavingsFundSummary[];
}

function Stat({ label, value }: { label: string; value: number }) {
    return (
        <Card>
            <CardHeader className="pb-1">
                <CardTitle className="text-xs font-medium text-muted-foreground">{label}</CardTitle>
            </CardHeader>
            <CardContent>
                <p className="text-lg font-semibold tabular-nums">{formatRupiah(value)}</p>
            </CardContent>
        </Card>
    );
}

function digits(value: string): string {
    return value.replace(/\D/g, '');
}

function CreateFundForm({ accounts }: { accounts: AccountOption[] }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        target_amount: '',
        monthly_contribution_target: '',
        initial_amount: '',
        initial_account_id: '',
        notes: '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/savings', { preserveScroll: true, onSuccess: () => reset() });
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>Buat Dana Baru</CardTitle>
            </CardHeader>
            <CardContent>
                <form onSubmit={submit} className="flex flex-col gap-4">
                    <div className="grid gap-2">
                        <Label htmlFor="fund-name">Nama</Label>
                        <Input
                            id="fund-name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            placeholder="Contoh: Dana Aman"
                        />
                        {errors.name && <p className="text-sm text-destructive">{errors.name}</p>}
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="fund-target">Target (opsional)</Label>
                        <Input
                            id="fund-target"
                            inputMode="numeric"
                            value={data.target_amount}
                            onChange={(e) => setData('target_amount', digits(e.target.value))}
                            placeholder="0"
                        />
                        {errors.target_amount && <p className="text-sm text-destructive">{errors.target_amount}</p>}
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="fund-monthly">Target kontribusi per periode (opsional)</Label>
                        <Input
                            id="fund-monthly"
                            inputMode="numeric"
                            value={data.monthly_contribution_target}
                            onChange={(e) => setData('monthly_contribution_target', digits(e.target.value))}
                            placeholder="0"
                        />
                        {errors.monthly_contribution_target && (
                            <p className="text-sm text-destructive">{errors.monthly_contribution_target}</p>
                        )}
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="fund-initial">Dana awal yang dilindungi (opsional)</Label>
                        <Input
                            id="fund-initial"
                            inputMode="numeric"
                            value={data.initial_amount}
                            onChange={(e) => setData('initial_amount', digits(e.target.value))}
                            placeholder="0"
                        />
                        {errors.initial_amount && <p className="text-sm text-destructive">{errors.initial_amount}</p>}
                    </div>

                    {data.initial_amount && (
                        <div className="grid gap-2">
                            <Label htmlFor="fund-account">Dari rekening</Label>
                            <Select
                                value={data.initial_account_id}
                                onValueChange={(v) => setData('initial_account_id', v)}
                            >
                                <SelectTrigger id="fund-account">
                                    <SelectValue placeholder="Pilih rekening" />
                                </SelectTrigger>
                                <SelectContent>
                                    {accounts.map((a) => (
                                        <SelectItem key={a.id} value={a.id}>
                                            {a.name} · bebas {formatRupiah(a.available)}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {errors.initial_account_id && (
                                <p className="text-sm text-destructive">{errors.initial_account_id}</p>
                            )}
                        </div>
                    )}

                    <Button type="submit" disabled={processing}>
                        Buat Dana
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}

export default function SavingsIndex({ period, funds, totals, accounts, archived_funds }: Props) {
    return (
        <>
            <Head title="Tabungan" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
                <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <Stat label="Total Uang" value={totals.liquid} />
                    <Stat label="Dana Aman" value={totals.protected} />
                    <Stat label="Tersedia" value={totals.available} />
                </div>

                <section className="flex flex-col gap-3">
                    <h2 className="text-lg font-semibold">Dana Tabungan</h2>
                    <p className="text-xs text-muted-foreground">
                        Periode {formatShortDate(period.start)} – {formatShortDate(period.end)}
                    </p>

                    {funds.length === 0 && (
                        <p className="text-sm text-muted-foreground">Belum ada dana. Buat dana pertama Anda di bawah.</p>
                    )}

                    {funds.map((fund) => (
                        <Link key={fund.id} href={`/savings/${fund.id}`}>
                            <Card className="transition-colors hover:bg-muted/40">
                                <CardContent className="flex flex-col gap-3 py-4">
                                    <div className="flex items-center justify-between gap-3">
                                        <p className="font-medium">{fund.name}</p>
                                        <p className="font-semibold tabular-nums">{formatRupiah(fund.balance)}</p>
                                    </div>

                                    {fund.target_amount > 0 && (
                                        <div className="flex flex-col gap-1">
                                            <ProgressBar value={fund.target_progress} label="Progres target" />
                                            <p className="text-xs text-muted-foreground">
                                                {fund.target_progress}% dari target {formatRupiah(fund.target_amount)}
                                            </p>
                                        </div>
                                    )}

                                    {fund.monthly_target > 0 && (
                                        <div className="flex flex-col gap-1">
                                            <ProgressBar value={fund.contribution_progress} label="Kontribusi periode ini" />
                                            <p className="text-xs text-muted-foreground">
                                                Periode ini {formatRupiah(fund.contributed)} dari{' '}
                                                {formatRupiah(fund.monthly_target)}, sisa{' '}
                                                {formatRupiah(fund.contribution_remaining)}
                                            </p>
                                        </div>
                                    )}
                                </CardContent>
                            </Card>
                        </Link>
                    ))}
                </section>

                {archived_funds.length > 0 && (
                    <section className="flex flex-col gap-2">
                        <h2 className="text-lg font-semibold">Arsip</h2>
                        {archived_funds.map((fund) => (
                            <Link key={fund.id} href={`/savings/${fund.id}`} className="block rounded-lg border p-3 text-sm">
                                {fund.name}
                            </Link>
                        ))}
                    </section>
                )}

                <CreateFundForm accounts={accounts} />
            </div>
        </>
    );
}

SavingsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Tabungan',
            href: '/savings',
        },
    ],
};