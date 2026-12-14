<?php

namespace App\Domain\Finance\Loans\Services;

use App\Domain\Finance\Ledger\Services\CalculateAccountBalanceService;
use App\Enums\LoanStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Loan;
use App\Models\Transaction;
use Carbon\CarbonInterface;

class LoanStatusService
{
    public function __construct(
        private readonly CalculateAccountBalanceService $balances,
    ) {}

    /** Sisa pinjaman = saldo ledger account pinjaman tersebut. */
    public function outstanding(Loan $loan): int
    {
        return max(0, $this->balances->forLedgerAccount($loan->ledgerAccount));
    }

    /** Status untuk ditampilkan. Overdue dihitung dari jatuh tempo dan sisa kewajiban. */
    public function display(Loan $loan, int $outstanding, CarbonInterface $today): LoanStatus
    {
        if ($loan->status === LoanStatus::Cancelled) {
            return LoanStatus::Cancelled;
        }

        if ($outstanding <= 0) {
            return LoanStatus::FullyPaid;
        }

        if ($loan->due_date !== null && $loan->due_date->toDateString() < $today->toDateString()) {
            return LoanStatus::Overdue;
        }

        return $outstanding < $loan->original_amount ? LoanStatus::PartiallyPaid : LoanStatus::Outstanding;
    }

    /** Menyimpan status dasar (tanpa Overdue) setelah pembayaran atau pembatalan. */
    public function refresh(Loan $loan): Loan
    {
        $origin = Transaction::query()
            ->where('loan_id', $loan->id)
            ->whereIn('transaction_type', [TransactionType::LoanDisbursement->value, TransactionType::Borrowing->value])
            ->whereNull('reversal_of_id')
            ->first();

        if ($origin?->status === TransactionStatus::Reversed) {
            $status = LoanStatus::Cancelled;
        } else {
            $outstanding = $this->outstanding($loan);

            $status = match (true) {
                $outstanding <= 0 => LoanStatus::FullyPaid,
                $outstanding < $loan->original_amount => LoanStatus::PartiallyPaid,
                default => LoanStatus::Outstanding,
            };
        }

        $loan->update(['status' => $status]);

        return $loan;
    }
}