<?php

namespace App\Domain\Finance\Transactions\Actions;

use App\Domain\Finance\Ledger\Actions\ReverseTransactionAction;
use App\Domain\Finance\Transactions\Exceptions\InvalidTransactionException;
use App\Domain\Finance\Transactions\Services\TransactionEligibilityService;
use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class EditTransactionAction
{
    public function __construct(
        private readonly ReverseTransactionAction $reverse,
        private readonly RecordIncomeAction $income,
        private readonly RecordExpenseAction $expense,
        private readonly TransferMoneyAction $transfer,
        private readonly TransactionEligibilityService $eligibility,
    ) {}

    /**
     * Edit = batalkan transaksi lama + posting pengganti, atomik.
     * Jenis transaksi tetap; $data berisi field yang sama dengan form catat transaksi.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, Transaction $original, array $data): Transaction
    {
        if ($original->user_id !== $user->id) {
            throw (new ModelNotFoundException)->setModel(Transaction::class);
        }

        if (! $this->eligibility->canEdit($original)) {
            throw new InvalidTransactionException('Transaksi ini tidak dapat diedit.');
        }

        return DB::transaction(function () use ($user, $original, $data) {
            // Dibatalkan dulu supaya uangnya kembali sebelum pengganti diperiksa saldonya
            $this->reverse->execute($original, 'Diedit');

            $replacement = match ($original->transaction_type) {
                TransactionType::Income => $this->income->execute($user, $data),
                TransactionType::Expense => $this->expense->execute($user, $data),
                TransactionType::Transfer => $this->transfer->execute($user, $data),
            };

            $replacement->update(['replaces_transaction_id' => $original->id]);

            return $replacement;
        });
    }
}