import { Head, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { formatRupiah } from '@/lib/format';
import type { AccountOption, CategoryOption, FundOption } from '@/types/finance';
import { ProtectedFundPicker } from '@/components/protected-fund-picker';

type FormType = 'income' | 'expense' | 'transfer';

interface Props {
    accounts: AccountOption[];
    categories: { income: CategoryOption[]; expense: CategoryOption[] };
    funds: FundOption[];
}

// Tanggal lokal perangkat dalam format YYYY-MM-DD
const today = () => new Date().toLocaleDateString('en-CA');

function FieldError({ message }: { message?: string }) {
    return message ? <p className="text-sm text-destructive">{message}</p> : null;
}

export default function CreateTransaction({ accounts, categories, funds }: Props) {
    const { data, setData, post, processing, errors, clearErrors } = useForm({
        type: 'expense' as FormType,
        amount: '',
        transaction_date: today(),
        from_account_id: '',
        to_account_id: '',
        category_id: '',
        protected_fund_id: '',
        protected_amount: '',
        counterparty_name: '',
        description: '',
    });

    const formError = (errors as Record<string, string>).form;
    const isIncome = data.type === 'income';
    const isExpense = data.type === 'expense';
    const isTransfer = data.type === 'transfer';
    const categoryList = isIncome ? categories.income : categories.expense;
    const amountPreview = data.amount ? formatRupiah(Number(data.amount)) : null;

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/transactions', { preserveScroll: true });
    }

    function accountLabel(a: AccountOption) {
        return a.protected > 0
            ? `${a.name} · ${formatRupiah(a.balance)} (bebas ${formatRupiah(a.available)})`
            : `${a.name} · ${formatRupiah(a.balance)}`;
    }

    return (
        <>
            <Head title="Catat Transaksi" />

            <div className="mx-auto flex w-full max-w-xl flex-col gap-4 p-4">
                <Tabs
                    value={data.type}
                    onValueChange={(value) => {
                        setData((prev) => ({ ...prev, type: value as FormType, category_id: '', protected_fund_id: '', protected_amount: '' }));
                        clearErrors();
                    }}
                >
                    <TabsList className="grid w-full grid-cols-3">
                        <TabsTrigger value="income">Pemasukan</TabsTrigger>
                        <TabsTrigger value="expense">Pengeluaran</TabsTrigger>
                        <TabsTrigger value="transfer">Transfer</TabsTrigger>
                    </TabsList>
                </Tabs>

                <Card>
                    <CardContent className="pt-6">
                        <form onSubmit={submit} className="flex flex-col gap-4">
                            {formError && <p className="text-sm text-destructive">{formError}</p>}

                            <div className="grid gap-2">
                                <Label htmlFor="amount">Nominal</Label>
                                <Input
                                    id="amount"
                                    inputMode="numeric"
                                    value={data.amount}
                                    onChange={(e) => setData('amount', e.target.value.replace(/\D/g, ''))}
                                    placeholder="0"
                                    autoFocus
                                />
                                {amountPreview && <p className="text-xs text-muted-foreground">{amountPreview}</p>}
                                <FieldError message={errors.amount} />
                            </div>

                            {(isExpense || isTransfer) && (
                                <div className="grid gap-2">
                                    <Label>Dari Rekening</Label>
                                    <Select
                                        value={data.from_account_id}                                        
                                        onValueChange={(v) => setData((prev) => ({ ...prev, from_account_id: v, protected_fund_id: '', protected_amount: '' }))}
                                    >
                                        <SelectTrigger>
                                            <SelectValue placeholder="Pilih rekening" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {accounts.map((a) => (
                                                <SelectItem key={a.id} value={a.id}>
                                                    {accountLabel(a)}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <ProtectedFundPicker
                                        funds={funds}
                                        accountId={data.from_account_id}
                                        amount={data.amount}
                                        fundId={data.protected_fund_id}
                                        fundAmount={data.protected_amount}
                                        mode={isTransfer ? 'transfer' : 'expense'}
                                        onChange={(id, amt) => setData((prev) => ({ ...prev, protected_fund_id: id, protected_amount: amt }))}
                                        error={errors.protected_amount}
                                    />
                                    <FieldError message={errors.from_account_id} />
                                </div>
                            )}

                            {(isIncome || isTransfer) && (
                                <div className="grid gap-2">
                                    <Label>{isIncome ? 'Masuk ke Rekening' : 'Ke Rekening'}</Label>
                                    <Select
                                        value={data.to_account_id}
                                        onValueChange={(v) => setData('to_account_id', v)}
                                    >
                                        <SelectTrigger>
                                            <SelectValue placeholder="Pilih rekening" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {accounts
                                                .filter((a) => !isTransfer || a.id !== data.from_account_id)
                                                .map((a) => (
                                                    <SelectItem key={a.id} value={a.id}>
                                                        {accountLabel(a)}
                                                    </SelectItem>
                                                ))}
                                        </SelectContent>
                                    </Select>
                                    <FieldError message={errors.to_account_id} />
                                </div>
                            )}

                            {!isTransfer && (
                                <div className="grid gap-2">
                                    <Label>Kategori</Label>
                                    <Select value={data.category_id} onValueChange={(v) => setData('category_id', v)}>
                                        <SelectTrigger>
                                            <SelectValue placeholder="Pilih kategori" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {categoryList.map((c) => (
                                                <SelectItem key={c.id} value={c.id}>
                                                    {c.name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <FieldError message={errors.category_id} />
                                </div>
                            )}

                            <div className="grid gap-2">
                                <Label htmlFor="transaction_date">Tanggal</Label>
                                <Input
                                    id="transaction_date"
                                    type="date"
                                    value={data.transaction_date}
                                    max={today()}
                                    onChange={(e) => setData('transaction_date', e.target.value)}
                                />
                                <FieldError message={errors.transaction_date} />
                            </div>

                            {!isTransfer && (
                                <div className="grid gap-2">
                                    <Label htmlFor="counterparty_name">
                                        {isIncome ? 'Sumber (opsional)' : 'Penerima / Toko (opsional)'}
                                    </Label>
                                    <Input
                                        id="counterparty_name"
                                        value={data.counterparty_name}
                                        onChange={(e) => setData('counterparty_name', e.target.value)}
                                    />
                                </div>
                            )}

                            <div className="grid gap-2">
                                <Label htmlFor="description">Catatan (opsional)</Label>
                                <Input
                                    id="description"
                                    value={data.description}
                                    onChange={(e) => setData('description', e.target.value)}
                                />
                            </div>

                            <Button type="submit" disabled={processing}>
                                Simpan
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

CreateTransaction.layout = {
    breadcrumbs: [
        {
            title: 'Transaksi',
            href: '/transactions',
        },
        {
            title: 'Catat',
            href: '/transactions/create',
        },
    ],
};