<?php

namespace App\Domain\Finance\Transactions\Actions;

use App\Domain\Finance\Ledger\Actions\PostTransactionAction;
use App\Domain\Finance\Ledger\Data\JournalLine;
use App\Domain\Finance\Savings\Actions\ReleaseProtectedFundAction;
use App\Domain\Finance\Transactions\Exceptions\InvalidTransactionException;
use App\Domain\Finance\Transactions\Services\TransactionGuard;
use App\Enums\CategoryType;
use App\Enums\TransactionType;
use App\Models\SavingsFund;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RecordExpenseAction
{
    public function __construct(
        private readonly PostTransactionAction $postTransaction,
        private readonly TransactionGuard $guard,
        private readonly ReleaseProtectedFundAction $releaseFund,
    ) {}

    /**
     * @param  array{
     *     from_account_id: string,
     *     category_id: string,
     *     amount: int,
     *     transaction_date?: ?string,
     *     counterparty_name?: ?string,
     *     description?: ?string,
     *     protected_fund_id?: ?string,
     *     protected_amount?: ?int,
     * }  $data
     */
    public function execute(User $user, array $data): Transaction
    {
        return DB::transaction(function () use ($user, $data) {
            $account = $this->guard->account($user, $data['from_account_id'], lock: true);
            $category = $this->guard->category($user, $data['category_id'], CategoryType::Expense);
            $amount = (int) $data['amount'];

            // Bagian pengeluaran yang diambil dari Dana Aman (opsional, default seluruh nominal)
            $fundId = $data['protected_fund_id'] ?? null;
            $fundAmount = $fundId ? (int) ($data['protected_amount'] ?? $amount) : 0;

            if ($fundId && ($fundAmount < 1 || $fundAmount > $amount)) {
                throw new InvalidTransactionException('Nominal Dana Aman harus antara 1 dan nominal pengeluaran.');
            }

            $this->guard->assertSufficientBalance($account, $amount, $fundAmount);

            $transaction = $this->postTransaction->execute($user, [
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

            if ($fundId) {
                $fund = SavingsFund::query()->where('user_id', $user->id)->findOrFail($fundId);

                // Pengurangan dana terlindungi bukan pengeluaran kedua: hanya entri rilis yang tertaut
                $this->releaseFund->execute(
                    $user, $fund, $account->id, $fundAmount,
                    $transaction->transaction_date, 'Dipakai untuk pengeluaran', $transaction->id,
                );
            }

            return $transaction;
        });
    }
}