<?php

namespace App\Domain\Finance\Reports\Services;

use App\Domain\Finance\Loans\Services\LoanQueryService;
use App\Domain\Finance\Loans\Services\LoanSummaryService;
use App\Domain\Finance\Reports\Services\Concerns\LedgerQueries;
use App\Models\User;
use Carbon\CarbonImmutable;

class LoanReportService
{
    use LedgerQueries;

    public function __construct(
        private readonly LoanSummaryService $summary,
        private readonly LoanQueryService $queries,
    ) {}

    /** @return array<string, mixed> */
    public function forRange(User $user, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $totals = $this->summary->totals($user);
        $items = $this->queries->listFor($user);

        // Transaksi yang dibatalkan beserta pembatalannya dikeluarkan
        $rows = $this->entries($user)
            ->join('loans as l', 'l.ledger_account_id', '=', 'je.ledger_account_id')
            ->whereBetween('t.transaction_date', [$from->toDateString(), $to->toDateString()])
            ->where('t.status', '<>', 'reversed')
            ->whereNull('t.reversal_of_id')
            ->groupBy('l.direction')
            ->selectRaw('l.direction AS direction, SUM(je.debit_amount) AS debit, SUM(je.credit_amount) AS credit')
            ->get()
            ->keyBy('direction');

        $lending = $rows->get('lending');
        $borrowing = $rows->get('borrowing');

        return [
            'receivables' => $totals['receivables'],   // per hari ini
            'payables' => $totals['payables'],
            'overdue_count' => count(array_filter($items, fn ($i) => $i['status'] === 'overdue')),
            'activity' => [
                'given' => $lending ? (int) $lending->debit : 0,
                'received' => $lending ? (int) $lending->credit : 0,
                'borrowed' => $borrowing ? (int) $borrowing->credit : 0,
                'paid' => $borrowing ? (int) $borrowing->debit : 0,
            ],
            'loans' => $items,
        ];
    }
}