import { Head, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

import { BudgetItemRow } from '@/components/budget-item-row';
import { PeriodSelector } from '@/components/period-selector';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { formatRupiah } from '@/lib/format';
import type { BudgetEditorCategory, BudgetProgress, SelectedPeriod } from '@/types/finance';

interface Props {
    selected_period: SelectedPeriod;
    progress: BudgetProgress;
    categories: BudgetEditorCategory[];
}

export default function BudgetsIndex({ selected_period, progress, categories }: Props) {
    const { data, setData, put, processing, errors } = useForm({
        apply_to: 'current' as 'current' | 'next',
        items: categories.map((c) => ({
            category_id: c.id,
            amount: c.plan_amount > 0 ? String(c.plan_amount) : '',
        })),
    });

    const fieldErrors = errors as Record<string, string>;

    function setAmount(index: number, value: string) {
        setData(
            'items',
            data.items.map((item, i) => (i === index ? { ...item, amount: value.replace(/\D/g, '') } : item)),
        );
    }

    function submit(e: FormEvent) {
        e.preventDefault();
        put('/budgets', { preserveScroll: true });
    }

    return (
        <>
            <Head title="Anggaran" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
                <PeriodSelector selected={selected_period} path="/budgets" allowCustom={false} />

                {progress.has_budget ? (
                    <>
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <Card>
                                <CardHeader className="pb-1">
                                    <CardTitle className="text-xs font-medium text-muted-foreground">
                                        Total Anggaran
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <p className="text-lg font-semibold tabular-nums">
                                        {formatRupiah(progress.totals.budget)}
                                    </p>
                                </CardContent>
                            </Card>
                            <Card>
                                <CardHeader className="pb-1">
                                    <CardTitle className="text-xs font-medium text-muted-foreground">
                                        Terpakai
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <p className="text-lg font-semibold tabular-nums">
                                        {formatRupiah(progress.totals.used)}
                                    </p>
                                </CardContent>
                            </Card>
                            <Card>
                                <CardHeader className="pb-1">
                                    <CardTitle className="text-xs font-medium text-muted-foreground">Sisa</CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <p
                                        className={`text-lg font-semibold tabular-nums ${
                                            progress.totals.remaining < 0 ? 'text-red-600' : ''
                                        }`}
                                    >
                                        {formatRupiah(progress.totals.remaining)}
                                    </p>
                                </CardContent>
                            </Card>
                        </div>

                        <section className="flex flex-col gap-3">
                            {progress.items.map((item) => (
                                <BudgetItemRow key={item.category_id} item={item} />
                            ))}
                        </section>
                    </>
                ) : (
                    <p className="text-sm text-muted-foreground">Belum ada anggaran untuk periode ini.</p>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>Atur Anggaran</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="flex flex-col gap-4">
                            <p className="text-sm text-muted-foreground">
                                Isi nominal per kategori. Kosongkan untuk tidak menganggarkan kategori tersebut.
                            </p>

                            {fieldErrors.items && <p className="text-sm text-destructive">{fieldErrors.items}</p>}

                            {data.items.map((item, index) => (
                                <div key={item.category_id} className="grid gap-1">
                                    <Label htmlFor={`amount-${index}`}>{categories[index].name}</Label>
                                    <Input
                                        id={`amount-${index}`}
                                        inputMode="numeric"
                                        value={item.amount}
                                        onChange={(e) => setAmount(index, e.target.value)}
                                        placeholder="0"
                                    />
                                    {item.amount && (
                                        <p className="text-xs text-muted-foreground">
                                            {formatRupiah(Number(item.amount))}
                                        </p>
                                    )}
                                    {fieldErrors[`items.${index}.amount`] && (
                                        <p className="text-sm text-destructive">
                                            {fieldErrors[`items.${index}.amount`]}
                                        </p>
                                    )}
                                </div>
                            ))}

                            <div className="grid gap-2">
                                <Label>Berlaku untuk</Label>
                                <Select
                                    value={data.apply_to}
                                    onValueChange={(v) => setData('apply_to', v as 'current' | 'next')}
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="current">Periode ini dan seterusnya</SelectItem>
                                        <SelectItem value="next">Mulai periode berikutnya</SelectItem>
                                    </SelectContent>
                                </Select>
                                <p className="text-xs text-muted-foreground">
                                    Periode yang sudah lewat tidak pernah berubah.
                                </p>
                                {errors.apply_to && <p className="text-sm text-destructive">{errors.apply_to}</p>}
                            </div>

                            <Button type="submit" disabled={processing}>
                                Simpan Anggaran
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

BudgetsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Anggaran',
            href: '/budgets',
        },
    ],
};