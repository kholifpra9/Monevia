import { Head, Link, router } from '@inertiajs/react';

import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import {
    type Paginated,
    type TransactionItem,
} from '@/types/finance';
import { TransactionRow } from '@/components/transaction-row';

interface Props {
    transactions: Paginated<TransactionItem>;
    filters: { type: string | null };
}

// Hanya untuk tampilan (tanda +/-). Angka tetap dari backend.
const INFLOW = ['income', 'opening_balance', 'loan_repayment', 'borrowing'];
const OUTFLOW = ['expense', 'loan_disbursement', 'borrowing_repayment'];

function direction(t: TransactionItem): 1 | -1 | 0 {
    let d: 1 | -1 | 0 = INFLOW.includes(t.type) ? 1 : OUTFLOW.includes(t.type) ? -1 : 0;
    if (t.is_reversal) d = (d * -1) as 1 | -1 | 0;
    return d;
}

function subtitle(t: TransactionItem): string {
    if (t.type === 'transfer') return `${t.from_account} → ${t.to_account}`;
    const account = t.to_account ?? t.from_account;
    return [t.category, account].filter(Boolean).join(' · ');
}

export default function TransactionsIndex({ transactions, filters }: Props) {
    function changeFilter(value: string) {
        router.get(
            '/transactions',
            value === 'all' ? {} : { type: value },
            { preserveState: true, replace: true },
        );
    }

    return (
        <>
            <Head title="Transaksi" />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
                <div className="flex items-center justify-between gap-3">
                    <Select value={filters.type ?? 'all'} onValueChange={changeFilter}>
                        <SelectTrigger className="w-44">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua</SelectItem>
                            <SelectItem value="income">Pemasukan</SelectItem>
                            <SelectItem value="expense">Pengeluaran</SelectItem>
                            <SelectItem value="transfer">Transfer</SelectItem>
                        </SelectContent>
                    </Select>

                    <Button asChild>
                        <Link href="/transactions/create">Catat Transaksi</Link>
                    </Button>
                </div>

                {transactions.data.length === 0 && (
                    <p className="text-sm text-muted-foreground">Belum ada transaksi.</p>
                )}

                <div className="flex flex-col gap-2">
                    {transactions.data.map((t) => (
                        <TransactionRow key={t.id} transaction={t} />
                    ))}
                </div>

                {transactions.last_page > 1 && (
                    <div className="flex items-center justify-between">
                        <Button variant="outline" disabled={!transactions.prev_page_url} asChild={!!transactions.prev_page_url}>
                            {transactions.prev_page_url ? <Link href={transactions.prev_page_url}>Sebelumnya</Link> : <span>Sebelumnya</span>}
                        </Button>
                        <span className="text-sm text-muted-foreground">
                            {transactions.current_page} / {transactions.last_page}
                        </span>
                        <Button variant="outline" disabled={!transactions.next_page_url} asChild={!!transactions.next_page_url}>
                            {transactions.next_page_url ? <Link href={transactions.next_page_url}>Berikutnya</Link> : <span>Berikutnya</span>}
                        </Button>
                    </div>
                )}
            </div>
        </>
    );
}

TransactionsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Transaksi',
            href: '/transactions',
        },
    ],
};