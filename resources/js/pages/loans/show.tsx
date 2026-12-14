import { Head, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

import { LoanStatusBadge } from '@/components/loan-status-badge';
import { ProgressBar } from '@/components/progress-bar';
import { TransactionRow } from '@/components/transaction-row';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { formatLongDate, formatRupiah, todayIso } from '@/lib/format';
import type { AccountOption, LoanItem, TransactionItem } from '@/types/finance';

interface Props {
    loan: LoanItem;
    history: TransactionItem[];
    related_accounts: string[];
    accounts: AccountOption[];
}

function Detail({ label, value }: { label: string; value: string }) {
    return (
        <div className="flex items-center justify-between gap-3 text-sm">
            <span className="text-muted-foreground">{label}</span>
            <span className="text-right">{value}</span>
        </div>
    );
}

function RepaymentForm({ loan, accounts }: { loan: LoanItem; accounts: AccountOption[] }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        account_id: '',
        amount: '',
        transaction_date: todayIso(),
        notes: '',
    });

    const lending = loan.direction === 'lending';
    const formError = (errors as Record<string, string>).form;

    function submit(e: FormEvent) {
        e.preventDefault();
        post(`/loans/${loan.id}/repayments`, {
            preserveScroll: true,
            onSuccess: () => reset('amount', 'notes'),
        });
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>{lending ? 'Catat Pembayaran Diterima' : 'Catat Pembayaran Utang'}</CardTitle>
            </CardHeader>
            <CardContent>
                <form onSubmit={submit} className="flex flex-col gap-4">
                    {formError && <p className="text-sm text-destructive">{formError}</p>}

                    <div className="grid gap-2">
                        <Label>{lending ? 'Diterima di rekening' : 'Dibayar dari rekening'}</Label>
                        <Select value={data.account_id} onValueChange={(v) => setData('account_id', v)}>
                            <SelectTrigger>
                                <SelectValue placeholder="Pilih rekening" />
                            </SelectTrigger>
                            <SelectContent>
                                {accounts.map((a) => (
                                    <SelectItem key={a.id} value={a.id}>
                                        {a.name} · {formatRupiah(lending ? a.balance : a.available)}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        {errors.account_id && <p className="text-sm text-destructive">{errors.account_id}</p>}
                    </div>

                    <div className="grid gap-2">
                        <div className="flex items-center justify-between">
                            <Label htmlFor="repay-amount">Nominal</Label>
                            <Button
                                type="button"
                                variant="link"
                                className="h-auto p-0 text-xs"
                                onClick={() => setData('amount', String(loan.outstanding))}
                            >
                                Lunasi ({formatRupiah(loan.outstanding)})
                            </Button>
                        </div>
                        <Input
                            id="repay-amount"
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
                        <Label htmlFor="repay-date">Tanggal</Label>
                        <Input
                            id="repay-date"
                            type="date"
                            min={loan.loan_date}
                            max={todayIso()}
                            value={data.transaction_date}
                            onChange={(e) => setData('transaction_date', e.target.value)}
                        />
                        {errors.transaction_date && (
                            <p className="text-sm text-destructive">{errors.transaction_date}</p>
                        )}
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="repay-notes">Catatan (opsional)</Label>
                        <Input id="repay-notes" value={data.notes} onChange={(e) => setData('notes', e.target.value)} />
                    </div>

                    <Button type="submit" disabled={processing}>
                        Simpan Pembayaran
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}

export default function LoansShow({ loan, history, related_accounts, accounts }: Props) {
    const lending = loan.direction === 'lending';
    const canRepay = !loan.is_closed;

    return (
        <>
            <Head title={loan.contact_name} />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
                <Card>
                    <CardHeader>
                        <div className="flex items-center justify-between gap-3">
                            <CardTitle className="text-sm font-medium text-muted-foreground">
                                {lending ? 'Piutang' : 'Utang'} · {loan.contact_name}
                            </CardTitle>
                            <LoanStatusBadge status={loan.status} />
                        </div>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-4">
                        <div>
                            <p className="text-xs text-muted-foreground">Sisa</p>
                            <p className="text-3xl font-semibold tabular-nums">{formatRupiah(loan.outstanding)}</p>
                        </div>

                        <div className="flex flex-col gap-1">
                            <ProgressBar value={loan.progress} label="Sudah dibayar" />
                            <p className="text-xs text-muted-foreground">{loan.progress}% sudah dibayar</p>
                        </div>

                        <div className="flex flex-col gap-2">
                            <Detail label="Nominal awal" value={formatRupiah(loan.original_amount)} />
                            <Detail label="Sudah dibayar" value={formatRupiah(loan.repaid)} />
                            <Detail label="Tanggal pinjaman" value={formatLongDate(loan.loan_date)} />
                            <Detail
                                label="Jatuh tempo"
                                value={loan.due_date ? formatLongDate(loan.due_date) : 'Tidak ditentukan'}
                            />
                            {related_accounts.length > 0 && (
                                <Detail label="Rekening terkait" value={related_accounts.join(', ')} />
                            )}
                            {loan.notes && <Detail label="Catatan" value={loan.notes} />}
                        </div>
                    </CardContent>
                </Card>

                {canRepay && <RepaymentForm loan={loan} accounts={accounts} />}

                <section className="flex flex-col gap-2">
                    <h2 className="text-lg font-semibold">Riwayat</h2>
                    {history.map((t) => (
                        <TransactionRow key={t.id} transaction={t} />
                    ))}
                </section>
            </div>
        </>
    );
}

LoansShow.layout = {
    breadcrumbs: [
        {
            title: 'Piutang & Utang',
            href: '/loans',
        },
        {
            title: 'Detail',
            href: '/loans',
        },
    ],
};