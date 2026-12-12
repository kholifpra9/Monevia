<?php

namespace App\Domain\Finance\Ledger\Actions;

use App\Domain\Finance\Cycles\Services\FinancialPeriodService;
use App\Domain\Finance\Ledger\Exceptions\InvalidJournalException;
use App\Enums\TransactionStatus;
use App\Models\JournalEntry;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class ReverseTransactionAction
{
    public function __construct(
        private readonly FinancialPeriodService $periods,
    ) {}

    public function execute(Transaction $original, ?string $reason = null): Transaction
    {
        return DB::transaction(function () use ($original, $reason) {
            // Kunci baris agar dua request bersamaan tidak sama-sama lolos
            $original = Transaction::query()->lockForUpdate()->findOrFail($original->id);

            if ($original->status !== TransactionStatus::Posted) {
                throw new InvalidJournalException('Hanya transaksi yang sudah diposting yang dapat direversal.');
            }

            $today = now()->toDateString();
            $period = $this->periods->resolve($original->user, $today);

            $reversal = Transaction::create([
                'user_id' => $original->user_id,
                'transaction_type' => $original->transaction_type,
                'amount' => $original->amount,
                'category_id' => $original->category_id,
                'from_account_id' => $original->from_account_id,
                'to_account_id' => $original->to_account_id,
                'loan_id' => $original->loan_id,
                'financial_period_id' => $period->id,
                'counterparty_name' => $original->counterparty_name,
                'transaction_date' => $today,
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

            return $reversal->load('journalEntries');
        });
    }
}