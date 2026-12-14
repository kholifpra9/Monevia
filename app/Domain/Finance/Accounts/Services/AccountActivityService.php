<?php

namespace App\Domain\Finance\Accounts\Services;

use App\Models\Account;
use App\Models\JournalEntry;

class AccountActivityService
{
    /**
     * Total pemasukan dan pengeluaran yang melalui rekening ini (PRD 5.3.F).
     * Saldo awal, transfer, pinjaman, dan penyesuaian tidak ikut; transaksi yang dibatalkan meniadakan dirinya.
     *
     * @return array{income: int, expense: int}
     */
    public function totals(Account $account): array
    {
        $rows = JournalEntry::query()
            ->join('transactions', 'transactions.id', '=', 'journal_entries.transaction_id')
            ->where('journal_entries.ledger_account_id', $account->ledger_account_id)
            ->whereIn('transactions.transaction_type', ['income', 'expense'])
            ->groupBy('transactions.transaction_type')
            ->selectRaw('transactions.transaction_type AS type, SUM(journal_entries.debit_amount) AS debit, SUM(journal_entries.credit_amount) AS credit')
            ->get()
            ->keyBy('type');

        $income = $rows->get('income');
        $expense = $rows->get('expense');

        return [
            'income' => $income ? (int) $income->debit - (int) $income->credit : 0,
            'expense' => $expense ? (int) $expense->credit - (int) $expense->debit : 0,
        ];
    }
}