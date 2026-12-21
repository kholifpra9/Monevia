import { Head, Link, usePage } from '@inertiajs/react';
import { AccountBadge, AccountCard } from '@/components/account-card';
import {
    ArrowInIcon,
    ArrowOutIcon,
    CategoryGlyph,
    EyeIcon,
    EyeOffIcon,
    LoanIcon,
    PlusIcon,
    ShieldFundIcon,
    TransferIcon,
} from '@/components/monevia-icons';
import { formatIDR, formatShortDateID, usePrivacy } from '@/components/monevia-privacy';
import { dashboard } from '@/routes';
import type {
    AccountSummary,
    BudgetItem,
    BudgetProgress,
    DashboardOverview,
    TransactionItem,
} from '@/types/finance';

interface Props {
    overview: DashboardOverview;
    recent_transactions: TransactionItem[];
    budget_overview: { totals: BudgetProgress['totals']; items: BudgetItem[] } | null;
}

interface PageProps {
    auth?: { user?: { name?: string } | null };
    [key: string]: unknown;
}

function DashboardTxRow({
    tx,
    accountsByName,
    masked,
}: {
    tx: TransactionItem;
    accountsByName: Map<string, AccountSummary>;
    masked: boolean;
}) {
    const isTf = tx.type === 'transfer';
    const isIn =
        tx.type === 'income' ||
        tx.type === 'loan_repayment' ||
        tx.type === 'borrowing' ||
        tx.type === 'opening_balance' ||
        (tx.type === 'adjustment' && tx.amount >= 0);
    const isLoan =
        tx.type === 'loan_disbursement' ||
        tx.type === 'loan_repayment' ||
        tx.type === 'borrowing' ||
        tx.type === 'borrowing_repayment';

    const reversed = tx.status === 'reversed' || tx.is_reversal;
    const fromAcc = tx.from_account ? accountsByName.get(tx.from_account.toLowerCase()) : undefined;
    const toAcc = tx.to_account ? accountsByName.get(tx.to_account.toLowerCase()) : undefined;
    const title = tx.description || tx.counterparty_name || tx.category || (isTf ? 'Transfer' : 'Transaksi');

    return (
        <Link
            href={`/transactions/${tx.id}`}
            className="flex w-full items-center justify-between gap-3 py-3 text-left transition hover:opacity-80"
        >
            <div className="flex min-w-0 items-center gap-3">
                <div className="mv-glass-soft flex size-10 shrink-0 items-center justify-center rounded-2xl">
                    {isTf ? (
                        <TransferIcon className="size-4 text-mv-navy dark:text-sky-300" />
                    ) : isLoan ? (
                        <LoanIcon className="size-4 text-mv-coral" />
                    ) : (
                        <CategoryGlyph name={tx.category ?? title} className="size-4" />
                    )}
                </div>

                <div className="min-w-0">
                    <div className="flex items-center gap-1.5 text-[13px] font-bold">
                        <span className={`truncate ${reversed ? 'line-through opacity-50' : ''}`}>{title}</span>
                        {reversed && (
                            <span className="shrink-0 rounded-sm bg-slate-500/15 px-1.5 py-0.5 text-[9px] font-bold">
                                Reversal
                            </span>
                        )}
                    </div>
                    <div className="mt-0.5 flex flex-wrap items-center gap-1.5 text-[10.5px] text-slate-500 dark:text-slate-400">
                        <span className="font-num">{formatShortDateID(tx.transaction_date)}</span>
                        {isTf ? (
                            <span className="inline-flex items-center gap-1">
                                <AccountBadge name={tx.from_account} account={fromAcc} />
                                <span>→</span>
                                <AccountBadge name={tx.to_account} account={toAcc} />
                            </span>
                        ) : (
                            <AccountBadge name={tx.from_account ?? tx.to_account} account={fromAcc ?? toAcc} />
                        )}
                    </div>
                </div>
            </div>

            <div
                className={`font-num shrink-0 text-[13.5px] font-extrabold ${
                    reversed
                        ? 'line-through opacity-40'
                        : isTf
                          ? 'text-slate-500 dark:text-slate-400'
                          : isIn
                            ? 'text-mv-teal dark:text-teal-300'
                            : 'text-mv-coral'
                }`}
            >
                {isTf ? '' : isIn ? '+' : '-'}
                {formatIDR(Math.abs(tx.amount), masked)}
            </div>
        </Link>
    );
}

export default function Dashboard({
    overview,
    recent_transactions,
    budget_overview,
}: Props) {
    const { masked, toggleMasked } = usePrivacy();
    const { props } = usePage<PageProps>();
    const firstName = props.auth?.user?.name?.trim().split(/\s+/)[0] || 'Kamu';

    const { period, accounts } = overview;

    const orderedAccounts = [...accounts].sort((a, b) => Number(b.is_primary) - Number(a.is_primary));
    const hasCashInAccounts = orderedAccounts.some((a) => a.account_type === 'cash');
    const virtualCashCard: AccountSummary | null =
        !hasCashInAccounts && overview.cash_balance !== 0
            ? {
                  id: '__virtual_cash__',
                  name: 'Dompet Tunai',
                  account_type: 'cash',
                  provider_name: 'Uang Fisik IDR',
                  is_primary: false,
                  balance: overview.cash_balance,
              }
            : null;

    const deckAccounts = virtualCashCard ? [...orderedAccounts, virtualCashCard] : orderedAccounts;
    const accountsByName = new Map(deckAccounts.map((a) => [a.name.toLowerCase(), a]));

    const budgetItems = budget_overview?.items ?? [];

    return (
        <>
            <Head title="Beranda" />

            <div className="space-y-5">
                {/* Mobile Greeting */}
                <div className="lg:hidden">
                    <div className="text-[11px] font-medium text-slate-500 dark:text-slate-400">
                        Halo, {firstName}
                    </div>
                    <h1 className="truncate text-lg font-extrabold tracking-tight">Ringkasan Keuangan</h1>
                </div>

                {/* HERO NAVY MARINE + CORAL GLOW BALANCE CARD */}
                <div className="card-shine relative overflow-hidden rounded-[28px] border border-white/15 bg-linear-to-br from-mv-navy via-mv-navy-hover to-mv-navy-deep p-6 text-white shadow-[0_22px_50px_-14px_rgba(18,48,82,0.45)] sm:p-7">
                    <div className="pointer-events-none absolute -right-16 -top-24 size-72 rounded-full bg-mv-coral/28 blur-[80px]" />
                    <div className="pointer-events-none absolute -bottom-24 left-10 size-64 rounded-full bg-mv-navy-soft/35 blur-[80px]" />

                    <div className="relative z-10 flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                        <div className="space-y-1.5">
                            <div className="flex flex-wrap items-center gap-2 text-[12.5px] font-medium text-sky-100/80">
                                <span>Total Uang</span>
                                <span className="font-num px-2.5 py-0.5 text-[10.5px]">
                                    {formatShortDateID(period.start)} – {formatShortDateID(period.end)}
                                </span>
                            </div>

                            <div className="flex items-center gap-3">
                                <div className="font-num wrap-break-word text-[34px] font-extrabold leading-none tracking-[-0.04em] sm:text-[46px]">
                                    {formatIDR(overview.liquid_balance, masked)}
                                </div>
                                <button
                                    type="button"
                                    onClick={toggleMasked}
                                    className="cursor-pointer rounded-full bg-white/10 p-2 transition hover:bg-white/20"
                                    aria-label={masked ? 'Tampilkan saldo' : 'Sembunyikan saldo'}
                                >
                                    {masked ? <EyeOffIcon className="size-4" /> : <EyeIcon className="size-4" />}
                                </button>
                            </div>

                            <div className="flex flex-wrap gap-2 pt-3">
                                <div className="rounded-full border border-white/10 bg-white/10 px-3 py-1.5 text-[11.5px] backdrop-blur-md">
                                    <span className="mr-1.5 text-sky-100/75">Uang Bebas</span>
                                    <strong className="font-num text-emerald-300">
                                        {formatIDR(overview.available_balance, masked)}
                                    </strong>
                                </div>
                                <div className="rounded-full border border-white/10 bg-white/10 px-3 py-1.5 text-[11.5px] backdrop-blur-md">
                                    <span className="mr-1.5 text-sky-100/75">Dana Aman</span>
                                    <strong className="font-num">
                                        {formatIDR(overview.protected_funds, masked)}
                                    </strong>
                                </div>
                                <div className="rounded-full border border-white/10 bg-white/10 px-3 py-1.5 text-[11.5px] backdrop-blur-md">
                                    <span className="mr-1.5 text-sky-100/75">Posisi Bersih</span>
                                    <strong className="font-num text-[#FFB4A1]">
                                        {formatIDR(overview.net_financial_position, masked)}
                                    </strong>
                                </div>
                                {period.adjustment !== 0 && (
                                    <div className="rounded-full border border-white/10 bg-white/10 px-3 py-1.5 text-[11.5px] backdrop-blur-md">
                                        <span className="mr-1.5 text-sky-100/75">Penyesuaian</span>
                                        <strong className="font-num text-sky-100">
                                            {formatIDR(period.adjustment, masked)}
                                        </strong>
                                    </div>
                                )}
                            </div>
                        </div>

                        <div className="grid grid-cols-2 gap-3 lg:min-w-72.5">
                            <div className="rounded-2xl border border-white/12 bg-white/10 p-3.5 backdrop-blur-md">
                                <div className="flex items-center gap-1.5 text-[11px] text-sky-100/75">
                                    <ArrowInIcon className="size-3.5 text-emerald-300" /> Pemasukan
                                </div>
                                <div className="font-num mt-1 truncate text-[15px] font-bold text-emerald-300 sm:text-[17px]">
                                    +{formatIDR(period.income, masked)}
                                </div>
                            </div>
                            <div className="rounded-2xl border border-white/12 bg-white/10 p-3.5 backdrop-blur-md">
                                <div className="flex items-center gap-1.5 text-[11px] text-sky-100/75">
                                    <ArrowOutIcon className="size-3.5 text-[#FF8F70]" /> Pengeluaran
                                </div>
                                <div className="font-num mt-1 truncate text-[15px] font-bold text-[#FFB4A1] sm:text-[17px]">
                                    -{formatIDR(period.expense, masked)}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {/* LIVIN'-STYLE QUICK ACTIONS */}
                <div className="grid grid-cols-5 gap-2 sm:gap-3">
                    {[
                        { label: 'Masuk', icon: ArrowInIcon, href: '/transactions/create?type=income' },
                        { label: 'Keluar', icon: ArrowOutIcon, href: '/transactions/create?type=expense' },
                        { label: 'Transfer', icon: TransferIcon, href: '/transactions/create?type=transfer' },
                        { label: 'Dana Aman', icon: ShieldFundIcon, href: '/savings' },
                        { label: 'Pinjam', icon: LoanIcon, href: '/loans' },
                    ].map((q) => {
                        const Icon = q.icon;
                        return (
                            <Link
                                key={q.label}
                                href={q.href}
                                className="mv-glass flex flex-col items-center gap-2 rounded-2xl px-2 py-3.5 transition hover:border-mv-navy/20 active:scale-[0.97] dark:hover:border-white/25"
                            >
                                <Icon className="size-5 text-mv-navy dark:text-[#F4F7FB]" />
                                <span className="max-w-full truncate text-[11px] font-semibold tracking-tight sm:text-xs">
                                    {q.label}
                                </span>
                            </Link>
                        );
                    })}
                </div>

                {/* ACCOUNT CARD DECK */}
                <section className="space-y-3">
                    <div className="flex items-center justify-between">
                        <h2 className="text-[15px] font-extrabold tracking-tight">Rekening & Kartu</h2>
                        <Link href="/accounts" className="text-xs font-bold text-mv-coral hover:underline">
                            Kelola semua →
                        </Link>
                    </div>

                    <div className="no-scrollbar flex gap-3.5 overflow-x-auto pb-2 lg:grid lg:grid-cols-3 xl:grid-cols-4">
                        {deckAccounts.map((acc) => {
                            const isVirtualCash = acc.id === '__virtual_cash__';
                            const href = isVirtualCash ? '/accounts' : `/accounts/${acc.id}`;
                            return (
                                <Link
                                    key={acc.id}
                                    href={href}
                                    className="block min-w-62 sm:min-w-66 lg:min-w-0"
                                >
                                    <AccountCard account={acc} masked={masked} compact />
                                </Link>
                            );
                        })}

                        <Link
                            href="/accounts"
                            className="mv-glass-soft flex h-39 min-w-40 flex-col items-center justify-center gap-2 rounded-[22px] border-2 border-dashed border-mv-navy/20 transition hover:border-mv-coral/70 dark:border-white/20 dark:hover:border-mv-coral/60 lg:min-w-0"
                        >
                            <div className="flex size-10 items-center justify-center rounded-2xl bg-mv-coral/12 text-mv-coral">
                                <PlusIcon className="size-5" />
                            </div>
                            <span className="text-xs font-bold">Tambah Akun</span>
                        </Link>
                    </div>
                </section>

                {/* LOWER GRID: LOANS + BUDGET + TRANSACTIONS */}
                <div className="grid grid-cols-1 gap-4 lg:grid-cols-12">
                    <div className="space-y-4 lg:col-span-5">
                        <div className="grid grid-cols-2 gap-3">
                            <Link
                                href="/loans"
                                className="mv-glass rounded-2xl p-4 text-left transition hover:-translate-y-0.5"
                            >
                                <div className="text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                    Piutang Aktif
                                </div>
                                <div className="font-num mt-1 truncate text-[17px] font-extrabold text-mv-teal dark:text-teal-300">
                                    {formatIDR(overview.receivables, masked)}
                                </div>
                            </Link>
                            <Link
                                href="/loans"
                                className="mv-glass rounded-2xl p-4 text-left transition hover:-translate-y-0.5"
                            >
                                <div className="text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                    Utang Aktif
                                </div>
                                <div className="font-num mt-1 truncate text-[17px] font-extrabold text-mv-coral">
                                    {formatIDR(overview.payables, masked)}
                                </div>
                            </Link>
                        </div>

                        {/* BUDGET SNAPSHOT */}
                        <div className="mv-glass space-y-3.5 rounded-3xl p-5">
                            <div className="flex items-center justify-between">
                                <h2 className="text-[14.5px] font-extrabold tracking-tight">Budget Snapshot</h2>
                                <Link href="/budgets" className="text-xs font-bold text-mv-coral hover:underline">
                                    Lihat semua →
                                </Link>
                            </div>

                            {budgetItems.length > 0 ? (
                                <div className="space-y-3">
                                    {budgetItems.slice(0, 4).map((b) => {
                                        const isOver = b.overbudget > 0 || b.used > b.budget;
                                        const pct = Math.round(b.progress);
                                        return (
                                            <div key={b.category_id} className="space-y-1.5">
                                                <div className="flex items-center justify-between gap-2 text-xs">
                                                    <span className="flex min-w-0 items-center gap-2 font-bold">
                                                        <span
                                                            className={`flex size-6 shrink-0 items-center justify-center rounded-lg ${
                                                                isOver
                                                                    ? 'bg-mv-coral/15 text-mv-coral'
                                                                    : 'bg-mv-navy/10 dark:bg-white/10'
                                                            }`}
                                                        >
                                                            <CategoryGlyph name={b.category_name} className="size-3.5" />
                                                        </span>
                                                        <span className="truncate">{b.category_name}</span>
                                                        {isOver && (
                                                            <span className="font-num shrink-0 rounded-full bg-mv-coral/15 px-1.5 py-0.5 text-[9.5px] font-bold text-mv-coral">
                                                                +{formatIDR(b.overbudget > 0 ? b.overbudget : b.used - b.budget, masked)}
                                                            </span>
                                                        )}
                                                    </span>
                                                    <span
                                                        className={`font-num shrink-0 font-bold ${
                                                            isOver ? 'text-mv-coral' : 'text-slate-500 dark:text-slate-400'
                                                        }`}
                                                    >
                                                        {pct}%
                                                    </span>
                                                </div>
                                                <div className="h-2 overflow-hidden rounded-full bg-mv-navy/8 dark:bg-white/10">
                                                    <div
                                                        className={`h-full rounded-full transition-all ${
                                                            isOver ? 'bg-mv-coral' : 'bg-mv-navy dark:bg-teal-400'
                                                        }`}
                                                        style={{ width: `${Math.min(100, Math.max(0, pct))}%` }}
                                                    />
                                                </div>
                                            </div>
                                        );
                                    })}
                                </div>
                            ) : (
                                <div className="py-6 text-center">
                                    <p className="text-[12.5px] font-medium text-slate-500 dark:text-slate-400">
                                        Belum ada anggaran di periode ini.
                                    </p>
                                    <Link
                                        href="/budgets"
                                        className="mt-2 inline-block text-xs font-bold text-mv-coral hover:underline"
                                    >
                                        Atur Anggaran →
                                    </Link>
                                </div>
                            )}
                        </div>
                    </div>

                    {/* RECENT TRANSACTIONS */}
                    <div className="mv-glass space-y-2 rounded-3xl p-5 lg:col-span-7">
                        <div className="mb-1 flex items-center justify-between">
                            <h2 className="text-[14.5px] font-extrabold tracking-tight">Transaksi Terbaru</h2>
                            <Link href="/transactions" className="text-xs font-bold text-mv-coral hover:underline">
                                Lihat semua →
                            </Link>
                        </div>

                        {recent_transactions.length > 0 ? (
                            <div className="divide-y divide-mv-navy/8 dark:divide-white/10">
                                {recent_transactions.slice(0, 6).map((tx) => (
                                    <DashboardTxRow
                                        key={tx.id}
                                        tx={tx}
                                        accountsByName={accountsByName}
                                        masked={masked}
                                    />
                                ))}
                            </div>
                        ) : (
                            <div className="flex flex-col items-center gap-2 py-12 text-center">
                                <p className="text-sm font-bold">Belum ada transaksi</p>
                                <p className="text-[12.5px] text-slate-500 dark:text-slate-400">
                                    Transaksi terbarumu akan muncul di sini.
                                </p>
                                <Link
                                    href="/transactions/create"
                                    className="mt-2 rounded-full bg-mv-coral px-4 py-2 text-xs font-bold text-white transition hover:bg-mv-coral-hover"
                                >
                                    Catat Transaksi Pertama
                                </Link>
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Beranda',
            href: dashboard(),
        },
    ],
};