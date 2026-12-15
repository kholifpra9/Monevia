<?php

namespace App\Domain\Finance\Transactions\Services;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Transaction;

class TransactionEligibilityService
{
    public function canCancel(Transaction $transaction): bool
    {
        return $transaction->status === TransactionStatus::Posted
            && $transaction->reversal_of_id === null
            && $transaction->transaction_type !== TransactionType::OpeningBalance;
    }

    public function canEdit(Transaction $transaction): bool
    {
        return $this->canCancel($transaction)
            && in_array($transaction->transaction_type, [
                TransactionType::Income,
                TransactionType::Expense,
                TransactionType::Transfer,
            ], true);
    }
}