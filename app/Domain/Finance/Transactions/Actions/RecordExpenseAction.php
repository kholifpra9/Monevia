<?php

namespace App\Domain\Finance\Transactions\Actions;

use App\Domain\Finance\Ledger\Actions\PostTransactionAction;
use App\Domain\Finance\Ledger\Data\JournalLine;
use App\Domain\Finance\Transactions\Services\TransactionGuard;
use App\Enums\CategoryType;
use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RecordExpenseAction
{
    public function __construct(
        private readonly PostTransactionAction $postTransaction,
        private readonly TransactionGuard $guard,
    ) {}

    /**
     * @param  array{
     *     from_account_id: string,
     *     category_id: string,
     *     amount: int,
     *     transaction_date?: ?string,
     *     counterparty_name?: ?string,
     *     description?: ?string,
     * }  $data
     */
    public function execute(User $user, array $data): Transaction
    {
        return DB::transaction(function () use ($user, $data) {
            $account = $this->guard->account($user, $data['from_account_id'], lock: true);
            $category = $this->guard->category($user, $data['category_id'], CategoryType::Expense);
            $amount = (int) $data['amount'];

            $this->guard->assertSufficientBalance($account, $amount);

            return $this->postTransaction->execute($user, [
                'transaction_type' => TransactionType::Expense,
                'amount' => $amount,
                'from_account_id' => $account->id,
                'category_id' => $category->id,
                'counterparty_name' => $data['counterparty_name'] ?? null,
                'transaction_date' => $data['transaction_date'] ?? now()->toDateString(),
                'description' => $data['description'] ?? null,
            ], [
                new JournalLine($category->ledger_account_id, debit: $amount),
                new JournalLine($account->ledger_account_id, credit: $amount),
            ]);
        });
    }
}