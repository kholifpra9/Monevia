// resources/js/pages/loans/index.tsx
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

import { LoanStatusBadge } from '@/components/loan-status-badge';
import { ProgressBar } from '@/components/progress-bar';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { formatLongDate, formatRupiah, todayIso } from '@/lib/format';
import type { AccountOption, LoanDirection, LoanItem } from '@/types/finance';

interface Props {
    loans: LoanItem[];
    totals: { receivables: number; payables: number };
    accounts: AccountOption[];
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

function LoanCard({ loan }: { loan: LoanItem }) {
    return (
        <Link href={`/loans/${loan.id}`}>
            <Card className="transition-colors hover:bg-muted/40">
                <CardContent className="flex flex-col gap-2 py-4">
                    <div className="flex items-center justify-between gap-3">
                        <div className="min-w-0">
                            <p className="font-medium">{loan.contact_name}</p>
                            <p className="text-xs text-muted-foreground">
                                {formatLongDate(loan.loan_date)}
                                {loan.due_date ? ` · jatuh tempo ${formatLongDate(loan.due_date)}` : ''}
                            </p>
                        </div>
                        <div className="flex flex-col items-end gap-1">
                            <p className="font-semibold tabular-nums">{formatRupiah(loan.outstanding)}</p>
                            <LoanStatusBadge status={loan.status} />
                        </div>
                    </div>
                    <ProgressBar value={loan.progress} label="Sudah dibayar" />
                    <p className="text-xs text-muted-foreground">
                        Dibayar {formatRupiah(loan.repaid)} dari {formatRupiah(loan.original_amount)}
                    </p>
                </CardContent>
            </Card>
        </Link>
    );
}

function LoanSection({ title, items }: { title: string; items: LoanItem[] }) {
    return (
        <section className="flex flex-col gap-3">
            <h2 className="text-lg font-semibold">{title}</h2>
            {items.length === 0 && <p className="text-sm text-muted-foreground">Belum ada.</p>}
            {items.map((loan) => (
                <LoanCard key={loan.id} loan={loan} />
            ))}
        </section>
    );
}

function CreateLoanForm({ accounts }: { accounts: AccountOption[] }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        direction: 'lending' as LoanDirection,
        contact_name: '',
        amount: '',
        account_id: '',
        loan_date: todayIso(),
        due_date: '',
        notes: '',
    });

    const lending = data.direction === 'lending';
    const formError = (errors as Record<string, string>).form;

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/loans', { preserveScroll: true, onSuccess: () => reset() });
    }

    return (
        <Card>
            <CardHeader>
                <CardTitle>Catat Pinjaman</CardTitle>
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
                <Tabs
                    value={data.direction}
                    onValueChange={(v) => setData((prev) => ({ ...prev, direction: v as LoanDirection, account_id: '' }))}
                >
                    <TabsList className="grid w-full grid-cols-2">
                        <TabsTrigger value="lending">Saya meminjamkan</TabsTrigger>
                        <TabsTrigger value="borrowing">Saya meminjam</TabsTrigger>
                    </TabsList>
                </Tabs>

                <form onSubmit={submit} className="flex flex-col gap-4">
                    {formError && <p className="text-sm text-destructive">{formError}</p>}

                    <div className="grid gap-2">
                        <Label htmlFor="loan-contact">{lending ? 'Nama peminjam' : 'Nama pemberi pinjaman'}</Label>
                        <Input
                            id="loan-contact"
                            value={data.contact_name}
                            onChange={(e) => setData('contact_name', e.target.value)}
                        />
                        {errors.contact_name && <p className="text-sm text-destructive">{errors.contact_name}</p>}
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="loan-amount">Nominal</Label>
                        <Input
                            id="loan-amount"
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
                        <Label>{lending ? 'Dari rekening' : 'Diterima di rekening'}</Label>
                        <Select value={data.account_id} onValueChange={(v) => setData('account_id', v)}>
                            <SelectTrigger>
                                <SelectValue placeholder="Pilih rekening" />
                            </SelectTrigger>
                            <SelectContent>
                                {accounts.map((a) => (
                                    <SelectItem key={a.id} value={a.id}>
                                        {a.name} · {formatRupiah(lending ? a.available : a.balance)}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        {errors.account_id && <p className="text-sm text-destructive">{errors.account_id}</p>}
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="loan-date">Tanggal pinjaman</Label>
                        <Input
                            id="loan-date"
                            type="date"
                            max={todayIso()}
                            value={data.loan_date}
                            onChange={(e) => setData('loan_date', e.target.value)}
                        />
                        {errors.loan_date && <p className="text-sm text-destructive">{errors.loan_date}</p>}
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="loan-due">Jatuh tempo (opsional)</Label>
                        <Input
                            id="loan-due"
                            type="date"
                            min={data.loan_date}
                            value={data.due_date}
                            onChange={(e) => setData('due_date', e.target.value)}
                        />
                        {errors.due_date && <p className="text-sm text-destructive">{errors.due_date}</p>}
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="loan-notes">Catatan (opsional)</Label>
                        <Input id="loan-notes" value={data.notes} onChange={(e) => setData('notes', e.target.value)} />
                    </div>

                    <Button type="submit" disabled={processing}>
                        Simpan Pinjaman
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}

export default function LoansIndex({ loans, totals, accounts }: Props) {
    return (
        <>
            <Head title="Piutang & Utang" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
                <div className="grid grid-cols-2 gap-3">
                    <Stat label="Total Piutang" value={totals.receivables} />
                    <Stat label="Total Utang" value={totals.payables} />
                </div>

                <LoanSection title="Piutang" items={loans.filter((l) => l.direction === 'lending')} />
                <LoanSection title="Utang" items={loans.filter((l) => l.direction === 'borrowing')} />

                <CreateLoanForm accounts={accounts} />
            </div>
        </>
    );
}

LoansIndex.layout = {
    breadcrumbs: [
        {
            title: 'Piutang & Utang',
            href: '/loans',
        },
    ],
};