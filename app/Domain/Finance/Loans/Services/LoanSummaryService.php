<?php

namespace App\Domain\Finance\Loans\Services;

use App\Models\JournalEntry;
use App\Models\User;

class LoanSummaryService
{
    /** @return array{receivables: int, payables: int} */
    public function totals(User $user): array
    {
        $rows = JournalEntry::query()
            ->join('loans', 'loans.ledger_account_id', '=', 'journal_entries.ledger_account_id')
            ->where('loans.user_id', $user->id)
            ->groupBy('loans.direction')
            ->selectRaw('loans.direction AS direction, SUM(journal_entries.debit_amount) AS debit, SUM(journal_entries.credit_amount) AS credit')
            ->get()
            ->keyBy('direction');

        $lending = $rows->get('lending');
        $borrowing = $rows->get('borrowing');

        return [
            'receivables' => $lending ? (int) $lending->debit - (int) $lending->credit : 0,
            'payables' => $borrowing ? (int) $borrowing->credit - (int) $borrowing->debit : 0,
        ];
    }
}