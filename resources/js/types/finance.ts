export type AccountType = 'bank' | 'e_wallet' | 'cash' | 'other';

export interface AccountSummary {
    id: string;
    name: string;
    account_type: AccountType;
    provider_name: string | null;
    is_primary: boolean;
    balance: number;
}

export const ACCOUNT_TYPE_LABELS: Record<AccountType, string> = {
    bank: 'Bank',
    e_wallet: 'E-Wallet',
    cash: 'Tunai',
    other: 'Lainnya',
};

export type TransactionType =
    | 'income'
    | 'expense'
    | 'transfer'
    | 'adjustment'
    | 'opening_balance'
    | 'loan_disbursement'
    | 'loan_repayment'
    | 'borrowing'
    | 'borrowing_repayment';

export interface TransactionItem {
    id: string;
    type: TransactionType;
    status: 'draft' | 'posted' | 'reversed';
    is_reversal: boolean;
    amount: number;
    transaction_date: string;
    description: string | null;
    counterparty_name: string | null;
    category: string | null;
    from_account: string | null;
    to_account: string | null;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

export interface AccountOption {
    id: string;
    name: string;
    balance: number;
}

export interface CategoryOption {
    id: string;
    name: string;
}

export const TRANSACTION_TYPE_LABELS: Record<TransactionType, string> = {
    income: 'Pemasukan',
    expense: 'Pengeluaran',
    transfer: 'Transfer',
    adjustment: 'Penyesuaian',
    opening_balance: 'Saldo Awal',
    loan_disbursement: 'Pinjaman Diberikan',
    loan_repayment: 'Pengembalian Piutang',
    borrowing: 'Pinjaman Diterima',
    borrowing_repayment: 'Pembayaran Utang',
};

export interface DashboardOverview {
    liquid_balance: number;
    cash_balance: number;
    primary_account: AccountSummary | null;
    accounts: AccountSummary[];
    period: {
        start: string;
        end: string;
        income: number;
        expense: number;
        net: number;
    };
}

export type CycleType = 'calendar_monthly' | 'payday' | 'custom';

export const CYCLE_TYPE_LABELS: Record<CycleType, string> = {
    calendar_monthly: 'Kalender Bulanan (tanggal 1)',
    payday: 'Tanggal Gajian',
    custom: 'Kustom',
};

export type PeriodKey = 'current' | 'previous' | 'custom';

export interface SelectedPeriod {
    key: PeriodKey;
    start: string;
    end: string;
}

export interface CycleHistoryItem {
    id: string;
    cycle_type: CycleType;
    anchor_day: number | null;
    effective_from: string;
    cycle_label: string | null;
    is_initial: boolean;
}

export interface BudgetItem {
    category_id: string;
    category_name: string;
    budget: number;
    used: number;
    remaining: number;
    overbudget: number;
    progress: number;
}

export interface BudgetProgress {
    has_budget: boolean;
    items: BudgetItem[];
    totals: { budget: number; used: number; remaining: number };
}

export interface BudgetEditorCategory {
    id: string;
    name: string;
    plan_amount: number;
}