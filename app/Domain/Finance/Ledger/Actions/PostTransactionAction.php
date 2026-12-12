<?php

namespace App\Domain\Finance\Ledger\Actions;

use App\Domain\Finance\Cycles\Services\FinancialPeriodService;
use App\Domain\Finance\Ledger\Data\JournalLine;
use App\Domain\Finance\Ledger\Exceptions\InvalidJournalException;
use App\Enums\TransactionStatus;
use App\Models\JournalEntry;
use App\Models\LedgerAccount;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PostTransactionAction
{
    public function __construct(
        private readonly FinancialPeriodService $periods,
    ) {}
    
    /**
     * @param  array<string, mixed>  $attributes  transaction_type, amount, transaction_date, dst.
     * @param  list<JournalLine>  $lines
     */
    public function execute(User $user, array $attributes, array $lines): Transaction
    {
        $this->assertValid($user, (int) $attributes['amount'], $lines);

        return DB::transaction(function () use ($user, $attributes, $lines) {
            $period = $this->periods->resolve($user, $attributes['transaction_date']);

            $transaction = Transaction::create([
                ...$attributes,
                'user_id' => $user->id,
                'financial_period_id' => $period->id,
                'status' => TransactionStatus::Posted,
                'posted_at' => now(),
            ]);

            foreach ($lines as $line) {
                JournalEntry::create([
                    'transaction_id' => $transaction->id,
                    'ledger_account_id' => $line->ledgerAccountId,
                    'debit_amount' => $line->debit,
                    'credit_amount' => $line->credit,
                    'description' => $line->description,
                ]);
            }

            return $transaction->load('journalEntries');
        });
    }

    /** @param  list<JournalLine>  $lines */
    private function assertValid(User $user, int $amount, array $lines): void
    {
        if ($amount <= 0) {
            throw new InvalidJournalException('Nominal harus lebih besar dari nol.');
        }

        if (count($lines) < 2) {
            throw new InvalidJournalException('Jurnal minimal terdiri dari dua baris.');
        }

        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($lines as $line) {
            $oneSided = ($line->debit > 0 && $line->credit === 0)
                || ($line->credit > 0 && $line->debit === 0);

            if (! $oneSided) {
                throw new InvalidJournalException('Setiap baris jurnal harus positif dan hanya mengisi satu sisi.');
            }

            $totalDebit += $line->debit;
            $totalCredit += $line->credit;
        }

        if ($totalDebit !== $totalCredit) {
            throw new InvalidJournalException('Total debit dan kredit tidak seimbang.');
        }

        if ($totalDebit !== $amount) {
            throw new InvalidJournalException('Total jurnal tidak sama dengan nominal transaksi.');
        }

        // Semua ledger account harus milik user yang sama (authorization di level domain)
        $ids = collect($lines)->pluck('ledgerAccountId')->unique();
        $owned = LedgerAccount::query()
            ->where('user_id', $user->id)
            ->whereIn('id', $ids)
            ->count();

        if ($owned !== $ids->count()) {
            throw new InvalidJournalException('Ledger account tidak valid atau bukan milik pengguna.');
        }
    }
}