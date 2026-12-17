<?php

namespace App\Domain\Finance\Accounts\Actions;

use App\Enums\AccountStatus;
use App\Models\Account;
use App\Models\User;

class RestoreAccountAction
{
    public function execute(User $user, Account $account): Account
    {
        $account = Account::query()->where('user_id', $user->id)->findOrFail($account->id);
        $account->update(['status' => AccountStatus::Active]);

        return $account;
    }
}