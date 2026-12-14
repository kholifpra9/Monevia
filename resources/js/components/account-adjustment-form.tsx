import { useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatRupiah, todayIso } from '@/lib/format';
import type { AccountDetail } from '@/types/finance';

export function AccountAdjustmentForm({ account }: { account: AccountDetail }) {
    const { data, setData, post, processing, errors, reset, transform } = useForm({
        actual_balance: '',
        reason: '',
        transaction_date: todayIso(),
    });

    const formError = (errors as Record<string, string>).form;

    // Hanya pratinjau tampilan. Selisih sebenarnya dihitung server.
    const actual = data.actual_balance === '' ? null : Number(data.actual_balance);
    const difference = actual === null ? null : actual - account.balance;

    function submit(e: FormEvent) {
        e.preventDefault();

        // Server membandingkan dengan saldo yang dilihat user saat ini
        transform((d) => ({ ...d, current_balance: account.balance }));

        post(`/accounts/${account.id}/adjustments`, {
            preserveScroll: true,
            onSuccess: () => reset('actual_balance', 'reason'),
        });
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>Sesuaikan Saldo</CardTitle>
            </CardHeader>
            <CardContent>
                <form onSubmit={submit} className="flex flex-col gap-4">
                    <p className="text-sm text-muted-foreground">
                        Gunakan jika saldo di aplikasi berbeda dari saldo sebenarnya. Selisih dicatat sebagai
                        penyesuaian (bukan pemasukan atau pengeluaran), lengkap dengan alasannya, dan bisa dibatalkan.
                    </p>

                    {formError && <p className="text-sm text-destructive">{formError}</p>}

                    <div className="flex items-center justify-between text-sm">
                        <span className="text-muted-foreground">Saldo di aplikasi</span>
                        <span className="font-medium tabular-nums">{formatRupiah(account.balance)}</span>
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="actual-balance">Saldo sebenarnya</Label>
                        <Input
                            id="actual-balance"
                            inputMode="numeric"
                            value={data.actual_balance}
                            onChange={(e) => setData('actual_balance', e.target.value.replace(/\D/g, ''))}
                            placeholder="0"
                        />
                        {difference !== null && difference !== 0 && (
                            <p className={`text-xs ${difference > 0 ? 'text-green-600' : 'text-red-600'}`}>
                                Selisih {difference > 0 ? 'lebih' : 'kurang'} {formatRupiah(Math.abs(difference))}
                            </p>
                        )}
                        {difference === 0 && (
                            <p className="text-xs text-muted-foreground">Sama dengan saldo di aplikasi.</p>
                        )}
                        {errors.actual_balance && <p className="text-sm text-destructive">{errors.actual_balance}</p>}
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="adjust-reason">Alasan</Label>
                        <Input
                            id="adjust-reason"
                            value={data.reason}
                            onChange={(e) => setData('reason', e.target.value)}
                            placeholder="Contoh: lupa mencatat jajan, hitung ulang uang tunai"
                            maxLength={255}
                        />
                        {errors.reason && <p className="text-sm text-destructive">{errors.reason}</p>}
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="adjust-date">Tanggal</Label>
                        <Input
                            id="adjust-date"
                            type="date"
                            max={todayIso()}
                            value={data.transaction_date}
                            onChange={(e) => setData('transaction_date', e.target.value)}
                        />
                        {errors.transaction_date && (
                            <p className="text-sm text-destructive">{errors.transaction_date}</p>
                        )}
                    </div>

                    <Button type="submit" disabled={processing || difference === 0 || data.reason.trim() === ''}>
                        Catat Penyesuaian
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}