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
    protected: number;
    available: number;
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
        adjustment: number;
    };
    protected_funds: number;
    available_balance: number;
    receivables: number;
    payables: number;
    net_financial_position: number;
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

export interface FundOption {
    id: string;
    name: string;
    by_account: Record<string, number>;
}

export interface SavingsFundSummary {
    id: string;
    name: string;
    notes: string | null;
    target_amount: number;
    balance: number;
    target_progress: number;
    monthly_target: number;
    contributed: number;
    contribution_remaining: number;
    contribution_progress: number;
}

export type FundEntryKind = 'allocation' | 'release' | 'usage' | 'transfer' | 'reversal';

export interface FundEntry {
    id: string;
    entry_type: 'allocation' | 'release';
    kind: FundEntryKind;
    amount: number;
    transaction_date: string;
    account: string;
    notes: string | null;
}

export interface MovementOption {
    id: string;
    name: string;
    limit: number;
}

export const FUND_ENTRY_LABELS: Record<FundEntryKind, string> = {
    allocation: 'Alokasi',
    release: 'Dilepas',
    usage: 'Dipakai',
    transfer: 'Dipindahkan',
    reversal: 'Pembatalan',
};

export type LoanDirection = 'lending' | 'borrowing';

export type LoanStatus = 'outstanding' | 'partially_paid' | 'fully_paid' | 'overdue' | 'cancelled';

export interface LoanItem {
    id: string;
    direction: LoanDirection;
    contact_name: string;
    original_amount: number;
    repaid: number;
    outstanding: number;
    progress: number;
    loan_date: string;
    due_date: string | null;
    notes: string | null;
    status: LoanStatus;
    is_closed: boolean;
}

export const LOAN_STATUS_LABELS: Record<LoanStatus, string> = {
    outstanding: 'Belum dibayar',
    partially_paid: 'Dicicil',
    fully_paid: 'Lunas',
    overdue: 'Jatuh tempo',
    cancelled: 'Dibatalkan',
};

export interface AccountDetail extends AccountSummary {
    status: 'active' | 'archived';
    protected: number;
    available: number;
    total_income: number;
    total_expense: number;
    notes: string | null;
}

export interface JournalLineItem {
    ledger_account: string;
    debit: number;
    credit: number;
}

export interface ProtectedUsageItem {
    fund: string;
    account: string;
    entry_type: 'allocation' | 'release';
    amount: number;
}

export interface TransactionDetail extends TransactionItem {
    loan_id: string | null;
    period: { start: string; end: string } | null;
    posted_at: string | null;
    reversal_of_id: string | null;
    reversed_by_id: string | null;
    replaces_id: string | null;
    replaced_by_id: string | null;
    can_edit: boolean;
    can_cancel: boolean;
}

export interface EditableTransaction {
    id: string;
    type: 'income' | 'expense' | 'transfer';
    amount: string;
    transaction_date: string;
    from_account_id: string;
    to_account_id: string;
    category_id: string;
    counterparty_name: string;
    description: string;
    protected_fund_id: string;
    protected_amount: string;
}

export type TransactionRange = 'all' | 'today' | 'week' | 'period' | 'previous_period' | 'custom';

export interface TransactionFilterValues {
    range: TransactionRange;
    from: string;
    to: string;
    type: string;
    account_id: string;
    category_id: string;
    min_amount: string;
    max_amount: string;
    q: string;
}

export interface TransactionFilterOptions {
    accounts: { id: string; name: string }[];
    categories: { id: string; name: string; type: 'income' | 'expense' }[];
}

export const RANGE_LABELS: Record<Exclude<TransactionRange, 'custom'>, string> = {
    all: 'Semua',
    today: 'Hari Ini',
    week: 'Minggu Ini',
    period: 'Periode Ini',
    previous_period: 'Periode Lalu',
};

export type ReportRangeKey = 'period' | 'previous_period' | 'month' | 'last_month' | 'custom';

export interface ReportRangeInfo {
    key: ReportRangeKey;
    start: string;
    end: string;
    aligned: boolean;
}

export interface PositionSnapshot {
    liquid: number;
    receivables: number;
    payables: number;
    net_position: number;
    protected: number;
    available: number;
}

export interface ReportOverview {
    income: number;
    expense: number;
    net_cash_flow: number;
    adjustment: number;
    position: PositionSnapshot;
}

export interface Reconciliation {
    opening: number;
    lines: { key: string; label: string; amount: number }[];
    closing: number;
    reconciled: boolean;
}

export interface CategoryBreakdownItem {
    category_id: string;
    name: string;
    amount: number;
    share: number;
}

export interface CategoryBreakdown {
    total: number;
    items: CategoryBreakdownItem[];
}

export interface AccountReportItem {
    id: string;
    name: string;
    account_type: AccountType;
    status: 'active' | 'archived';
    opening: number;
    inflow: number;
    outflow: number;
    closing: number;
}

export interface TrendPoint {
    start: string;
    end: string;
    income: number;
    expense: number;
    net: number;
}

export interface ReportSavingsFund {
    id: string;
    name: string;
    target_amount: number;
    monthly_target: number;
    balance: number;
    target_progress: number;
    contributed: number;
    used: number;
    released: number;
}

export interface ReportLoans {
    receivables: number;
    payables: number;
    overdue_count: number;
    activity: { given: number; received: number; borrowed: number; paid: number };
    loans: LoanItem[];
}

export interface ReportData {
    range: ReportRangeInfo;
    overview: ReportOverview;
    reconciliation: Reconciliation;
    categories: { income: CategoryBreakdown; expense: CategoryBreakdown };
    accounts: {
        items: AccountReportItem[];
        totals: { opening: number; inflow: number; outflow: number; closing: number };
    };
    trend: TrendPoint[];
    budget: BudgetProgress | null;
    loans: ReportLoans;
    savings: {
        funds: ReportSavingsFund[];
        totals: { balance: number; contributed: number; used: number; released: number };
    };
}