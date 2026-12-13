import { useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { formatRupiah, todayIso } from '@/lib/format';
import type { MovementOption } from '@/types/finance';

interface Props {
    fundId: string;
    mode: 'allocate' | 'release';
    options: MovementOption[];
}

export function FundMovementForm({ fundId, mode, options }: Props) {
    const { data, setData, post, processing, errors, reset } = useForm({
        account_id: '',
        amount: '',
        transaction_date: todayIso(),
        notes: '',
    });

    const isAllocate = mode === 'allocate';

    function submit(e: FormEvent) {
        e.preventDefault();
        post(`/savings/${fundId}/${mode}`, {
            preserveScroll: true,
            onSuccess: () => reset('amount', 'notes'),
        });
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>{isAllocate ? 'Alokasikan Dana' : 'Lepas Dana'}</CardTitle>
            </CardHeader>
            <CardContent>
                {options.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {isAllocate ? 'Belum ada rekening aktif.' : 'Belum ada dana terlindungi untuk dilepas.'}
                    </p>
                ) : (
                    <form onSubmit={submit} className="flex flex-col gap-4">
                        <p className="text-sm text-muted-foreground">
                            {isAllocate
                                ? 'Uang tetap berada di rekening, hanya ditandai sebagai Dana Aman.'
                                : 'Dana kembali menjadi uang bebas pakai. Ini bukan pengeluaran.'}
                        </p>

                        <div className="grid gap-2">
                            <Label>Rekening</Label>
                            <Select value={data.account_id} onValueChange={(v) => setData('account_id', v)}>
                                <SelectTrigger>
                                    <SelectValue placeholder="Pilih rekening" />
                                </SelectTrigger>
                                <SelectContent>
                                    {options.map((o) => (
                                        <SelectItem key={o.id} value={o.id}>
                                            {o.name} · {isAllocate ? 'bebas' : 'terlindungi'} {formatRupiah(o.limit)}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {errors.account_id && <p className="text-sm text-destructive">{errors.account_id}</p>}
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor={`${mode}-amount`}>Nominal</Label>
                            <Input
                                id={`${mode}-amount`}
                                inputMode="numeric"
                                value={data.amount}
                                onChange={(e) => setData('amount', e.target.value.replace(/\D/g, ''))}
                                placeholder="0"
                            />
                            {data.amount && (
                                <p className="text-xs text-muted-foreground">{formatRupiah(Number(data.amount))}</p>
                            )}
                            {errors.amount && <p className="text-sm text-destructive">{errors.amount}</p>}
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor={`${mode}-date`}>Tanggal</Label>
                            <Input
                                id={`${mode}-date`}
                                type="date"
                                max={todayIso()}
                                value={data.transaction_date}
                                onChange={(e) => setData('transaction_date', e.target.value)}
                            />
                            {errors.transaction_date && (
                                <p className="text-sm text-destructive">{errors.transaction_date}</p>
                            )}
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor={`${mode}-notes`}>Catatan (opsional)</Label>
                            <Input
                                id={`${mode}-notes`}
                                value={data.notes}
                                onChange={(e) => setData('notes', e.target.value)}
                            />
                        </div>

                        <Button type="submit" disabled={processing}>
                            {isAllocate ? 'Alokasikan' : 'Lepas'}
                        </Button>
                    </form>
                )}
            </CardContent>
        </Card>
    );
}