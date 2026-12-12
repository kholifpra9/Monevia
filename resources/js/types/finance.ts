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