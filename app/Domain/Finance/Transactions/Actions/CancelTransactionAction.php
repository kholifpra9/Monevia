<?php

namespace App\Domain\Finance\Transactions\Actions;

use App\Domain\Finance\Ledger\Actions\ReverseTransactionAction;
use App\Domain\Finance\Transactions\Exceptions\InvalidTransactionException;
use App\Domain\Finance\Transactions\Services\TransactionEligibilityService;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class CancelTransactionAction
{
    public function __construct(
        private readonly ReverseTransactionAction $reverse,
        private readonly TransactionEligibilityService $eligibility,
    ) {}

    public function execute(User $user, Transaction $transaction, ?string $reason = null): Transaction
    {
        if ($transaction->user_id !== $user->id) {
            throw (new ModelNotFoundException)->setModel(Transaction::class);
        }

        if (! $this->eligibility->canCancel($transaction)) {
            throw new InvalidTransactionException('Transaksi ini tidak dapat dibatalkan.');
        }

        return $this->reverse->execute($transaction, $reason);
    }
}