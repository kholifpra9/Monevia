<?php

namespace App\Domain\Finance\Transactions\Actions;

use App\Domain\Finance\Ledger\Actions\PostTransactionAction;
use App\Domain\Finance\Ledger\Data\JournalLine;
use App\Domain\Finance\Savings\Actions\AllocateProtectedFundAction;
use App\Domain\Finance\Savings\Actions\ReleaseProtectedFundAction;
use App\Domain\Finance\Transactions\Exceptions\InvalidTransactionException;
use App\Domain\Finance\Transactions\Services\TransactionGuard;
use App\Enums\TransactionType;
use App\Models\SavingsFund;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TransferMoneyAction
{
    public function __construct(
        private readonly PostTransactionAction $postTransaction,
        private readonly TransactionGuard $guard,
        private readonly ReleaseProtectedFundAction $releaseFund,
        private readonly AllocateProtectedFundAction $allocateFund,
    ) {}

    /**
     * protected_fund_id + protected_amount (opsional): dana terlindungi ikut dipindahkan ke rekening tujuan.
     *
     * @param  array{
     *     from_account_id: string,
     *     to_account_id: string,
     *     amount: int,
     *     transaction_date?: ?string,
     *     description?: ?string,
     *     protected_fund_id?: ?string,
     *     protected_amount?: ?int,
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

            $fundId = $data['protected_fund_id'] ?? null;
            $moved = $fundId ? (int) ($data['protected_amount'] ?? $amount) : 0;

            if ($fundId && ($moved < 1 || $moved > $amount)) {
                throw new InvalidTransactionException('Nominal Dana Aman harus antara 1 dan nominal transfer.');
            }

            $this->guard->assertSufficientBalance($from, $amount, $moved);

            $transaction = $this->postTransaction->execute($user, [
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

            if ($fundId) {
                $fund = SavingsFund::query()->where('user_id', $user->id)->findOrFail($fundId);
                $date = $transaction->transaction_date;

                $this->releaseFund->execute($user, $fund, $from->id, $moved, $date, 'Dipindahkan bersama transfer', $transaction->id);
                $this->allocateFund->execute($user, $fund, $to->id, $moved, $date, 'Dipindahkan bersama transfer', $transaction->id);
            }

            return $transaction;
        });
    }
}