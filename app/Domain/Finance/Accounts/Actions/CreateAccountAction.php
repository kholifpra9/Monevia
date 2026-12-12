<?php

namespace App\Domain\Finance\Accounts\Actions;

use App\Domain\Finance\Ledger\Actions\PostTransactionAction;
use App\Domain\Finance\Ledger\Data\JournalLine;
use App\Domain\Finance\Ledger\Services\SystemLedgerAccountService;
use App\Enums\AccountStatus;
use App\Enums\LedgerAccountClass;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\LedgerAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateAccountAction
{
    public function __construct(
        private readonly PostTransactionAction $postTransaction,
        private readonly SystemLedgerAccountService $systemLedger,
    ) {}

    /**
     * @param  array{
     *     name: string,
     *     account_type: \App\Enums\AccountType,
     *     provider_name?: ?string,
     *     initial_balance?: int,
     *     opened_on?: ?string,
     *     is_primary?: bool,
     *     notes?: ?string,
     * }  $data
     */
    public function execute(User $user, array $data): Account
    {
        return DB::transaction(function () use ($user, $data) {
            $ledger = LedgerAccount::create([
                'user_id' => $user->id,
                'name' => $data['name'],
                'account_class' => LedgerAccountClass::Asset,
                'normal_balance' => LedgerAccountClass::Asset->normalBalance(),
                'related_entity_type' => 'account',
            ]);

            $hasAccounts = Account::where('user_id', $user->id)->exists();
            $makePrimary = ($data['is_primary'] ?? false) || ! $hasAccounts;

            if ($makePrimary) {
                // Lepas primary lama dulu, karena ada unique partial index
                Account::where('user_id', $user->id)
                    ->where('is_primary', true)
                    ->update(['is_primary' => false]);
            }

            $account = Account::create([
                'user_id' => $user->id,
                'ledger_account_id' => $ledger->id,
                'name' => $data['name'],
                'account_type' => $data['account_type'],
                'provider_name' => $data['provider_name'] ?? null,
                'is_primary' => $makePrimary,
                'display_order' => (Account::where('user_id', $user->id)->max('display_order') ?? -1) + 1,
                'status' => AccountStatus::Active,
                'notes' => $data['notes'] ?? null,
            ]);

            $ledger->update(['related_entity_id' => $account->id]);

            $initialBalance = (int) ($data['initial_balance'] ?? 0);

            if ($initialBalance > 0) {
                $equity = $this->systemLedger->openingBalanceEquity($user);

                $this->postTransaction->execute($user, [
                    'transaction_type' => TransactionType::OpeningBalance,
                    'amount' => $initialBalance,
                    'to_account_id' => $account->id,
                    'transaction_date' => $data['opened_on'] ?? now()->toDateString(),
                    'description' => 'Saldo awal',
                ], [
                    new JournalLine($ledger->id, debit: $initialBalance),
                    new JournalLine($equity->id, credit: $initialBalance),
                ]);
            }

            return $account->load('ledgerAccount');
        });
    }
}