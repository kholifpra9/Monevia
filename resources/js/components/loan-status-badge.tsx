import { LOAN_STATUS_LABELS, type LoanStatus } from '@/types/finance';

const STYLES: Record<LoanStatus, string> = {
    outstanding: 'bg-blue-500/10 text-blue-600',
    partially_paid: 'bg-amber-500/10 text-amber-600',
    fully_paid: 'bg-green-500/10 text-green-600',
    overdue: 'bg-red-500/10 text-red-600',
    cancelled: 'bg-muted text-muted-foreground',
};

export function LoanStatusBadge({ status }: { status: LoanStatus }) {
    return (
        <span className={`inline-block rounded px-1.5 py-0.5 text-xs font-medium ${STYLES[status]}`}>
            {LOAN_STATUS_LABELS[status]}
        </span>
    );
}