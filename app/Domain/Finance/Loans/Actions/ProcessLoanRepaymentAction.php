<?php

namespace App\Domain\Finance\Loans\Actions;

use App\Domain\Finance\Ledger\Actions\PostTransactionAction;
use App\Domain\Finance\Ledger\Data\JournalLine;
use App\Domain\Finance\Loans\Exceptions\InvalidLoanOperationException;
use App\Domain\Finance\Loans\Exceptions\RepaymentExceedsOutstandingException;
use App\Domain\Finance\Loans\Services\LoanStatusService;
use App\Domain\Finance\Transactions\Services\TransactionGuard;
use App\Enums\LoanDirection;
use App\Enums\LoanStatus;
use App\Enums\TransactionType;
use App\Models\Loan;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class ProcessLoanRepaymentAction
{
    public function __construct(
        private readonly PostTransactionAction $postTransaction,
        private readonly TransactionGuard $guard,
        private readonly LoanStatusService $status,
    ) {}

    public function execute(
        User $user,
        Loan $loan,
        string $accountId,
        int $amount,
        CarbonInterface|string|null $date = null,
        ?string $notes = null,
    ): Transaction {
        if ($loan->user_id !== $user->id) {
            throw (new ModelNotFoundException)->setModel(Loan::class);
        }

        if ($amount <= 0) {
            throw new InvalidLoanOperationException('Nominal harus lebih besar dari nol.');
        }

        $day = $date === null
            ? CarbonImmutable::today()
            : CarbonImmutable::parse($date instanceof CarbonInterface ? $date->toDateString() : $date)->startOfDay();

        return DB::transaction(function () use ($user, $loan, $accountId, $amount, $day, $notes) {
            // Kunci pinjaman agar dua pembayaran bersamaan tidak sama-sama lolos cek sisa
            $loan = Loan::query()->lockForUpdate()->findOrFail($loan->id);

            if ($loan->status === LoanStatus::Cancelled) {
                throw new InvalidLoanOperationException('Pinjaman ini sudah dibatalkan.');
            }

            if ($day->toDateString() < $loan->loan_date->toDateString()) {
                throw new InvalidLoanOperationException('Tanggal pembayaran tidak boleh sebelum tanggal pinjaman.');
            }

            $outstanding = $this->status->outstanding($loan);

            if ($outstanding <= 0) {
                throw new InvalidLoanOperationException('Pinjaman ini sudah lunas.');
            }

            $lending = $loan->direction === LoanDirection::Lending;

            // Membayar utang mengeluarkan uang: kunci akun dan cek saldo.
            $account = $this->guard->account($user, $accountId, lock: ! $lending);

            if (! $lending) {
                $this->guard->assertSufficientBalance($account, $amount);
            }

            // Periksa sisa pinjaman setelah memastikan saldo mencukupi.
            if ($amount > $outstanding) {
                $formatted = number_format($outstanding, 0, ',', '.');

                throw new RepaymentExceedsOutstandingException(
                    "Pembayaran melebihi sisa pinjaman (Rp{$formatted})."
                );
            }

            $transaction = $this->postTransaction->execute($user, [
                'transaction_type' => $lending ? TransactionType::LoanRepayment : TransactionType::BorrowingRepayment,
                'amount' => $amount,
                'loan_id' => $loan->id,
                'from_account_id' => $lending ? null : $account->id,
                'to_account_id' => $lending ? $account->id : null,
                'counterparty_name' => $loan->contact_name,
                'transaction_date' => $day->toDateString(),
                'description' => $notes ?? ($lending ? "Pembayaran dari {$loan->contact_name}" : "Pembayaran kepada {$loan->contact_name}"),
            ], $lending
                ? [
                    new JournalLine($account->ledger_account_id, debit: $amount),
                    new JournalLine($loan->ledger_account_id, credit: $amount),   // Piutang berkurang
                ]
                : [
                    new JournalLine($loan->ledger_account_id, debit: $amount),    // Utang berkurang
                    new JournalLine($account->ledger_account_id, credit: $amount),
                ]);

            $this->status->refresh($loan);

            return $transaction;
        });
    }
}