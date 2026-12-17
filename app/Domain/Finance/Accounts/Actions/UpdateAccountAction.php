<?php

namespace App\Domain\Finance\Accounts\Actions;

use App\Models\Account;
use App\Models\LedgerAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateAccountAction
{
    /** @param  array{name: string, account_type: string, provider_name?: ?string, notes?: ?string}  $data */
    public function execute(User $user, Account $account, array $data): Account
    {
        return DB::transaction(function () use ($user, $account, $data) {
            $account = Account::query()->where('user_id', $user->id)->whereKey($account->id)->lockForUpdate()->firstOrFail();

            $account->update([
                'name' => trim($data['name']),
                'account_type' => $data['account_type'],
                'provider_name' => $data['provider_name'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            // Nama ledger mengikuti nama rekening
            LedgerAccount::whereKey($account->ledger_account_id)->update(['name' => $account->name]);

            return $account;
        });
    }
}