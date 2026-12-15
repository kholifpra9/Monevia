import { Card, CardContent } from '@/components/ui/card';
import { formatRupiah } from '@/lib/format';
import { TRANSACTION_TYPE_LABELS, type TransactionItem } from '@/types/finance';
import { Link } from '@inertiajs/react';

// Hanya untuk tampilan (tanda +/-). Angka tetap dari backend.
const INFLOW = ['income', 'opening_balance', 'loan_repayment', 'borrowing'];
const OUTFLOW = ['expense', 'loan_disbursement', 'borrowing_repayment'];

function direction(t: TransactionItem): 1 | -1 | 0 {
    let d: 1 | -1 | 0 =
        t.type === 'adjustment'
            ? t.to_account
                ? 1
                : -1
            : INFLOW.includes(t.type)
              ? 1
              : OUTFLOW.includes(t.type)
                ? -1
                : 0;

    if (t.is_reversal) d = (d * -1) as 1 | -1 | 0;
    return d;
}

function subtitle(t: TransactionItem): string {
    if (t.type === 'transfer') return `${t.from_account} → ${t.to_account}`;
    const account = t.to_account ?? t.from_account;
    return [t.category, account].filter(Boolean).join(' · ');
}

export function TransactionRow({ transaction: t }: { transaction: TransactionItem }) {
    const dir = direction(t);
    const sign = dir === 1 ? '+' : dir === -1 ? '-' : '';
    const color = dir === 1 ? 'text-green-600' : dir === -1 ? 'text-red-600' : 'text-foreground';

    return (
        <Link href={`/transactions/${t.id}`} className="block">
            <Card className="transition-colors hover:bg-muted/40">
                <CardContent className="flex items-center justify-between gap-4 py-3">
                    <div className="min-w-0">
                        <p className={`font-medium ${t.status === 'reversed' ? 'line-through' : ''}`}>
                            {t.is_reversal ? 'Pembatalan · ' : ''}
                            {TRANSACTION_TYPE_LABELS[t.type]}
                        </p>
                        <p className="truncate text-xs text-muted-foreground">{subtitle(t)}</p>
                        <p className="truncate text-xs text-muted-foreground">
                            {t.transaction_date}
                            {t.counterparty_name ? ` · ${t.counterparty_name}` : ''}
                            {t.description ? ` · ${t.description}` : ''}
                        </p>
                    </div>
                    <p className={`shrink-0 font-semibold tabular-nums ${color}`}>
                        {sign}
                        {formatRupiah(t.amount)}
                    </p>
                </CardContent>
            </Card>
        </Link>
    );
}