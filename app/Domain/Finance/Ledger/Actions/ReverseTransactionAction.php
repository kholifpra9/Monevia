<?php

namespace App\Domain\Finance\Ledger\Actions;

use App\Domain\Finance\Ledger\Exceptions\InvalidJournalException;
use App\Domain\Finance\Loans\Services\LoanStatusService;
use App\Enums\SavingsEntryType;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\JournalEntry;
use App\Models\Loan;
use App\Models\SavingsFundEntry;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class ReverseTransactionAction
{
    public function __construct(
        private readonly LoanStatusService $loanStatus,
    ) {}

    public function execute(Transaction $original, ?string $reason = null): Transaction
    {
        return DB::transaction(function () use ($original, $reason) {
            // Kunci baris agar dua request bersamaan tidak sama-sama lolos
            $original = Transaction::query()->lockForUpdate()->findOrFail($original->id);

            if ($original->status !== TransactionStatus::Posted) {
                throw new InvalidJournalException('Hanya transaksi yang sudah diposting yang dapat direversal.');
            }

            if ($original->reversal_of_id !== null) {
                throw new InvalidJournalException('Transaksi pembatalan tidak dapat dibatalkan lagi.');
            }

            $this->assertLoanCanBeReversed($original);

            // Reversal mengoreksi periode transaksi aslinya (anggaran dan laporan periode itu ikut benar)
            $reversal = Transaction::create([
                'user_id' => $original->user_id,
                'transaction_type' => $original->transaction_type,
                'amount' => $original->amount,
                'category_id' => $original->category_id,
                'from_account_id' => $original->from_account_id,
                'to_account_id' => $original->to_account_id,
                'loan_id' => $original->loan_id,
                'financial_period_id' => $original->financial_period_id,
                'counterparty_name' => $original->counterparty_name,
                'transaction_date' => $original->transaction_date->toDateString(),
                'description' => trim('Reversal. '.($reason ?? '')),
                'status' => TransactionStatus::Posted,
                'posted_at' => now(),
                'reversal_of_id' => $original->id,
            ]);

            foreach ($original->journalEntries as $entry) {
                JournalEntry::create([
                    'transaction_id' => $reversal->id,
                    'ledger_account_id' => $entry->ledger_account_id,
                    // sisi debit dan kredit ditukar
                    'debit_amount' => $entry->credit_amount,
                    'credit_amount' => $entry->debit_amount,
                    'description' => $entry->description,
                ]);
            }

            $original->update(['status' => TransactionStatus::Reversed]);

            SavingsFundEntry::query()
                ->where('linked_transaction_id', $original->id)
                ->get()
                ->each(function (SavingsFundEntry $entry) use ($reversal) {
                    SavingsFundEntry::create([
                        'user_id' => $entry->user_id,
                        'fund_id' => $entry->fund_id,
                        'account_id' => $entry->account_id,
                        'entry_type' => $entry->entry_type === SavingsEntryType::Allocation
                            ? SavingsEntryType::Release
                            : SavingsEntryType::Allocation,
                        'amount' => $entry->amount,
                        'linked_transaction_id' => $reversal->id,
                        'transaction_date' => $reversal->transaction_date,
                        'notes' => 'Pembatalan transaksi',
                    ]);
                });

            if ($original->loan_id !== null) {
                $this->loanStatus->refresh(Loan::query()->findOrFail($original->loan_id));
            }

            return $reversal->load('journalEntries');
        });
    }

    /** Pencatatan awal pinjaman tidak boleh dibatalkan selama masih ada pembayaran aktif. */
    private function assertLoanCanBeReversed(Transaction $original): void
    {
        $isOrigin = in_array($original->transaction_type, [TransactionType::LoanDisbursement, TransactionType::Borrowing], true);

        if ($original->loan_id === null || ! $isOrigin) {
            return;
        }

        $hasActiveRepayments = Transaction::query()
            ->where('loan_id', $original->loan_id)
            ->whereIn('transaction_type', [TransactionType::LoanRepayment->value, TransactionType::BorrowingRepayment->value])
            ->whereNull('reversal_of_id')
            ->where('status', TransactionStatus::Posted->value)
            ->exists();

        if ($hasActiveRepayments) {
            throw new InvalidJournalException('Pinjaman masih memiliki pembayaran. Batalkan pembayarannya terlebih dahulu.');
        }
    }
}