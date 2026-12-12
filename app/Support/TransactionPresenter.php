<?php

namespace App\Support;

use App\Models\Transaction;

final class TransactionPresenter
{
    public static function toArray(Transaction $t): array
    {
        return [
            'id' => $t->id,
            'type' => $t->transaction_type->value,
            'status' => $t->status->value,
            'is_reversal' => $t->reversal_of_id !== null,
            'amount' => $t->amount,
            'transaction_date' => $t->transaction_date->toDateString(),
            'description' => $t->description,
            'counterparty_name' => $t->counterparty_name,
            'category' => $t->category?->name,
            'from_account' => $t->fromAccount?->name,
            'to_account' => $t->toAccount?->name,
        ];
    }
}