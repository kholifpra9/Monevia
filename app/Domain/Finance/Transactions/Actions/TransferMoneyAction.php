<?php

namespace App\Domain\Finance\Transactions\Actions;

use App\Domain\Finance\Ledger\Actions\PostTransactionAction;
use App\Domain\Finance\Ledger\Data\JournalLine;
use App\Domain\Finance\Transactions\Exceptions\InvalidTransactionException;
use App\Domain\Finance\Transactions\Services\TransactionGuard;
use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TransferMoneyAction
{
    public function __construct(
        private readonly PostTransactionAction $postTransaction,
        private readonly TransactionGuard $guard,
    ) {}

    /**
     * @param  array{
     *     from_account_id: string,
     *     to_account_id: string,
     *     amount: int,
     *     transaction_date?: ?string,
     *     description?: ?string,
     * }  $data
     */
    public function execute(User $user, array $data): Transaction
    {
        if ($data['from_account_id'] === $data['to_account_id']) {
            throw new InvalidTransactionException('Akun asal dan tujuan tidak boleh sama.');
        }

        return DB::transaction(function () use ($user, $data) {
            $from = $this->guard->account($user, $data['from_account_id'], lock: true);
            $to = $this->guard->account($user, $data['to_account_id']);
            $amount = (int) $data['amount'];

            $this->guard->assertSufficientBalance($from, $amount);

            return $this->postTransaction->execute($user, [
                'transaction_type' => TransactionType::Transfer,
                'amount' => $amount,
                'from_account_id' => $from->id,
                'to_account_id' => $to->id,
                'transaction_date' => $data['transaction_date'] ?? now()->toDateString(),
                'description' => $data['description'] ?? null,
            ], [
                new JournalLine($to->ledger_account_id, debit: $amount),
                new JournalLine($from->ledger_account_id, credit: $amount),
            ]);
        });
    }
}