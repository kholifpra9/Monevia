import { Head } from '@inertiajs/react';

import { AccountAdjustmentForm } from '@/components/account-adjustment-form';
import { Pager } from '@/components/pager';
import { TransactionRow } from '@/components/transaction-row';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatRupiah } from '@/lib/format';
import { ACCOUNT_TYPE_LABELS, type AccountDetail, type Paginated, type TransactionItem } from '@/types/finance';
import { ManageAccountCard } from '@/components/manage-account-card';

interface Props {
    account: AccountDetail;
    transactions: Paginated<TransactionItem>;
    has_transactions: boolean;
}

function Stat({ label, value }: { label: string; value: number }) {
    return (
        <Card>
            <CardHeader className="pb-1">
                <CardTitle className="text-xs font-medium text-muted-foreground">{label}</CardTitle>
            </CardHeader>
            <CardContent>
                <p className="text-base font-semibold tabular-nums">{formatRupiah(value)}</p>
            </CardContent>
        </Card>
    );
}

export default function AccountShow({ account, transactions, has_transactions }: Props) {
    return (
        <>
            <Head title={account.name} />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-sm font-medium text-muted-foreground">
                            {account.name}
                            {account.is_primary && (
                                <span className="ml-2 rounded bg-primary/10 px-1.5 py-0.5 text-xs text-primary">
                                    Utama
                                </span>
                            )}
                            {account.status === 'archived' && (
                                <span className="ml-2 rounded bg-muted px-1.5 py-0.5 text-xs">Diarsipkan</span>
                            )}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-1">
                        <p className="text-3xl font-semibold tabular-nums">{formatRupiah(account.balance)}</p>
                        <p className="text-xs text-muted-foreground">
                            {ACCOUNT_TYPE_LABELS[account.account_type]}
                            {account.provider_name ? ` · ${account.provider_name}` : ''}
                        </p>
                    </CardContent>
                </Card>

                <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <Stat label="Total Pemasukan" value={account.total_income} />
                    <Stat label="Total Pengeluaran" value={account.total_expense} />
                    {account.protected > 0 && <Stat label="Dana Aman" value={account.protected} />}
                    {account.protected > 0 && <Stat label="Bebas Dipakai" value={account.available} />}
                </div>

                {account.status === 'active' && <AccountAdjustmentForm account={account} />}

                <ManageAccountCard account={account} hasTransactions={has_transactions} />

                <section className="flex flex-col gap-2">
                    <h2 className="text-lg font-semibold">Riwayat</h2>

                    {transactions.data.length === 0 && (
                        <p className="text-sm text-muted-foreground">Belum ada transaksi.</p>
                    )}

                    {transactions.data.map((t) => (
                        <TransactionRow key={t.id} transaction={t} />
                    ))}

                    <Pager page={transactions} />
                </section>
            </div>
        </>
    );
}

AccountShow.layout = {
    breadcrumbs: [
        {
            title: 'Rekening',
            href: '/accounts',
        },
        {
            title: 'Detail',
            href: '/accounts',
        },
    ],
};