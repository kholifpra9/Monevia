import { Head, Link } from '@inertiajs/react';

import { TransactionRow } from '@/components/transaction-row';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

import { formatRupiah, formatShortDate } from '@/lib/format';
import { dashboard } from '@/routes';
import { PeriodSelector } from '@/components/period-selector';
import {
    ACCOUNT_TYPE_LABELS,
    
    BudgetItem,
    
    BudgetProgress,
    
    SelectedPeriod,
    
    type DashboardOverview,
    type TransactionItem,
} from '@/types/finance';
import { BudgetItemRow } from '@/components/budget-item-row';

interface Props {
    overview: DashboardOverview;
    recent_transactions: TransactionItem[];
    selected_period: SelectedPeriod;
    budget_overview: { totals: BudgetProgress['totals']; items: BudgetItem[] } | null;
}

interface StatProps {
    label: string;
    value: string;
    tone?: 'positive' | 'negative';
}

function Stat({ label, value, tone }: StatProps) {
    const color =
        tone === 'positive'
            ? 'text-emerald-600 dark:text-emerald-400'
            : tone === 'negative'
              ? 'text-red-600 dark:text-red-400'
              : 'text-foreground';

    return (
        <Card>
            <CardContent className="p-4 sm:p-5">
                <p className="text-sm font-medium text-muted-foreground">
                    {label}
                </p>
                <p className={`mt-2 text-xl font-semibold tabular-nums sm:text-2xl ${color}`}>
                    {value}
                </p>
            </CardContent>
        </Card>
    );
}

type AccountItem = DashboardOverview['accounts'][number];

function AccountCard({
    account,
    primary = false,
}: {
    account: AccountItem;
    primary?: boolean;
}) {
    return (
        <Card className={primary ? 'border-primary/40' : ''}>
            <CardContent className="flex items-center justify-between gap-3 p-4">
                <div className="min-w-0">
                    <div className="flex flex-wrap items-center gap-2">
                        <p className="truncate font-medium">
                            {account.name}
                        </p>

                        {primary && (
                            <span className="rounded-md bg-primary/10 px-2 py-0.5 text-[11px] font-medium text-primary">
                                Utama
                            </span>
                        )}
                    </div>

                    <p className="mt-1 text-xs text-muted-foreground">
                        {ACCOUNT_TYPE_LABELS[account.account_type]}
                    </p>
                </div>

                <p className="shrink-0 text-right font-semibold tabular-nums">
                    {formatRupiah(account.balance)}
                </p>
            </CardContent>
        </Card>
    );
}

export default function Dashboard({
    overview,
    recent_transactions,
    selected_period,
    budget_overview,
}: Props) {
    const { period, primary_account, accounts } = overview;

    const otherAccounts = accounts.filter(
        (account) => !account.is_primary,
    );

    return (
        <>
            <Head title="Dashboard" />

            <div className="mx-auto w-full max-w-7xl space-y-6 p-4 md:p-6">

                {/* Header */}
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Ringkasan Keuangan
                    </h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        <PeriodSelector selected={selected_period} />
                    </p>
                </div>

                {/* Total Balance */}
                <Card>
                    <CardContent className="flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                        <div className="space-y-2">
                            <p className="text-sm font-medium text-muted-foreground">
                                Total Uang
                            </p>

                            <p className="break-words text-3xl font-bold tracking-tight tabular-nums sm:text-4xl">
                                {formatRupiah(overview.liquid_balance)}
                            </p>

                            <p className="text-xs text-muted-foreground">
                                Total saldo seluruh rekening dan uang tunai
                            </p>
                        </div>

                        <Button asChild className="w-full sm:w-auto">
                            <Link href="/transactions/create">
                                Catat Transaksi
                            </Link>
                        </Button>
                    </CardContent>
                </Card>

                {/* Financial Statistics */}
                <section className="space-y-3">
                    <div className="flex items-center justify-between">
                        <h2 className="font-semibold">
                            Ringkasan Periode
                        </h2>
                    </div>

                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <Stat
                            label="Pemasukan"
                            value={formatRupiah(period.income)}
                            tone="positive"
                        />

                        <Stat
                            label="Pengeluaran"
                            value={formatRupiah(period.expense)}
                            tone="negative"
                        />

                        <Stat
                            label="Selisih"
                            value={formatRupiah(period.net)}
                            tone={period.net < 0 ? 'negative' : 'positive'}
                        />
                    </div>
                </section>
                
                {period.adjustment !== 0 && <Stat label="Penyesuaian" value={formatRupiah(period.adjustment)} />}

                <section className="space-y-3">
                    <div className="flex items-center justify-between">
                        <h2 className="font-semibold">
                            Savings
                        </h2>
                    </div>

                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <Stat 
                            label="Dana Aman"
                            value={formatRupiah(overview.protected_funds)}
                            tone='positive'
                        />

                        <Stat 
                            label="Tersedia"
                            value={formatRupiah(overview.available_balance)}
                            tone='positive'
                        />
                    </div>
                </section>

                <section className="space-y-3">
                    <div className="flex items-center justify-between">
                        <h2 className="font-semibold">
                            Utang Piutang
                        </h2>
                    </div>

                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <Stat 
                            label="Utang"
                            value={formatRupiah(overview.receivables)}
                            tone='positive'
                        />

                        <Stat 
                            label="Piutang"
                            value={formatRupiah(overview.payables)}
                            tone='positive'
                        />

                        <Stat 
                            label="Posisi Bersih"
                            value={formatRupiah(overview.net_financial_position)}
                            tone='positive'
                        />
                    </div>
                </section>

                {budget_overview && (
                    <section className="flex flex-col gap-3">
                        <div className="flex items-center justify-between">
                            <h2 className="text-lg font-semibold">Anggaran</h2>
                            <Link href="/budgets" className="text-sm text-primary">
                                Kelola
                            </Link>
                        </div>
                        {budget_overview.items.map((item) => (
                            <BudgetItemRow key={item.category_id} item={item} />
                        ))}
                    </section>
                )}

                {/* Accounts & Transactions */}
                <div className="grid gap-6 lg:grid-cols-[1.1fr_0.9fr]">

                    {/* Accounts */}
                    <section className="min-w-0 space-y-3">
                        <div className="flex items-center justify-between">
                            <div>
                                <h2 className="text-lg font-semibold">
                                    Rekening
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    Ringkasan saldo rekening kamu
                                </p>
                            </div>

                            <Link
                                href="/accounts"
                                className="text-sm font-medium text-primary hover:underline"
                            >
                                Kelola
                            </Link>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-1">
                            {primary_account && (
                                <AccountCard
                                    account={primary_account}
                                    primary
                                />
                            )}

                            {otherAccounts.map((account) => (
                                <AccountCard
                                    key={account.id}
                                    account={account}
                                />
                            ))}
                        </div>

                        {accounts.length === 0 && (
                            <Card>
                                <CardContent className="flex flex-col items-center gap-2 py-8 text-center">
                                    <p className="font-medium">
                                        Belum ada rekening
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        Tambahkan rekening pertama kamu untuk
                                        mulai mengelola keuangan.
                                    </p>
                                    <Button asChild variant="outline" size="sm">
                                        <Link href="/accounts">
                                            Tambah Rekening
                                        </Link>
                                    </Button>
                                </CardContent>
                            </Card>
                        )}

                        {/* Cash Balance */}
                        <div className="flex items-center justify-between rounded-lg border bg-muted/30 px-4 py-3">
                            <span className="text-sm text-muted-foreground">
                                Uang tunai
                            </span>
                            <span className="font-semibold tabular-nums">
                                {formatRupiah(overview.cash_balance)}
                            </span>
                        </div>
                    </section>

                    {/* Recent Transactions */}
                    <section className="min-w-0 space-y-3">
                        <div className="flex items-center justify-between">
                            <div>
                                <h2 className="text-lg font-semibold">
                                    Transaksi Terbaru
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    Aktivitas keuangan terakhir
                                </p>
                            </div>

                            <Link
                                href="/transactions"
                                className="text-sm font-medium text-primary hover:underline"
                            >
                                Lihat semua
                            </Link>
                        </div>

                        <Card>
                            <CardContent className="divide-y p-0">
                                {recent_transactions.length > 0 ? (
                                    recent_transactions.map((transaction) => (
                                        <div
                                            key={transaction.id}
                                            className="px-4 py-3"
                                        >
                                            <TransactionRow
                                                transaction={transaction}
                                            />
                                        </div>
                                    ))
                                ) : (
                                    <div className="flex flex-col items-center gap-2 py-10 text-center">
                                        <p className="font-medium">
                                            Belum ada transaksi
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            Transaksi kamu akan muncul di sini.
                                        </p>
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    </section>
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
